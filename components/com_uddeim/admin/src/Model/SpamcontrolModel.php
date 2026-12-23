<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

/**
 * Spam control: messages reported by users (#__uddeim_spam), and the two
 * actions on a report, remove the report or delete the reported message.
 */
class SpamcontrolModel extends ListModel
{
    public function __construct($config = [], $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = ['search', 'username', 'name', 'a.id', 'a.datum', 'a.reported'];
        }

        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'a.id', $direction = 'DESC')
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = '')
    {
        $id .= ':' . $this->getState('filter.search');
        $id .= ':' . $this->getState('filter.username');
        $id .= ':' . $this->getState('filter.name');

        return parent::getStoreId($id);
    }

    protected function getListQuery(): QueryInterface
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true);

        $query->select($db->quoteName(['a.id', 'a.mid', 'a.datum', 'a.reported', 'a.fromid', 'a.toid', 'a.message']))
            ->select($db->quoteName(['b.totrashoutbox', 'b.totrash', 'b.publicname', 'b.publicemail'],
                ['trashoutbox', 'trashinbox', 'publicname', 'publicemail']))
            ->select($db->quoteName(['ufrom.name', 'ufrom.username', 'uto.name', 'uto.username'],
                ['fromname', 'fromusername', 'toname', 'tousername']))
            ->from($db->quoteName('#__uddeim_spam', 'a'))
            ->join('LEFT', $db->quoteName('#__users', 'ufrom'), $db->quoteName('a.fromid') . ' = ' . $db->quoteName('ufrom.id'))
            ->join('LEFT', $db->quoteName('#__users', 'uto'), $db->quoteName('a.toid') . ' = ' . $db->quoteName('uto.id'))
            ->join('LEFT', $db->quoteName('#__uddeim', 'b'), $db->quoteName('a.mid') . ' = ' . $db->quoteName('b.id'));

        $search = trim((string) $this->getState('filter.search'));

        if ($search !== '') {
            if (stripos($search, 'id:') === 0) {
                $rid = (int) substr($search, 3);
                $query->where($db->quoteName('a.id') . ' = :rid')->bind(':rid', $rid, ParameterType::INTEGER);
            } else {
                $like  = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
                $parts = [];

                foreach (['ufrom.name', 'ufrom.username', 'uto.name', 'uto.username', 'b.publicname', 'b.publicemail'] as $n => $column) {
                    $parts[] = $db->quoteName($column) . ' LIKE :search' . $n;
                    $query->bind(':search' . $n, $like);
                }

                $query->where('(' . implode(' OR ', $parts) . ')');
            }
        }

        // First letter of the sender's username or name, as in the original filters.
        foreach (['username', 'name'] as $column) {
            $letter = (string) $this->getState('filter.' . $column);

            if (preg_match('/^[a-z]$/D', $letter)) {
                $prefix = $letter . '%';
                $query->where($db->quoteName('ufrom.' . $column) . ' LIKE :' . $column . 'letter')
                    ->bind(':' . $column . 'letter', $prefix);
            }
        }

        $ordering  = $this->getState('list.ordering', 'a.id');
        $direction = strtoupper((string) $this->getState('list.direction', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

        if (!\in_array($ordering, ['a.id', 'a.datum', 'a.reported'], true)) {
            $ordering = 'a.id';
        }

        $query->order($db->quoteName($ordering) . ' ' . $direction);

        return $query;
    }

    /**
     * Only ids of existing reports, each once.
     *
     * @param  array  $ids  Posted report ids
     *
     * @return int[]
     */
    public function reportIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn ($id) => $id > 0)));

        if (!$ids) {
            return [];
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__uddeim_spam'))
            ->whereIn($db->quoteName('id'), $ids);

        return array_map('intval', $db->setQuery($query)->loadColumn());
    }

    /**
     * Remove reports; the reported messages stay.
     *
     * @param  int[]  $ids  Report ids
     *
     * @return int  Number of removed reports
     */
    public function removeReports(array $ids): int
    {
        if (!$ids) {
            return 0;
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__uddeim_spam'))
            ->whereIn($db->quoteName('id'), array_map('intval', $ids));
        $db->setQuery($query)->execute();

        return (int) $db->getAffectedRows();
    }

    /**
     * Delete the reported messages and their reports, as the original
     * "Delete message" did.
     *
     * @param  int[]  $ids  Report ids
     *
     * @return int  Number of deleted messages
     */
    public function deleteMessages(array $ids): int
    {
        if (!$ids) {
            return 0;
        }

        $db    = $this->getDatabase();
        $ids   = array_map('intval', $ids);
        $query = $db->getQuery(true)
            ->select($db->quoteName('mid'))
            ->from($db->quoteName('#__uddeim_spam'))
            ->whereIn($db->quoteName('id'), $ids);
        $mids = array_values(array_unique(array_filter(array_map('intval', $db->setQuery($query)->loadColumn()))));

        $deleted = 0;

        if ($mids) {
            $query = $db->getQuery(true)
                ->delete($db->quoteName('#__uddeim'))
                ->whereIn($db->quoteName('id'), $mids);
            $db->setQuery($query)->execute();
            $deleted = (int) $db->getAffectedRows();
        }

        $this->removeReports($ids);

        return $deleted;
    }
}
