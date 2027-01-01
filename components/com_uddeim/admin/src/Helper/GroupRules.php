<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Date\Date;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\UserGroupsHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Rules per user group: to which groups the members may write, how many messages they may send per day, and how many
 * they may keep.
 *
 * The setting "grouprules" is JSON: {"2": {"to": [2, 8], "max": 10, "stored": 500}}. "to" is a list of groups or
 * "all", "max" is a number, 0 = no maximum, "stored" is the limit of the mailbox. A value that is left out is the one
 * of the parent group.
 *
 * The rules are for ordinary registered users, not for special users and administrators.
 */
final class GroupRules
{
    /** Errors of the form, see MessageForm::getErrorText(). */
    public const MAXIMUM  = 28;
    public const TOO_MANY = 29;

    private const HIGHEST = 10000;

    /** @var int[]|null groups to which the user may write, null for everybody */
    private ?array $recipients = null;

    /** 0 = no maximum */
    private int $maximum = 0;

    /** null = the general setting */
    private ?int $mailboxLimit = null;

    private object $config;
    private int $userId;

    /** @param array|null $groups groups that are assigned to the user, null to look them up */
    public function __construct(object $config, int $userId, ?array $groups = null)
    {
        $this->config = $config;
        $this->userId = $userId;
        $rules        = self::decode((string) ($config->grouprules ?? ''));

        if (!$rules || !$userId) {
            return;
        }

        $groups ??= \uddeIMgetGID($userId);

        if (!\uddeIMisReggedOnly($groups, $config)) {
            return;
        }

        $to     = [];
        $max    = [];
        $stored = [];

        foreach (self::mostSpecific($groups) as $path) {
            $to[]     = self::find($rules, $path, 'to') ?? 'all';
            $max[]    = self::find($rules, $path, 'max') ?? 0;
            $stored[] = self::find($rules, $path, 'stored');
        }

        // In more than one group: everything that one of the groups allows.
        $this->recipients = \in_array('all', $to, true) ? null : array_values(array_unique(array_merge(...$to)));
        $this->maximum    = \in_array(0, $max, true) ? 0 : max($max);

        // A group without a limit has the general setting, and that can be the highest one.
        $limits             = array_filter($stored, static fn (?int $limit): bool => $limit !== null);
        $highest            = $limits ? max($limits) : null;
        $this->mailboxLimit = $limits !== $stored && $highest <= (int) $config->maxarchive ? null : $highest;
    }

    /** @param array $groups groups that are assigned to the recipient */
    public function allows(array $groups): bool
    {
        return $this->recipients === null || array_intersect($groups, $this->recipients);
    }

    /** Condition for a query that selects recipients, empty when the user may write to everybody. $id is the column with the user id. */
    public function condition(string $id): string
    {
        if ($this->recipients === null) {
            return '';
        }

        return $this->recipients
            ? 'EXISTS (SELECT 1 FROM `#__user_usergroup_map` AS gr WHERE gr.user_id=' . $id . ' AND gr.group_id IN (' . implode(',', $this->recipients) . '))'
            : '1=0';
    }

    /** The maximum number of messages per day, 0 for no maximum. */
    public function getMaximum(): int
    {
        return $this->maximum;
    }

    /** The limit of the mailbox for the groups of the user, null for the general setting. */
    public function getMailboxLimit(): ?int
    {
        return $this->mailboxLimit;
    }

    /** The number of messages that the user can still send today, null when there is no maximum. */
    public function getRemaining(): ?int
    {
        if (!$this->maximum) {
            return null;
        }

        $db    = self::db();
        $today = self::today();
        $query = $db->getQuery(true)
            ->select('MAX(' . $db->quoteName('daycount') . ')')
            ->from($db->quoteName('#__uddeim_emn'))
            ->where($db->quoteName('userid') . ' = :user')
            ->where($db->quoteName('sentday') . ' = :today')
            ->bind(':user', $this->userId, ParameterType::INTEGER)
            ->bind(':today', $today, ParameterType::INTEGER);

        return max(0, $this->maximum - (int) $db->setQuery($query)->loadResult());
    }

    /** 0 when the user can send this number of messages now, otherwise the error to show. */
    public function check(int $messages = 1): int
    {
        $remaining = $this->getRemaining();

        if ($remaining === null || $messages <= $remaining) {
            return 0;
        }

        return $remaining ? self::TOO_MANY : self::MAXIMUM;
    }

    /** Count messages that are sent now. Returns the same as check(); after an error nothing is counted. */
    public function add(int $messages = 1): int
    {
        if (!$this->maximum) {
            return 0;
        }

        if (!\uddeIMexistsEMN($this->userId)) {
            \uddeIMinsertEMNdefaults($this->userId, $this->config);
        }

        // Check and count in one query, for messages that are sent at the same moment. MySQL sets the columns from
        // left to right, so "daycount" still sees the old day.
        $db    = self::db();
        $today = self::today();
        $count = 'CASE WHEN ' . $db->quoteName('sentday') . ' = ' . $today . ' THEN ' . $db->quoteName('daycount') . ' ELSE 0 END + ' . $messages;
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__uddeim_emn'))
            ->set($db->quoteName('daycount') . ' = ' . $count)
            ->set($db->quoteName('sentday') . ' = ' . $today)
            ->where($db->quoteName('userid') . ' = ' . $this->userId)
            ->where($count . ' <= ' . $this->maximum);
        $db->setQuery($query)->execute();

        return $db->getAffectedRows() ? 0 : ($this->check($messages) ?: self::MAXIMUM);
    }

