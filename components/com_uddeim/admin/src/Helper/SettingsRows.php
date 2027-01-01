<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\Exception\ExecutionFailureException;

/**
 * One row of settings per user in #__uddeim_emn. Until 6.0 a user could get a second row with requests at the same moment.
 */
final class SettingsRows
{
    /** Merge double rows and make the index on the user unique. The installer calls this, also for a table that was kept. */
    public static function makeUnique(DatabaseInterface $db): void
    {
        $table   = $db->quoteName('#__uddeim_emn');
        $columns = [];
        $unique  = [];

        foreach ($db->setQuery('SHOW INDEX FROM ' . $table)->loadAssocList() as $row) {
            $columns[$row['Key_name']][] = $row['Column_name'];
            $unique[$row['Key_name']]    = !(int) $row['Non_unique'];
        }

        foreach ($columns as $name => $names) {
            if ($names === ['userid'] && $unique[$name]) {
                return;
            }
        }

        $sql = 'ALTER TABLE ' . $table . (isset($columns['userid']) ? ' DROP INDEX ' . $db->quoteName('userid') . ',' : '')
            . ' ADD UNIQUE INDEX ' . $db->quoteName('userid') . ' (' . $db->quoteName('userid') . ')';

        // A visitor can add another double row between the two steps.
        for ($try = 1; ; $try++) {
            self::merge($db);

            try {
                $db->setQuery($sql)->execute();

                return;
            } catch (ExecutionFailureException $e) {
                if ($try === 3) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Keep the oldest row of each user, the one that uddeIM reads. It gets the latest dates and counter, and a text, a
     * user to forward to or a limit of the mailbox that is only in another row.
     *
     * @param int[]|null $userIds null for all users
     */
    public static function merge(DatabaseInterface $db, ?array $userIds = null): void
    {
        $table = $db->quoteName('#__uddeim_emn');
        $user  = $db->quoteName('userid');

        $userIds ??= $db->setQuery('SELECT ' . $user . ' FROM ' . $table . ' GROUP BY ' . $user . ' HAVING COUNT(*) > 1')->loadColumn();

        foreach ($userIds as $userId) {
            $rows = $db->setQuery('SELECT * FROM ' . $table . ' WHERE ' . $user . ' = ' . (int) $userId . ' ORDER BY ' . $db->quoteName('id'))->loadObjectList();
            $keep = array_shift($rows);

            if (!$rows) {
                continue;
            }

            foreach ($rows as $row) {
                $keep->remindersent = max((int) $keep->remindersent, (int) $row->remindersent);
                $keep->lastsent     = max((int) $keep->lastsent, (int) $row->lastsent);

                // Not in a table of 5.6.3 that was kept after uninstalling.
                if (isset($row->sentday) && [(int) $row->sentday, (int) $row->daycount] > [(int) $keep->sentday, (int) $keep->daycount]) {
                    $keep->sentday  = $row->sentday;
                    $keep->daycount = $row->daycount;
                }

                if ($keep->autorespondertext === '') {
                    $keep->autorespondertext = $row->autorespondertext;
                }

                if (isset($row->mailboxlimit)) {
                    $keep->mailboxlimit ??= $row->mailboxlimit;
                }

                if (isset($row->listview)) {
                    $keep->listview ??= $row->listview;
                }

                if (isset($row->overview)) {
                    $keep->overview ??= $row->overview;
                }

                $keep->autoforwardid = (int) $keep->autoforwardid ?: (int) $row->autoforwardid;
            }

            $db->updateObject('#__uddeim_emn', $keep, 'id');
            $db->setQuery('DELETE FROM ' . $table . ' WHERE ' . $db->quoteName('id') . ' IN (' . implode(',', array_map('intval', array_column($rows, 'id'))) . ')')->execute();
        }
    }
}
