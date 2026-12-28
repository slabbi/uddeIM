<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;
use Uddeim\Component\Uddeim\Administrator\Helper\Reports;

/**
 * Database maintenance: the read-only check report and the repair action.
 * Moved from the legacy uddeIMmaintenanceCheckTrash(); the per-user-id loop
 * is replaced by set-based queries.
 */
class MaintenanceModel extends BaseDatabaseModel
{
    /** What repair() can do, in this order. */
    public const REPAIRS = ['others', 'users', 'mailbox', 'dates', 'files', 'lists', 'forwards', 'doubles'];

    /** Users that the report shows per check. */
    private const MAX_USERS = 200;

    /**
     * Ids (> 0) that uddeIM still references but that no longer exist as a
     * Joomla user, with the number of references per table.
     *
     * @return object[] id, sent, received, settings, blocker, blocked
     */
    public function getOrphans(): array
    {
        $db = $this->getDatabase();
        $parts = [
            'sent'     => ['#__uddeim', 'fromid'],
            'received' => ['#__uddeim', 'toid'],
            'settings' => ['#__uddeim_emn', 'userid'],
            'blocker'  => ['#__uddeim_blocks', 'blocker'],
            'blocked'  => ['#__uddeim_blocks', 'blocked'],
        ];
        $orphans = [];

        foreach ($parts as $name => [$table, $column]) {
            $query = $db->getQuery(true)
                ->select([$db->quoteName('t.' . $column, 'id'), 'COUNT(*) AS ' . $db->quoteName('n')])
                ->from($db->quoteName($table, 't'))
                ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('t.' . $column))
                ->where([$db->quoteName('t.' . $column) . ' > 0', $db->quoteName('u.id') . ' IS NULL'])
                ->group($db->quoteName('t.' . $column));

            foreach ($db->setQuery($query)->loadObjectList() as $row) {
                $id = (int) $row->id;
                $orphans[$id] ??= (object) ['id' => $id, 'sent' => 0, 'received' => 0, 'settings' => 0, 'blocker' => 0, 'blocked' => 0];
                $orphans[$id]->$name = (int) $row->n;
            }
        }

        ksort($orphans);

