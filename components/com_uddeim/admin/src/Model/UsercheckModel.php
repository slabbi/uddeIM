<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Uddeim\Component\Uddeim\Administrator\Helper\MailboxLimit;
use Uddeim\Component\Uddeim\Administrator\Helper\Reports;

/**
 * Report about one user: numbers, settings and blocks, and restoring messages
 * from the trash of that user. It never reads the content of a message.
 * Deleted users can be checked too.
 */
class UsercheckModel extends BaseDatabaseModel
{
    /**
     * The user to check: a user id, or an exact username.
     *
     * @return int User id, 0 when there is no such user and uddeIM has nothing for that id either
     */
    public function findUserId(string $search): int
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__users'))
            ->where($db->quoteName('username') . ' = :username')
            ->bind(':username', $search);
        $id = (int) $db->setQuery($query, 0, 1)->loadResult();

        // A username can be a number too, so an id only counts when no username matches.
        if ($id || !preg_match('/^#?([1-9][0-9]{0,9})$/D', $search, $match)) {
            return $id;
        }

        $id = (int) $match[1];

        return $this->getAccount($id) || $this->isReferenced($id) ? $id : 0;
    }

    /** @return object|null id, name, username, block, lastvisitDate; null for a deleted user */
    public function getAccount(int $userId): ?object
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'name', 'username', 'block', 'lastvisitDate']))
            ->from($db->quoteName('#__users'))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $userId, ParameterType::INTEGER);

        return $db->setQuery($query)->loadObject() ?: null;
    }

    /** Whether uddeIM still has something of this user id. */
    private function isReferenced(int $userId): bool
    {
        foreach ([['#__uddeim', 'toid'], ['#__uddeim', 'fromid'], ['#__uddeim_emn', 'userid'], ['#__uddeim_blocks', 'blocker'], ['#__uddeim_blocks', 'blocked'], ['#__uddeim_userlists', 'userid']] as [$table, $column]) {
            if ($this->count($table, $column, $userId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Everything the page shows.
     *
     * @return array id, account, messages, settings, inactive, blocked, blockers, lists, reported, trash, limit, findings
     */
    public function getReport(int $userId, object $config): array
    {
        $report = [
            'id'       => $userId,
            'account'  => $this->getAccount($userId),
            'messages' => $this->getMessageCounts($userId, $config),
            'settings' => $this->getSettings($userId),
            'inactive' => $this->getInactive($userId, $config),
            'blocked'  => $this->getBlocks('blocker', 'blocked', $userId),
            'blockers' => $this->getBlocks('blocked', 'blocker', $userId),
            'lists'    => $this->getContactLists($userId),
            'reported' => $this->count('#__uddeim_spam', 'fromid', $userId, "`reason` <> '" . Reports::AUTOMATIC . "'"),
            'trash'    => $this->getTrashDays($userId, $config),
        ];
        $report['limit']    = $this->getLimit($report['messages'], $report['account'], $config);
        $report['findings'] = $this->getFindings($report, $config);

        return $report;
    }

    /** Numbers per mailbox. */
    private function getMessageCounts(int $userId, object $config): object
    {
        $db    = $this->getDatabase();
        $where = self::mailboxConditions($config);
        // Messages encrypted with a key that is not in the settings.
        $known = implode(', ', array_map([$db, 'quote'], array_keys(\UddeimConfigDefaults::readingKeys((string) $config->cryptkey, (string) $config->oldcryptkeys))));
        $key = '((' . $db->quoteName('cryptmode') . ' = 1 AND ' . $db->quoteName('crypthash') . " <> '' AND " . $db->quoteName('crypthash') . ' NOT IN (' . $known . ')'
            . ') OR (' . $db->quoteName('cryptmode') . ' = 5 AND ' . $db->quoteName('crypthash') . ' <> ' . $db->quote(uddeIMsiteKeyId()) . '))';

        $where['received'] += [
            'unread'        => $where['received']['inbox'] . ' AND toread = 0',
            'forumNotices'  => $where['received']['inbox'] . " AND fromid = 0 AND systemflag <> 0 AND systemmessage = 'Forum'",
            'receivedDates' => 'totrash = 0 AND totrashdate IS NOT NULL',
            'receivedKey'   => 'totrash = 0 AND ' . $key,
        ];
        $where['sent'] += [
            'sentHeld'  => $where['sent']['outbox'] . ' AND `delayed` <> 0',
            'sentDates' => 'totrashoutbox = 0 AND totrashdateoutbox IS NOT NULL',
            'sentKey'   => 'totrashoutbox = 0 AND toid <> fromid AND ' . $key,
        ];
        $counts = [];

        foreach (['received' => 'toid', 'sent' => 'fromid'] as $side => $column) {
            $query = $db->getQuery(true);

            foreach ($where[$side] as $name => $condition) {
                $query->select('COALESCE(SUM(CASE WHEN ' . $condition . ' THEN 1 ELSE 0 END), 0) AS ' . $db->quoteName($name));
            }

            $counts += $this->ofUser($query, $column, $userId);
        }

        return (object) array_map('intval', $counts);
    }

    /**
     * What is in each mailbox, as on the site: a message that waits for approval
     * is not in the inbox yet. Trashed messages that the user no longer sees in
     * the trash are not counted. A copy to the sender (from and to the same user)
     * and a system message are not in the outbox trash of the sender.
     *
     * @return string[][] received (for the recipient) and sent (for the sender): mailbox => SQL condition
     */
    public static function mailboxConditions(object $config): array
    {
        $since = (int) (uddetime($config->timezone) - (float) $config->TrashLifespan * 86400);

        return [
            'received' => [
                'inbox'         => 'totrash = 0 AND archived = 0 AND `delayed` = 0',
                'archive'       => 'totrash = 0 AND archived = 1',
                'receivedHeld'  => 'totrash = 0 AND `delayed` <> 0',
                'receivedTrash' => 'totrash = 1 AND totrashdate >= ' . $since,
            ],
            'sent' => [
                'outbox'    => 'totrashoutbox = 0 AND systemflag = 0',
                'sentTrash' => 'totrashoutbox = 1 AND totrashdateoutbox >= ' . $since . ' AND toid <> fromid AND systemflag = 0',
            ],
        ];
    }

    /** @return string[] SQL conditions for the trash: received, sent */
    private function trashConditions(object $config): array
    {
        $where = self::mailboxConditions($config);

        return ['received' => $where['received']['receivedTrash'], 'sent' => $where['sent']['sentTrash']];
    }

    /** SQL for the day of a trash date, in the time zone of the administrator. */
    private function trashDay(string $column, object $config): string
    {
        return 'FLOOR((' . $column . ' + ' . (uddeIMlocalDate(uddetime($config->timezone), $config)->getOffset() - (int) ((float) $config->timezone * 3600)) . ') / 86400)';
    }

    /**
     * The trash of the user per day, newest first.
     *
     * @return object[] Day number since 1970 => received, sent, old (would go back to the trash with the next clean-up)
     */
    public function getTrashDays(int $userId, object $config): array
    {
        $db    = $this->getDatabase();
        $where = $this->trashConditions($config);
        $now   = uddetime($config->timezone);
        // The same periods as in uddeIMpruneConditions(), for a message that is no longer in the trash.
        $older    = static fn ($days, string $date = 'datum'): string => $date . ' < ' . (int) ($now - (float) $days * 86400);
        $archived = $config->allowarchive ? 'archived = 0 AND ' : '';
        $notices  = (int) $config->noticelifespan > 0
            ? " OR (toread = 1 AND fromid = 0 AND systemflag <> 0 AND systemmessage = 'Forum' AND " . $older($config->noticelifespan) . ' AND ' . $older($config->noticelifespan, 'toreaddate') . ')' : '';
        $old      = [
            'received' => $archived . '((toread = 1 AND ' . $older($config->ReadMessagesLifespan) . ' AND ' . $older($config->ReadMessagesLifespan, 'toreaddate') . ') OR (toread = 0 AND `delayed` = 0 AND ' . $older($config->UnreadMessagesLifespan) . ')' . $notices . ')',
            'sent'     => $older($config->SentMessagesLifespan),
        ];
        $days = [];

        foreach (['received' => ['toid', 'totrashdate'], 'sent' => ['fromid', 'totrashdateoutbox']] as $kind => [$user, $date]) {
            $query = $db->getQuery(true)
                ->select([$this->trashDay($date, $config) . ' AS ' . $db->quoteName('day'), 'COUNT(*) AS ' . $db->quoteName('n'), 'SUM(CASE WHEN ' . $old[$kind] . ' THEN 1 ELSE 0 END) AS ' . $db->quoteName('old')])
                ->from($db->quoteName('#__uddeim'))
                ->where([$db->quoteName($user) . ' = :userid', $where[$kind]])
                ->bind(':userid', $userId, ParameterType::INTEGER)
                ->group($this->trashDay($date, $config));

            foreach ($db->setQuery($query)->loadObjectList() as $row) {
                $day          = (int) $row->day;
                $days[$day] ??= (object) ['received' => 0, 'sent' => 0, 'old' => 0];
                $days[$day]->$kind = (int) $row->n;
                $days[$day]->old  += (int) $row->old;
            }
        }

        krsort($days);

        return $days;
    }

    /**
     * Restore what the user trashed on these days: received messages to the
     * inbox or archive, sent messages to the outbox. The other person's side of
     * a message does not change.
     *
     * @param int[] $days Day numbers from getTrashDays()
     *
     * @return int[] [received, sent] messages restored
     */
    public function restoreTrash(int $userId, array $days, object $config): array
    {
        $days = array_values(array_unique(array_map('intval', $days)));

        if (!$days) {
            return [0, 0];
        }

        $db    = $this->getDatabase();
        $where = $this->trashConditions($config);
        $done  = [];

        foreach (['received' => ['toid', 'totrash', 'totrashdate'], 'sent' => ['fromid', 'totrashoutbox', 'totrashdateoutbox']] as $kind => [$user, $flag, $date]) {
            $query = $db->getQuery(true)
                ->update($db->quoteName('#__uddeim'))
                ->where([$db->quoteName($user) . ' = :userid', $where[$kind], $this->trashDay($date, $config) . ' IN (' . implode(',', $days) . ')'])
                ->bind(':userid', $userId, ParameterType::INTEGER)
                ->set([$db->quoteName($flag) . ' = 0', $db->quoteName($date) . ' = NULL']);

            // Without the archive the message goes to the inbox, as when the user restores it.
            if ($kind === 'received' && !$config->allowarchive) {
                $query->set($db->quoteName('archived') . ' = 0');
            }

            $db->setQuery($query)->execute();
            $done[] = (int) $db->getAffectedRows();
        }

        return $done;
    }

    private function ofUser(QueryInterface $query, string $column, int $userId): array
    {
        $db = $this->getDatabase();
        $query->from($db->quoteName('#__uddeim'))
            ->where($db->quoteName($column) . ' = :userid')
            ->bind(':userid', $userId, ParameterType::INTEGER);

        return $db->setQuery($query)->loadAssoc();
    }

    /** @return object[] Settings rows, normally one or none, with the user that messages are forwarded to */
    private function getSettings(int $userId): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['e.id', 'e.status', 'e.popup', 'e.public', 'e.remindersent', 'e.lastsent', 'e.autoresponder', 'e.autoforward', 'e.autoforwardid', 'e.moderated', 'e.locked']))
            ->select($db->quoteName('u.username', 'forwardname'))
            ->from($db->quoteName('#__uddeim_emn', 'e'))
            ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('e.autoforwardid'))
            ->where($db->quoteName('e.userid') . ' = :userid')
            ->bind(':userid', $userId, ParameterType::INTEGER)
            ->order($db->quoteName('e.id'));

        return $db->setQuery($query)->loadObjectList();
    }

    /**
     * Functions that the settings of uddeIM do not offer to this user. What the
     * user chose for them is kept, but has no effect.
     *
     * @return bool[] Name of the function => true
     */
    private function getInactive(int $userId, object $config): array
    {
        $groups  = uddeIMgetGID($userId);
        $admin   = uddeIMisAdmin($groups) || uddeIMisAdmin2($groups, $config);
        $special = uddeIMisSpecial($groups) || uddeIMisSpecial2($groups, $config);
        // 1: everyone, 2: administrators, 3: special users.
        $offered = static fn ($setting): bool => match ((int) $setting) {
            1       => true,
            2       => $admin,
            3       => $special,
            default => false,
        };

        return array_filter([
            'notification'  => !$offered($config->allowemailnotify),
            'popup'         => !$config->allowpopup,
            'public'        => !$config->pubfrontend || uddeIMisRecipientBlockedPublic($userId, $config),
            'mailboxlimit'  => $admin || (!$config->inboxlimit && !$config->allowarchive),
            'autoresponder' => !$offered($config->autoresponder),
            'autoforward'   => !$offered($config->autoforward),
            'blocks'        => !$config->blocksystem,
        ]);
    }

    /** @return object[] id, username (null for a deleted user) of the users on the other side of a block */
    private function getBlocks(string $own, string $other, int $userId): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('DISTINCT ' . $db->quoteName('b.' . $other, 'id'))
            ->select($db->quoteName('u.username'))
            ->from($db->quoteName('#__uddeim_blocks', 'b'))
            ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('b.' . $other))
            ->where($db->quoteName('b.' . $own) . ' = :userid')
            ->bind(':userid', $userId, ParameterType::INTEGER)
            ->order($db->quoteName('u.username'));

        return $db->setQuery($query)->loadObjectList();
    }

    /** @return int[] [number of contact lists, number of members who no longer exist] */
    private function getContactLists(int $userId): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('userids'))
            ->from($db->quoteName('#__uddeim_userlists'))
            ->where($db->quoteName('userid') . ' = :userid')
            ->bind(':userid', $userId, ParameterType::INTEGER);
        $lists   = $db->setQuery($query)->loadColumn();
        $members = array_unique(array_filter(array_map('intval', explode(',', implode(',', $lists))), static fn (int $id): bool => $id > 0));
        $gone    = 0;

        foreach (array_chunk($members, 500) as $ids) {
            $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__users'))
                ->whereIn($db->quoteName('id'), $ids);
            $gone += \count($ids) - (int) $db->setQuery($query)->loadResult();
        }

        return [\count($lists), $gone];
    }

    /**
     * The limit of the mailbox, as uddeIM applies it on the site.
     *
     * @return array{int, int, string}|null [used, maximum, whose limit it is], null when this user has no limit
     */
    private function getLimit(object $messages, ?object $account, object $config): ?array
    {
        $groups = $account ? uddeIMgetGID((int) $account->id) : [];

        if (!$account || uddeIMisAdmin($groups) || uddeIMisAdmin2($groups, $config) || (!$config->inboxlimit && !$config->allowarchive)) {
            return null;
        }

        // Without the archive only the inbox counts, without a limit for the inbox only the archive.
        // Forum notices in the inbox do not count, see uddeIMgetLimitCount().
        $used = ($config->allowarchive ? $messages->archive : 0) + ($config->inboxlimit ? $messages->inbox - $messages->forumNotices : 0);

        return [$used, ...MailboxLimit::find((int) $account->id, $config, $groups)];
    }

    /**
     * What needs attention: language key => number. The key is
     * COM_UDDEIM_USERCHECK_FOUND_ followed by the name used here.
     *
     * @return int[]
     */
    private function getFindings(array $report, object $config): array
    {
        $messages = $report['messages'];
        $settings = $report['settings'][0] ?? null;
        $gone     = static fn (array $blocks): int => \count(array_filter($blocks, static fn (object $block): bool => $block->username === null));
        $forward  = $settings && $settings->autoforward;

        return array_filter([
            'LOCKED'         => $settings ? (int) $settings->locked : 0,
            'FULL'           => $report['limit'] && $report['limit'][0] >= $report['limit'][1] ? $report['limit'][0] : 0,
            'FORWARD_GONE'   => $forward && $settings->forwardname === null ? 1 : 0,
            'FORWARD_SELF'   => $forward && (int) $settings->autoforwardid === $report['id'] ? 1 : 0,
            'SETTINGS_TWICE' => \count($report['settings']) > 1 ? \count($report['settings']) : 0,
            'BLOCKS_GONE'    => $gone($report['blocked']) + $gone($report['blockers']),
            'LISTS_GONE'     => $report['lists'][1],
            'DATES'          => $messages->receivedDates + $messages->sentDates,
            'KEY'            => $messages->receivedKey + $messages->sentKey,
            'REPORTED'       => $report['reported'],
        ]);
    }

    private function count(string $table, string $column, int $userId, string $condition = ''): int
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName($table))
            ->where($db->quoteName($column) . ' = :userid')
            ->bind(':userid', $userId, ParameterType::INTEGER);

        if ($condition !== '') {
            $query->where($condition);
        }

        return (int) $db->setQuery($query)->loadResult();
    }
}
