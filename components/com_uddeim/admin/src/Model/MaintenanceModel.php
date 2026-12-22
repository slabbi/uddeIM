<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;

/**
 * Database maintenance: the read-only check report and the repair action.
 * Moved from the legacy uddeIMmaintenanceCheckTrash(); the per-user-id loop
 * is replaced by set-based queries.
 */
class MaintenanceModel extends BaseDatabaseModel
{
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

    /**
     * Per existing user: messages in the inbox, trashed from the inbox,
     * in the outbox and trashed from the outbox.
     *
     * @return object[] id, username, inbox, inboxTrashed, outbox, outboxTrashed
     */
    public function getUserCounts(): array
    {
        $db = $this->getDatabase();
        $sum = static fn (string $column, string $trash, int $value): string =>
            'SUM(CASE WHEN ' . $db->quoteName('m.' . $column) . ' = ' . $db->quoteName('u.id')
            . ' AND ' . $db->quoteName('m.' . $trash) . ' = ' . $value . ' THEN 1 ELSE 0 END)';

        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('u.id'),
                $db->quoteName('u.username'),
                $sum('toid', 'totrash', 0) . ' AS ' . $db->quoteName('inbox'),
                $sum('toid', 'totrash', 1) . ' AS ' . $db->quoteName('inboxTrashed'),
                $sum('fromid', 'totrashoutbox', 0) . ' AS ' . $db->quoteName('outbox'),
                $sum('fromid', 'totrashoutbox', 1) . ' AS ' . $db->quoteName('outboxTrashed'),
            ])
            ->from($db->quoteName('#__users', 'u'))
            ->join('LEFT', $db->quoteName('#__uddeim', 'm'),
                $db->quoteName('m.toid') . ' = ' . $db->quoteName('u.id') . ' OR ' . $db->quoteName('m.fromid') . ' = ' . $db->quoteName('u.id'))
            ->group([$db->quoteName('u.id'), $db->quoteName('u.username')])
            ->order($db->quoteName('u.id'));

        return $db->setQuery($query)->loadObjectList();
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

    /** Temporary attachment markers (uploads never sent). */
    public function getTemporaryFiles(): int
    {
        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__uddeim_attachments'))
            ->where($db->quoteName('mid') . ' = -1');

        return (int) $db->setQuery($query)->loadResult();
    }

    /**
     * What a clean-up would do now, without changing anything. A message that
     * is deleted is not counted as moved to the trash as well.
     *
     * @return int[] read, unread, sent (moved to the trash), trash, expired (deleted), files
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
            'files'   => \count(uddeIMgetUnusedFiles($config)),
        ];
    }

    /** Everything the check report shows. */
    public function getReport(): array
    {
        $orphans = $this->getOrphans();
        [$datesIn, $datesOut] = $this->getWrongTrashDates();
        $files = $this->getTemporaryFiles();

        return [
            'users'    => $this->getUserCounts(),
            'orphans'  => $orphans,
            'datesIn'  => $datesIn,
            'datesOut' => $datesOut,
            'files'    => $files,
            'todo'     => $orphans || $datesIn || $datesOut || $files,
        ];
    }

    /**
     * Repair: for users that no longer exist, remove their settings and
     * blocks and move their messages to both trash cans so pruning deletes
     * them; clear wrong trash dates; remove temporary attachments; then prune
     * expired messages and attachments.
     *
     * @return int[] [users cleaned up, trash dates corrected, temporary files removed]
     */
    public function repair(object $config): array
    {
        $db = $this->getDatabase();
        $ids = array_map(static fn ($o) => $o->id, $this->getOrphans());

        if ($ids) {
            $in = implode(',', array_map('intval', $ids));
            $db->setQuery($db->getQuery(true)->delete($db->quoteName('#__uddeim_emn'))->whereIn($db->quoteName('userid'), $ids))->execute();
            $db->setQuery($db->getQuery(true)->delete($db->quoteName('#__uddeim_blocks'))
                ->where('(' . $db->quoteName('blocker') . ' IN (' . $in . ') OR ' . $db->quoteName('blocked') . ' IN (' . $in . '))'))->execute();

            // "-1" so that the next prune deletes the messages.
            $deleteTime = uddetime((int) $config->timezone) - (int) round((float) $config->TrashLifespan * 86400) - 1;
            $query = $db->getQuery(true)
                ->update($db->quoteName('#__uddeim'))
                ->set([
                    $db->quoteName('totrashoutbox') . ' = 1',
                    $db->quoteName('totrashdateoutbox') . ' = :time1',
                    $db->quoteName('totrash') . ' = 1',
                    $db->quoteName('totrashdate') . ' = :time2',
                ])
                ->where('(' . $db->quoteName('toid') . ' IN (' . $in . ') OR ' . $db->quoteName('fromid') . ' IN (' . $in . '))')
                ->bind(':time1', $deleteTime, ParameterType::INTEGER)
                ->bind(':time2', $deleteTime, ParameterType::INTEGER);
            $db->setQuery($query)->execute();
        }

        [$datesIn, $datesOut] = $this->getWrongTrashDates();
        foreach ([['totrash', 'totrashdate'], ['totrashoutbox', 'totrashdateoutbox']] as [$flag, $date]) {
            $db->setQuery($db->getQuery(true)
                ->update($db->quoteName('#__uddeim'))
                ->set($db->quoteName($date) . ' = NULL')
                ->where([$db->quoteName($flag) . ' = 0', $db->quoteName($date) . ' IS NOT NULL']))->execute();
        }

        $files = $this->getTemporaryFiles();
        if ($files) {
            uddeIMpreSaveAttachmentsRemove($config);
        }

        uddeIMdoPrune($config);
        uddeIMdoFilePrune($config);

        return [\count($ids), $datesIn + $datesOut, $files];
    }
}