        return array_values($orphans);
    }

    /** @return int[] [inbox, outbox] messages with a trash date but not in the trash */
    public function getWrongTrashDates(): array
    {
        $db = $this->getDatabase();
        $count = function (string $flag, string $date) use ($db): int {
            $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__uddeim'))
                ->where([$db->quoteName($flag) . ' = 0', $db->quoteName($date) . ' IS NOT NULL']);

            return (int) $db->setQuery($query)->loadResult();
        };

        return [$count('totrash', 'totrashdate'), $count('totrashoutbox', 'totrashdateoutbox')];
    }

    /**
     * Uploads that were never sent. The file of a system message waits for the
     * confirmation of the sender, so a file counts after one day, as in the clean-up.
     *
     * @return string[] File ids
     */
    public function getTemporaryFiles(object $config): array
    {
        $db = $this->getDatabase();
        $since = (int) uddetime($config->timezone) - 86400;
        $query = $db->getQuery(true)
            ->select('DISTINCT ' . $db->quoteName('fileid'))
            ->from($db->quoteName('#__uddeim_attachments'))
            ->where([$db->quoteName('mid') . ' = -1', '(' . $db->quoteName('datum') . ' < :since OR ' . $db->quoteName('datum') . ' IS NULL)'])
            ->bind(':since', $since, ParameterType::INTEGER);

        return $db->setQuery($query)->loadColumn();
    }

    /**
     * What a clean-up would do now, without changing anything. A message that
     * is deleted is not counted as moved to the trash as well.
     *
     * @return int[] read, unread, sent (moved to the trash), trash, expired, reports (deleted), files
     */
    public function getPrunePreview(object $config): array
    {
        $db = $this->getDatabase();
        $where = uddeIMpruneConditions($config, uddetime($config->timezone));
        $deleted = '(' . $where['trash'] . ') OR (' . $where['expired'] . ')';
        $count = static fn (string $name, string $skip): string =>
            'COALESCE(SUM(CASE WHEN ' . $skip . ' THEN 0 WHEN ' . $where[$name] . ' THEN 1 ELSE 0 END), 0) AS ' . $db->quoteName('n_' . $name);

        $query = $db->getQuery(true)
            ->select([
                $count('read', $deleted),
                $count('unread', $deleted),
                $count('sent', $deleted),
                $count('trash', '1 = 0'),
                $count('expired', $where['trash']),
            ])
            ->from($db->quoteName('#__uddeim'));
        $row = $db->setQuery($query)->loadObject();

        return [
            'read'    => (int) $row->n_read,
            'unread'  => (int) $row->n_unread,
            'sent'    => (int) $row->n_sent,
            'trash'   => (int) $row->n_trash,
            'expired' => (int) $row->n_expired,
            'reports' => Reports::countOld($config),
            'files'   => \count(uddeIMgetUnusedFiles($config)),
        ];
    }

    /**
     * Contact lists that still contain a deleted user, or whose owner was
     * deleted. A list for all users stays in use without its owner.
     *
     * @return object[] id, userid (owner), userids, global
     */
    public function getOutdatedLists(): array
    {
        $db = $this->getDatabase();
        $lists = $db->setQuery($db->getQuery(true)
            ->select($db->quoteName(['id', 'userid', 'userids', 'global']))
            ->from($db->quoteName('#__uddeim_userlists')))->loadObjectList();
        $needed = [];

        foreach ($lists as $list) {
            $ids = array_map('intval', explode(',', $list->userids));

            if (!(int) $list->global) {
                $ids[] = (int) $list->userid;
            }

            $needed[$list->id] = array_filter($ids, static fn (int $id): bool => $id > 0);
        }

        $known = $this->existingUsers(array_unique(array_merge([], ...array_values($needed))));

        return array_values(array_filter($lists, static fn ($list): bool => (bool) array_diff_key(array_flip($needed[$list->id]), $known)));
    }

    /** @return array The ids that exist in Joomla, as keys */
    private function existingUsers(array $all): array
    {
        $db = $this->getDatabase();
        $known = [];

        foreach (array_chunk($all, 1000) as $ids) {
            $query = $db->getQuery(true)->select($db->quoteName('id'))->from($db->quoteName('#__users'))->whereIn($db->quoteName('id'), $ids);
            $known += array_flip($db->setQuery($query)->loadColumn());
        }

        return $known;
    }

    /** @return object[] userid: users who forward their messages to a user who was deleted */
    public function getBrokenForwards(): array
    {
        $db = $this->getDatabase();

        return $db->setQuery($db->getQuery(true)
            ->select('DISTINCT ' . $db->quoteName('e.userid'))
            ->from($db->quoteName('#__uddeim_emn', 'e'))
            ->join('INNER', $db->quoteName('#__users', 'o'), $db->quoteName('o.id') . ' = ' . $db->quoteName('e.userid'))
            ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('e.autoforwardid'))
            ->where([$db->quoteName('e.autoforward') . ' = 1', $db->quoteName('e.autoforwardid') . ' > 0', $db->quoteName('u.id') . ' IS NULL']))->loadObjectList();
    }

    /** @return object[] userid: users with more than one row of uddeIM settings */
    public function getDoubleSettings(): array
    {
        $db = $this->getDatabase();

        return $db->setQuery($db->getQuery(true)
            ->select($db->quoteName('userid'))
            ->from($db->quoteName('#__uddeim_emn'))
            ->group($db->quoteName('userid'))
            ->having('COUNT(*) > 1'))->loadObjectList();
    }

    /** Everything the check report shows. */
    public function getReport(object $config): array
    {
        $where = $this->orphanMessageConditions();
        $found = $this->getFoundUsers();
        $checks = [
            'users'    => \count($found['users']),
            'mailbox'  => $this->countMessages($where['mailbox']),
            'dates'    => array_sum($this->getWrongTrashDates()),
            'files'    => \count($this->getTemporaryFiles($config)),
            'lists'    => array_sum($found['lists']),
            'forwards' => \count($found['forwards']),
            'doubles'  => \count($found['doubles']),
        ];

        return [
            // Number found per check; each key is also a repair, see repair().
            'checks' => $checks,
            // Messages that other users still have. Not a problem, but they can be deleted.
            'others' => $this->countMessages($where['others']),
            // Users concerned, per check.
            'found'  => array_map(fn (array $numbers): object => $this->describeUsers($numbers), $found),
            'todo'   => (bool) array_filter($checks),
        ];
    }

    /**
     * The users concerned per check. Unsent attachments have no user.
     *
     * @return int[][] Check => user id => number. User 0 is a visitor.
     */
    private function getFoundUsers(): array
    {
        $where = $this->orphanMessageConditions();
        $count = static fn (array $rows): array => array_count_values(array_map(static fn (object $row): int => (int) $row->userid, $rows));
        $found = ['users' => []];

        foreach ($this->getOrphans() as $orphan) {
            if ($orphan->settings || $orphan->blocker || $orphan->blocked) {
                $found['users'][$orphan->id] = $orphan->settings + $orphan->blocker + $orphan->blocked;
            }
        }

        // A copy that a deleted user sent to themselves counts once, as received.
        $found['mailbox'] = $this->countPerUser(
            $where['toGone'] . ' AND (totrash = 0 OR (fromid = toid AND totrashoutbox = 0) OR ' . $where['dead'] . ')',
            $where['fromGone'] . ' AND fromid <> toid AND (totrashoutbox = 0 OR ' . $where['dead'] . ')'
        );
        $found['others']   = $this->countPerUser($where['othersSent'], $where['othersReceived']);
        $found['dates']    = $this->countPerUser('totrash = 0 AND totrashdate IS NOT NULL', 'totrashoutbox = 0 AND totrashdateoutbox IS NOT NULL');
        $found['lists']    = $count($this->getOutdatedLists());
        $found['forwards'] = $count($this->getBrokenForwards());
        $found['doubles']  = $count($this->getDoubleSettings());

        return $found;
    }

    /** @return int[] User id => number of messages, for a condition on the recipient and one on the sender */
    private function countPerUser(string $received, string $sent): array
    {
        $db = $this->getDatabase();
        $numbers = [];

        foreach (['toid' => $received, 'fromid' => $sent] as $column => $where) {
            $query = $db->getQuery(true)
                ->select([$db->quoteName($column, 'id'), 'COUNT(*) AS ' . $db->quoteName('n')])
                ->from($db->quoteName('#__uddeim'))
                ->where($where)
                ->group($db->quoteName($column));

            foreach ($db->setQuery($query)->loadObjectList() as $row) {
                $numbers[(int) $row->id] = ($numbers[(int) $row->id] ?? 0) + (int) $row->n;
            }
        }

        return $numbers;
    }

    /**
     * The first users of a check, with their names.
     *
     * @return object total, users (id, username or null for a deleted user, number)
     */
    private function describeUsers(array $numbers): object
    {
        ksort($numbers);
        $shown = \array_slice($numbers, 0, self::MAX_USERS, true);
        $names = [];

        if ($shown) {
            $db = $this->getDatabase();
            $query = $db->getQuery(true)->select($db->quoteName(['id', 'username']))->from($db->quoteName('#__users'))->whereIn($db->quoteName('id'), array_keys($shown));
            $names = $db->setQuery($query)->loadAssocList('id', 'username');
        }

        $users = [];

        foreach ($shown as $id => $number) {
            $users[] = (object) ['id' => $id, 'username' => $names[$id] ?? null, 'number' => $number];
        }

        return (object) ['total' => \count($numbers), 'users' => $users];
    }

    /**
     * Messages from and to deleted users. One record holds the message for the
     * sender and the recipient, each with its own trash flag. User 0 is a
     * visitor, who has no mailbox.
     *
     * @param int[]|null $only Only for these deleted users, null for all
     *
     * @return string[] toGone, fromGone: the recipient or the sender was deleted;
     *                  dead: only deleted users and visitors, and nobody has it in a mailbox any more;
     *                  mailbox: still in the mailbox of a deleted user, or dead;
     *                  others: in the outbox (othersSent) or the inbox or archive (othersReceived) of an existing user
     */
    private function orphanMessageConditions(?array $only = null): array
    {
        $db = $this->getDatabase();
        $users = '(' . $db->getQuery(true)->select($db->quoteName('id'))->from($db->quoteName('#__users')) . ')';
        $toGone = '(toid > 0 AND toid NOT IN ' . $users . ')';
        $fromGone = '(fromid > 0 AND fromid NOT IN ' . $users . ')';
        $dead = '((toid > 0 OR fromid > 0) AND (toid = 0 OR (totrash = 1 AND ' . $toGone . ')) AND (fromid = 0 OR (totrashoutbox = 1 AND ' . $fromGone . ')))';

        if ($only !== null) {
            $toGone = '(' . $toGone . $this->limitTo('toid', $only) . ')';
            $fromGone = '(' . $fromGone . $this->limitTo('fromid', $only) . ')';
        }

        $sent = '(' . $toGone . ' AND fromid IN ' . $users . ' AND totrashoutbox = 0)';
        $received = '(' . $fromGone . ' AND toid IN ' . $users . ' AND totrash = 0)';

        return [
            'toGone'         => $toGone,
            'fromGone'       => $fromGone,
            'dead'           => $dead,
            'mailbox'        => '((' . $toGone . ' AND (totrash = 0 OR ' . $dead . ')) OR (' . $fromGone . ' AND (totrashoutbox = 0 OR ' . $dead . ')))',
            'othersSent'     => $sent,
            'othersReceived' => $received,
            'others'         => '(' . $sent . ' OR ' . $received . ')',
        ];
    }

    /** SQL that limits a query to the chosen users, '' for all users. */
    private function limitTo(string $column, ?array $only): string
    {
        return $only === null ? '' : ' AND ' . $column . ' IN (' . implode(',', array_map('intval', $only) ?: [-1]) . ')';
    }

    private function countMessages(string $where): int
    {
        $db = $this->getDatabase();

        return (int) $db->setQuery($db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__uddeim'))->where($where))->loadResult();
    }

    /**
     * Do the chosen repairs. The normal clean-up of expired messages and
     * attachments is not part of it.
     *
     * @param string[] $chosen Names from REPAIRS
     * @param int[][]  $only   Name => user ids, for a repair that is limited to some of the users found
     *
     * @return int[] Name => number repaired, counted as in the report
     */
    public function repair(object $config, array $chosen, array $only = []): array
    {
        $done = [];

        foreach (array_intersect(self::REPAIRS, $chosen) as $name) {
            $users = $only[$name] ?? null;
            $done[$name] = match ($name) {
                'others'   => $this->deleteMessages($this->orphanMessageConditions($users)['others']),
                'users'    => $this->repairUsers($users),
                'mailbox'  => $this->repairMailboxes($users),
                'dates'    => $this->repairDates($users),
                'files'    => $this->repairFiles($config),
                'lists'    => $this->repairLists($users),
                'forwards' => $this->repairForwards($users),
                'doubles'  => $this->repairDoubles($users),
            };
        }

        return $done;
    }

    /** Leave out the rows of users who were not chosen. */
    private function chosenRows(array $rows, ?array $only): array
    {
        return $only === null ? $rows : array_values(array_filter($rows, static fn (object $row): bool => \in_array((int) $row->userid, $only, true)));
    }

    private function deleteMessages(string $where): int
    {
        $db = $this->getDatabase();
        $db->setQuery($db->getQuery(true)->delete($db->quoteName('#__uddeim'))->where($where))->execute();

        return (int) $db->getAffectedRows();
    }

    /** Remove the settings and blocks of deleted users. */
    private function repairUsers(?array $only): int
    {
        $db = $this->getDatabase();
        $ids = array_map(static fn (object $o): int => $o->id, array_filter($this->getOrphans(), static fn (object $o): bool => $o->settings || $o->blocker || $o->blocked));
        $ids = $only === null ? $ids : array_values(array_intersect($ids, $only));

        foreach (array_chunk($ids, 1000) as $some) {
            foreach ([['#__uddeim_emn', 'userid'], ['#__uddeim_blocks', 'blocker'], ['#__uddeim_blocks', 'blocked']] as [$table, $column]) {
                $db->setQuery($db->getQuery(true)->delete($db->quoteName($table))->whereIn($db->quoteName($column), $some))->execute();
            }
        }

        return \count($ids);
    }

    /**
     * Empty the mailboxes of deleted users. Messages that nobody has any more are
     * deleted. For the others only the side of the deleted user goes to the trash,
     * with an old date, so that the clean-up deletes the message once the other
     * user has it in the trash too.
     */
    private function repairMailboxes(?array $only): int
    {
        $db = $this->getDatabase();
        $where = $this->orphanMessageConditions($only);
        $number = $this->countMessages($where['mailbox']);

        foreach ([['toGone', 'totrash', 'totrashdate'], ['fromGone', 'totrashoutbox', 'totrashdateoutbox']] as [$gone, $flag, $date]) {
            $db->setQuery($db->getQuery(true)
                ->update($db->quoteName('#__uddeim'))
                ->set([$db->quoteName($flag) . ' = 1', $db->quoteName($date) . ' = 1'])
                ->where([$where[$gone], $db->quoteName($flag) . ' = 0']))->execute();
        }

        $this->deleteMessages('(' . $where['toGone'] . ' OR ' . $where['fromGone'] . ') AND ' . $where['dead']);

        return $number;
    }

    private function repairDates(?array $only): int
    {
        $db = $this->getDatabase();
        $number = 0;

        foreach ([['toid', 'totrash', 'totrashdate'], ['fromid', 'totrashoutbox', 'totrashdateoutbox']] as [$user, $flag, $date]) {
            $db->setQuery($db->getQuery(true)
                ->update($db->quoteName('#__uddeim'))
                ->set($db->quoteName($date) . ' = NULL')
                ->where($db->quoteName($flag) . ' = 0 AND ' . $db->quoteName($date) . ' IS NOT NULL' . $this->limitTo($user, $only)))->execute();
            $number += (int) $db->getAffectedRows();
        }

        return $number;
    }

    private function repairFiles(object $config): int
    {
        $files = $this->getTemporaryFiles($config);
        uddeIMpreSaveAttachmentsRemove($config, $files);

        return \count($files);
    }

    /** Take deleted users out of contact lists and delete the lists of deleted users, except lists for all users. */
    private function repairLists(?array $only): int
    {
        $db = $this->getDatabase();
        $lists = $this->chosenRows($this->getOutdatedLists(), $only);

        foreach ($lists as $list) {
            if (!(int) $list->global && (int) $list->userid > 0 && !$this->existingUsers([(int) $list->userid])) {
                $id = (int) $list->id;
                $db->setQuery($db->getQuery(true)->delete($db->quoteName('#__uddeim_userlists'))->where($db->quoteName('id') . ' = :id')->bind(':id', $id, ParameterType::INTEGER))->execute();

                continue;
            }

            $members = array_filter(array_map('intval', explode(',', $list->userids)), static fn (int $id): bool => $id > 0);
            $known = $this->existingUsers($members);
            $row = (object) ['id' => $list->id, 'userids' => implode(',', array_filter($members, static fn (int $id): bool => isset($known[$id])))];
            $db->updateObject('#__uddeim_userlists', $row, 'id');
        }

        return \count($lists);
    }

    /** Switch off forwarding to a deleted user. A user with double settings keeps a row that forwards to an existing user. */
    private function repairForwards(?array $only): int
    {
        $db = $this->getDatabase();
        $ids = array_map(static fn (object $row): int => (int) $row->userid, $this->chosenRows($this->getBrokenForwards(), $only));
        $users = $db->getQuery(true)->select($db->quoteName('id'))->from($db->quoteName('#__users'));

        foreach (array_chunk($ids, 1000) as $some) {
            $db->setQuery($db->getQuery(true)
                ->update($db->quoteName('#__uddeim_emn'))
                ->set([$db->quoteName('autoforward') . ' = 0', $db->quoteName('autoforwardid') . ' = 0'])
                ->where([$db->quoteName('autoforward') . ' = 1', $db->quoteName('autoforwardid') . ' > 0', $db->quoteName('autoforwardid') . ' NOT IN (' . $users . ')'])
                ->whereIn($db->quoteName('userid'), $some))->execute();
        }

        return \count($ids);
    }

    /** Keep the oldest row of settings of a user, the one that uddeIM reads. */
    private function repairDoubles(?array $only): int
    {
        $db = $this->getDatabase();
        $rows = $this->chosenRows($this->getDoubleSettings(), $only);

        foreach ($rows as $row) {
            $userId = (int) $row->userid;
            $keep = (int) $db->setQuery($db->getQuery(true)->select('MIN(' . $db->quoteName('id') . ')')->from($db->quoteName('#__uddeim_emn'))
                ->where($db->quoteName('userid') . ' = :userid')->bind(':userid', $userId, ParameterType::INTEGER))->loadResult();
            $db->setQuery($db->getQuery(true)->delete($db->quoteName('#__uddeim_emn'))
                ->where([$db->quoteName('userid') . ' = :userid', $db->quoteName('id') . ' <> :id'])
                ->bind(':userid', $userId, ParameterType::INTEGER)->bind(':id', $keep, ParameterType::INTEGER))->execute();
        }

        return \count($rows);
    }

    /** Routines of the uddeIM task plugin. */
    public const TASK_TYPES = ['messages' => 'uddeim.messages', 'files' => 'uddeim.files'];

    /**
     * State of the scheduled tasks of uddeIM: whether the task plugin is
     * installed and enabled, and per routine the tasks that are not trashed.
     *
     * @return array plugin (null = not installed, else enabled 0/1), pluginId, tasks [routine => object[]]
     */
    public function getScheduledTasks(): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['extension_id', 'enabled']))
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
            ->where($db->quoteName('folder') . ' = ' . $db->quote('task'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('uddeim'));
        $plugin = $db->setQuery($query)->loadObject();
        $result = ['plugin' => $plugin ? (int) $plugin->enabled : null, 'pluginId' => $plugin ? (int) $plugin->extension_id : 0,
            'tasks' => array_fill_keys(array_keys(self::TASK_TYPES), [])];

        try {
            $query = $db->getQuery(true)
                ->select($db->quoteName(['id', 'title', 'type', 'state', 'last_execution', 'next_execution', 'last_exit_code']))
                ->from($db->quoteName('#__scheduler_tasks'))
                ->whereIn($db->quoteName('type'), array_values(self::TASK_TYPES), ParameterType::STRING)
                ->where($db->quoteName('state') . ' >= 0')
                ->order($db->quoteName('id'));
            foreach ($db->setQuery($query)->loadObjectList() as $task) {
                $result['tasks'][array_search($task->type, self::TASK_TYPES, true)][] = $task;
            }
        } catch (\RuntimeException $e) {
            // No scheduler table (component removed): show no tasks.
        }

        return $result;
    }

    /**
     * True when the settings leave a clean-up to a scheduled task, but no
     * enabled task does it. The inbox does not take over then.
     */
    public function isCleanupStopped(object $config): bool
    {
        $waits = [
            'messages' => (int) $config->adminignitiononly === 3,
            'files'    => (int) $config->fileadminignitiononly === 3 && (int) $config->enableattachment === 1,
        ];

        if (!array_filter($waits)) {
            return false;
        }

        $sched = $this->getScheduledTasks();

        foreach (array_keys(array_filter($waits)) as $routine) {
            $enabled = array_filter($sched['tasks'][$routine], static fn (object $task): bool => (int) $task->state === 1);

            if ($sched['plugin'] !== 1 || !$enabled) {
                return true;
            }
        }

        return false;
    }

    /**
     * Enable the task plugin and create the tasks that are missing, once a day.
     * Existing tasks stay as they are, also when they are disabled.
     *
     * @throws \RuntimeException When the plugin is not installed or a task cannot be saved
     */
    public function setupScheduledTasks(): void
    {
        $sched = $this->getScheduledTasks();

        if ($sched['plugin'] === null) {
            throw new \RuntimeException(Text::_('COM_UDDEIM_TASKS_NOPLUGIN'));
        }

        if ($sched['plugin'] === 0) {
            $db    = $this->getDatabase();
            $query = $db->getQuery(true)
                ->update($db->quoteName('#__extensions'))
                ->set($db->quoteName('enabled') . ' = 1')
                ->where($db->quoteName('extension_id') . ' = ' . $sched['pluginId']);
            $db->setQuery($query)->execute();
            $this->cleanCache('com_plugins');
        }

        $app = Factory::getApplication();
        $app->getLanguage()->load('plg_task_uddeim', JPATH_PLUGINS . '/task/uddeim');
        $factory = $app->bootComponent('com_scheduler')->getMVCFactory();

        foreach (['messages' => '01:00', 'files' => '01:30'] as $routine => $time) {
            if ($sched['tasks'][$routine]) {
                continue;
            }

            $model = $factory->createModel('Task', 'Administrator', ['ignore_request' => true]);
            $saved = $model->save([
                'id'              => 0,
                'title'           => Text::_('PLG_TASK_UDDEIM_' . strtoupper($routine) . '_TITLE'),
                'type'            => self::TASK_TYPES[$routine],
                'state'           => 1,
                'execution_rules' => ['rule-type' => 'interval-days', 'interval-days' => 1, 'exec-day' => 1, 'exec-time' => $time],
                'params'          => [
                    'individual_log' => false,
                    'log_file'       => '',
                    'notifications'  => ['success_mail' => 0, 'failure_mail' => 1, 'fatal_failure_mail' => 1, 'orphan_mail' => 1],
                ],
            ]);

            if (!$saved) {
                throw new \RuntimeException((string) $model->getError());
            }
        }
    }
}
