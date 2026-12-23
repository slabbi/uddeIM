<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;

/**
 * Message and reminder statistics for the Maintenance page.
 * Read-only; the figures are the same as the former task=showstatistics page.
 */
class StatisticsModel extends BaseDatabaseModel
{
    /**
     * Message counts.
     *
     * "Messages" and "Messages in N days" count message ids, so deleted
     * messages are included, as before: the highest id minus the first id
     * written in the period.
     *
     * @return array<string, int> keyed by legacy language constant
     */
    public function getCounts(object $config): array
    {
        $db = $this->getDatabase();
        $count = function (?string $where = null) use ($db): int {
            $query = $db->getQuery(true)->select('COUNT(' . $db->quoteName('id') . ')')->from($db->quoteName('#__uddeim'));
            if ($where !== null) {
                $query->where($where);
            }

            return (int) $db->setQuery($query)->loadResult();
        };

        $counts = [
            '_UDDEADM_MAINTENANCE_COUNT'           => $count(),
            '_UDDEADM_MAINTENANCE_COUNT_RECIPIENT' => $count($db->quoteName('totrash') . ' = 1'),
            '_UDDEADM_MAINTENANCE_COUNT_SENDER'    => $count($db->quoteName('totrashoutbox') . ' = 1'),
            '_UDDEADM_MAINTENANCE_COUNT_TRASH'     => $count($db->quoteName('totrash') . ' = 1 AND ' . $db->quoteName('totrashoutbox') . ' = 1'),
        ];

        $max = (int) $db->setQuery(
            $db->getQuery(true)->select('MAX(' . $db->quoteName('id') . ')')->from($db->quoteName('#__uddeim'))
        )->loadResult();
        $counts['_UDDEADM_MAINTENANCE_ALLDAYS'] = $max;

        $now = uddetime((int) $config->timezone);
        foreach (['_UDDEADM_MAINTENANCE_7DAYS' => 7, '_UDDEADM_MAINTENANCE_30DAYS' => 30, '_UDDEADM_MAINTENANCE_365DAYS' => 365] as $key => $days) {
            $since = $now - 86400 * $days;
            $query = $db->getQuery(true)
                ->select('MIN(' . $db->quoteName('id') . ')')
                ->from($db->quoteName('#__uddeim'))
                ->where($db->quoteName('datum') . ' = (SELECT MIN(' . $db->quoteName('datum') . ') FROM ' . $db->quoteName('#__uddeim')
                    . ' WHERE ' . $db->quoteName('datum') . ' >= :since)')
                ->bind(':since', $since, ParameterType::INTEGER);
            $first = (int) $db->setQuery($query)->loadResult();
            $counts[$key] = $first ? $max - $first + 1 : 0;
        }

        if ($config->enableattachment) {
            $counts['_UDDEADM_MAINTENANCE_COUNTFILES'] = (int) $db->setQuery(
                $db->getQuery(true)->select('COUNT(' . $db->quoteName('id') . ')')->from($db->quoteName('#__uddeim_attachments'))
            )->loadResult();
            $counts['_UDDEADM_MAINTENANCE_COUNTFILESDISTINCT'] = (int) $db->setQuery(
                $db->getQuery(true)->select('COUNT(DISTINCT ' . $db->quoteName('fileid') . ')')->from($db->quoteName('#__uddeim_attachments'))
            )->loadResult();
        }

        return $counts;
    }

    /**
     * Users who get a "forget me not" reminder now ($inDays = 0) or within
     * $inDays days: one row per recipient with an old unread message.
     *
     * @return object[] mid, toid, name, datum, remindersent
     */
    public function getReminders(object $config, int $inDays = 0): array
    {
        $db = $this->getDatabase();
        $now = uddetime((int) $config->timezone) + $inDays * 86400;
        $period = (int) $config->longwaitingdays * 86400;
        $since = $now - $period;
        $start = (int) $config->forgetmenotstart;
        $due = $now - $period;

        $query = $db->getQuery(true)
            ->select([
                'MIN(' . $db->quoteName('a.id') . ') AS ' . $db->quoteName('mid'),
                $db->quoteName('a.toid'),
                'MIN(' . $db->quoteName('b.name') . ') AS ' . $db->quoteName('name'),
                'MIN(' . $db->quoteName('a.datum') . ') AS ' . $db->quoteName('datum'),
                'COALESCE(MIN(' . $db->quoteName('c.remindersent') . '), 0) AS ' . $db->quoteName('remindersent'),
            ])
            ->from($db->quoteName('#__uddeim', 'a'))
            ->join('INNER', $db->quoteName('#__users', 'b'), $db->quoteName('b.id') . ' = ' . $db->quoteName('a.toid'))
            ->join('LEFT', $db->quoteName('#__uddeim_emn', 'c'), $db->quoteName('c.userid') . ' = ' . $db->quoteName('a.toid'))
            ->where([
                $db->quoteName('a.toread') . ' = 0',
                $db->quoteName('a.totrash') . ' = 0',
                $db->quoteName('a.delayed') . ' = 0',
                $db->quoteName('b.block') . ' = 0',
                $db->quoteName('a.datum') . ' < :since',
                $db->quoteName('a.datum') . ' > :start',
                'COALESCE(' . $db->quoteName('c.remindersent') . ', 0) < :due',
            ])
            ->bind(':since', $since, ParameterType::INTEGER)
            ->bind(':start', $start, ParameterType::INTEGER)
            ->bind(':due', $due, ParameterType::INTEGER)
            ->group($db->quoteName('a.toid'))
            ->order($db->quoteName('a.toid'));

        return $db->setQuery($query)->loadObjectList();
    }
}
