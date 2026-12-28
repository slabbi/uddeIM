<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Uddeim\Component\Uddeim\Administrator\Helper\LegacyBootstrap;

/**
 * Message and reminder statistics for the Maintenance page.
 * Read-only; the figures are the same as the former task=showstatistics page.
 * The list of this model is the number of messages per user.
 */
class StatisticsModel extends ListModel
{
    /** Mailboxes in the list, in this order; see UsercheckModel::mailboxConditions(). */
    public const MAILBOXES = ['inbox', 'archive', 'receivedHeld', 'receivedTrash', 'outbox', 'sentTrash'];

    /** Columns to sort on. */
    private const SORT_FIELDS = ['u.id', 'u.name', 'u.username', ...self::MAILBOXES];

    public function __construct($config = [], $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = ['search', ...self::SORT_FIELDS];
        }

        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'u.name', $direction = 'ASC')
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = '')
    {
        return parent::getStoreId($id . ':' . $this->getState('filter.search'));
    }

    /** Per existing user the number of messages in each mailbox, the same as on the page "Check one user". */
    protected function getListQuery(): QueryInterface
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['u.id', 'u.name', 'u.username']))
            ->from($db->quoteName('#__users', 'u'));
        $where = UsercheckModel::mailboxConditions(LegacyBootstrap::load()['config']);

        // Count per side first: one join on "recipient or sender" is far too slow with many users.
        foreach (['received' => 'toid', 'sent' => 'fromid'] as $side => $column) {
            $counts = $db->getQuery(true)
                ->select($db->quoteName($column, 'userid'))
                ->from($db->quoteName('#__uddeim'))
                ->group($db->quoteName($column));

            foreach ($where[$side] as $name => $condition) {
                $counts->select('SUM(CASE WHEN ' . $condition . ' THEN 1 ELSE 0 END) AS ' . $db->quoteName($name));
                $query->select('COALESCE(' . $db->quoteName($side . '.' . $name) . ', 0) AS ' . $db->quoteName($name));
            }

            $query->join('LEFT', '(' . $counts . ') AS ' . $db->quoteName($side), $db->quoteName($side . '.userid') . ' = ' . $db->quoteName('u.id'));
        }

        $search = trim((string) $this->getState('filter.search'));

        if (stripos($search, 'id:') === 0) {
            $userId = (int) substr($search, 3);
            $query->where($db->quoteName('u.id') . ' = :userid')->bind(':userid', $userId, ParameterType::INTEGER);
        } elseif ($search !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $query->where('(' . $db->quoteName('u.username') . ' LIKE :search1 OR ' . $db->quoteName('u.name') . ' LIKE :search2)')
                ->bind(':search1', $like)
                ->bind(':search2', $like);
        }

        $ordering  = $this->getState('list.ordering', 'u.name');
        $direction = strtoupper((string) $this->getState('list.direction', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        if (!\in_array($ordering, self::SORT_FIELDS, true)) {
            $ordering = 'u.name';
        }

        $query->order($db->quoteName($ordering) . ' ' . $direction);

        // Many users have the same number: keep the pages apart.
        if ($ordering !== 'u.id') {
            $query->order($db->quoteName('u.id') . ' ASC');
        }

        return $query;
    }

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
            'COM_UDDEIM_ADM_MAINTENANCE_COUNT'           => $count(),
            'COM_UDDEIM_ADM_MAINTENANCE_COUNT_RECIPIENT' => $count($db->quoteName('totrash') . ' = 1'),
            'COM_UDDEIM_ADM_MAINTENANCE_COUNT_SENDER'    => $count($db->quoteName('totrashoutbox') . ' = 1'),
            'COM_UDDEIM_ADM_MAINTENANCE_COUNT_TRASH'     => $count($db->quoteName('totrash') . ' = 1 AND ' . $db->quoteName('totrashoutbox') . ' = 1'),
        ];

        $max = (int) $db->setQuery(
            $db->getQuery(true)->select('MAX(' . $db->quoteName('id') . ')')->from($db->quoteName('#__uddeim'))
        )->loadResult();
        $counts['COM_UDDEIM_ADM_MAINTENANCE_ALLDAYS'] = $max;

        $now = uddetime((int) $config->timezone);
        foreach (['COM_UDDEIM_ADM_MAINTENANCE_7DAYS' => 7, 'COM_UDDEIM_ADM_MAINTENANCE_30DAYS' => 30, 'COM_UDDEIM_ADM_MAINTENANCE_365DAYS' => 365] as $key => $days) {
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
            $counts['COM_UDDEIM_ADM_MAINTENANCE_COUNTFILES'] = (int) $db->setQuery(
                $db->getQuery(true)->select('COUNT(' . $db->quoteName('id') . ')')->from($db->quoteName('#__uddeim_attachments'))
            )->loadResult();
            $counts['COM_UDDEIM_ADM_MAINTENANCE_COUNTFILESDISTINCT'] = (int) $db->setQuery(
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
                'NOT (' . $db->quoteName('a.fromid') . ' = 0 AND ' . $db->quoteName('a.systemflag') . ' = 1)',
                // no reminder for a system message that has expired by then
                'NOT (' . $db->quoteName('a.expires') . ' > 0 AND ' . $db->quoteName('a.expires') . ' < ' . (int) $now . ')',
                $db->quoteName('a.datum') . ' < :since',
                $db->quoteName('a.datum') . ' > :start',
                'COALESCE(' . $db->quoteName('c.remindersent') . ', 0) < :due',
            ])
            ->bind(':since', $since, ParameterType::INTEGER)
            ->bind(':start', $start, ParameterType::INTEGER)
            ->bind(':due', $due, ParameterType::INTEGER)
            ->group($db->quoteName('a.toid'))
            // the same order as the e-mails
            ->order($db->quoteName(['remindersent', 'mid']));

        return $db->setQuery($query)->loadObjectList();
    }
}