    /** Groups for which a rule can be made, in the order of Joomla: id => [title, level, id of the parent or 0]. */
    public static function getGroups(object $config): array
    {
        $groups = [];
        $all    = UserGroupsHelper::getInstance()->getAll();
        usort($all, static fn (object $a, object $b): int => $a->lft <=> $b->lft);

        foreach ($all as $group) {
            if (\uddeIMisReggedOnly([(int) $group->id], $config)) {
                $parent                   = isset($groups[(int) $group->parent_id]) ? (int) $group->parent_id : 0;
                $groups[(int) $group->id] = [
                    'title' => (string) $group->title, 'level' => $parent ? $groups[$parent]['level'] + 1 : 0, 'parent' => $parent,
                ];
            }
        }

        return $groups;
    }

    /** The stored rules, without anything that is not valid. */
    public static function decode(string $stored): array
    {
        $rules = [];

        foreach ((array) json_decode($stored, true) as $id => $value) {
            $rule = [];

            if (($value['to'] ?? null) === 'all') {
                $rule['to'] = 'all';
            } elseif (\is_array($value['to'] ?? null)) {
                $rule['to'] = array_values(array_map('intval', $value['to']));
            }

            if (\is_int($value['max'] ?? null) && $value['max'] >= 0) {
                $rule['max'] = $value['max'];
            }

            if (\is_int($value['stored'] ?? null) && MailboxLimit::isValid((string) $value['stored'])) {
                $rule['stored'] = $value['stored'];
            }

            if ($rule && (int) $id > 0) {
                $rules[(int) $id] = $rule;
            }
        }

        return $rules;
    }

    /**
     * The setting for the entry of the administrator: for each group "mode" (parent, all or groups), "to", "max" and "stored".
     *
     * @param string $stored current value, rules of groups that are not on the page are kept
     * @param int[]  $known  groups that exist
     *
     * @throws \UnexpectedValueException when a number is not valid; the message is the code of the error for the form
     * @throws \DomainException          for an entry that the page cannot send
     */
    public static function encode(array $entry, string $stored, array $known): string
    {
        $rules = array_intersect_key(self::decode($stored), array_flip($known));

        foreach ($entry as $id => $row) {
            if (!\in_array($id, $known, true) || !\is_array($row)) {
                throw new \DomainException('Unknown group.');
            }

            $rule = [];
            $mode = $row['mode'] ?? 'parent';
            $max  = $row['max'] ?? '';
            $kept = $row['stored'] ?? '';

            if ($mode === 'groups') {
                $to = $row['to'] ?? [];

                if (!\is_array($to) || array_diff($to, array_map('strval', $known))) {
                    throw new \DomainException('Unknown group.');
                }

                $rule['to'] = array_values(array_unique(array_map('intval', $to)));
                sort($rule['to']);
            } elseif ($mode === 'all') {
                $rule['to'] = 'all';
            } elseif ($mode !== 'parent') {
                throw new \DomainException('Unknown choice.');
            }

            if (!\is_string($max) || !\is_string($kept)) {
                throw new \DomainException('Text required.');
            }

            if (trim($max) !== '') {
                if (!preg_match('/^\d{1,5}$/D', trim($max)) || (int) $max > self::HIGHEST) {
                    throw new \UnexpectedValueException('daymaximum');
                }

                $rule['max'] = (int) $max;
            }

            if (trim($kept) !== '') {
                if (!MailboxLimit::isValid(trim($kept))) {
                    throw new \UnexpectedValueException('mailboxlimit');
                }

                $rule['stored'] = (int) $kept;
            }

            $rules[$id] = $rule;
        }

        // Registered has no parent with a rule, so everybody and no maximum are the same as no rule.
        if (($rules[2]['to'] ?? null) === 'all') {
            unset($rules[2]['to']);
        }

        if (($rules[2]['max'] ?? null) === 0) {
            unset($rules[2]['max']);
        }

        $rules = array_filter($rules);
        ksort($rules);

        return $rules ? json_encode($rules, JSON_THROW_ON_ERROR) : '';
    }

    /**
     * The path of each group that counts, from the group itself to Registered. A group does not count when the user
     * is also in a group below it: that rule was made for fewer people. Groups outside Registered have no rules.
     *
     * @return int[][]
     */
    private static function mostSpecific(array $groups): array
    {
        $paths = [];

        foreach ($groups as $id) {
            $path = array_map('intval', UserGroupsHelper::getInstance()->get((int) $id)->path ?? []);

            if (\in_array(2, $path, true)) {
                $paths[(int) $id] = array_reverse($path);
            }
        }

        return array_filter($paths, static function (int $id) use ($paths): bool {
            foreach ($paths as $other => $path) {
                if ($other !== $id && \in_array($id, $path, true)) {
                    return false;
                }
            }

            return true;
        }, ARRAY_FILTER_USE_KEY);
    }

    /** The value of the group itself or of the nearest parent that has one. */
    private static function find(array $rules, array $path, string $name): mixed
    {
        foreach ($path as $id) {
            if (isset($rules[$id][$name])) {
                return $rules[$id][$name];
            }
        }

        return null;
    }

    /** The day in the time zone of the site, for example 20261228. A time zone that users can change would give them a new day. */
    private static function today(): int
    {
        return (int) (new Date('now', Factory::getApplication()->get('offset', 'UTC')))->format('Ymd', true);
    }

    private static function db(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }
}
