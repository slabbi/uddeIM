<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Uddeim\Component\Uddeim\Administrator\Helper\LegacyBootstrap;

/**
 * All Joomla users with their uddeIM settings (#__uddeim_emn).
 * Users without a settings row are listed too; their columns are NULL.
 */
class UsersettingsModel extends ListModel
{
    /** Filters with a yes/no choice and the settings column they check. */
    private const YES_NO_FILTERS = ['popup' => 'popup', 'public' => 'public'];

    /** The tabs above the list, with the condition for the users in it. */
    public const GROUPS = [
        'special'       => '(e.locked <> 0 OR e.moderated <> 0 OR e.autoresponder <> 0 OR e.autoforward <> 0)',
        'locked'        => 'e.locked <> 0',
        'moderated'     => 'e.moderated <> 0',
        'autoresponder' => 'e.autoresponder <> 0',
        'autoforward'   => 'e.autoforward <> 0',
        'all'           => '1 = 1',
    ];

    /** What the list shows: the tab, the search and the filters of the tab "all". */
    private const SELECTION = ['group', 'search', 'username', 'name', 'status', 'popup', 'public', 'entry'];

    /** Columns to sort on. */
    private const SORT_FIELDS = ['u.name', 'u.username', 'u.id', 'inbox', 'e.remindersent'];

    /** Rows per statement, so that a selection of all users stays within the limits of the database. */
    private const CHUNK = 1000;

    /** @var int[]|null Tab => number of users */
    private ?array $groupCounts = null;

    /** Notification values offered by the filter. */
    public const STATUS_VALUES = ['0', '1', '2', '10', '20'];

    public function __construct($config = [], $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [...self::SELECTION, ...self::SORT_FIELDS];
        }

        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'u.name', $direction = 'ASC')
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = '')
    {
        foreach ($this->getSelection() as $value) {
            $id .= ':' . $value;
        }

        return parent::getStoreId($id);
    }

    /** @return int[] Tab => number of users */
    public function getGroupCounts(): array
    {
        if ($this->groupCounts !== null) {
            return $this->groupCounts;
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->from($db->quoteName('#__uddeim_emn', 'e'))
            ->join('INNER', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('e.userid'));

        foreach (self::GROUPS as $group => $condition) {
            $query->select('COALESCE(SUM(CASE WHEN ' . $condition . ' THEN 1 ELSE 0 END), 0) AS ' . $db->quoteName('n_' . $group));
        }

        $counts = $db->setQuery($query)->loadAssoc();
        $total  = (int) $db->setQuery($db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__users')))->loadResult();

        foreach (array_keys(self::GROUPS) as $group) {
            $this->groupCounts[$group] = $group === 'all' ? $total : (int) $counts['n_' . $group];
        }

        return $this->groupCounts;
    }

    /** The open tab. Without a choice: the users with something special, or all users when there are none. */
    public function getGroup(): string
    {
        $group = (string) $this->getState('filter.group');

        return isset(self::GROUPS[$group]) ? $group : ($this->getGroupCounts()['special'] ? 'special' : 'all');
    }

    /**
     * What the list shows now. A search looks at all users, so then the tab and
     * the filters do not count; the filters belong to the tab "all".
     *
     * @return string[] Name of the filter => value
     */
    public function getSelection(): array
    {
        $search = trim((string) $this->getState('filter.search'));

        if ($search !== '') {
            return ['search' => $search];
        }

        $selection = ['group' => $this->getGroup()];

        foreach ($selection['group'] === 'all' ? ['username', 'name', 'status', 'popup', 'public', 'entry'] : [] as $filter) {
            if ((string) $this->getState('filter.' . $filter) !== '') {
                $selection[$filter] = (string) $this->getState('filter.' . $filter);
            }
        }

        return $selection;
    }

    /**
     * All users in a list, also those on the other pages.
     *
     * @param string[] $selection See getSelection()
     *
     * @return int[]
     */
    public function getSelectedIds(array $selection): array
    {
        foreach (self::SELECTION as $filter) {
            $value = $selection[$filter] ?? '';
            $this->setState('filter.' . $filter, \is_string($value) ? $value : '');
        }

        $db    = $this->getDatabase();
        $query = $this->getListQuery()->clear('select')->select($db->quoteName('u.id'));

        return array_map('intval', $db->setQuery($query)->loadColumn());
    }

    /** The users on this page, with the number of messages in their inbox. */
    public function getItems()
    {
        $items = parent::getItems();

        if (!$items) {
            return $items;
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select([$db->quoteName('toid'), 'COUNT(*) AS ' . $db->quoteName('number')])
            ->from($db->quoteName('#__uddeim'))
            ->whereIn($db->quoteName('toid'), array_map('intval', array_column($items, 'uid')))
            ->where($this->inboxCondition())
            ->group($db->quoteName('toid'));
        $counts = $db->setQuery($query)->loadAssocList('toid', 'number');

        foreach ($items as $item) {
            $item->inbox = (int) ($counts[$item->uid] ?? 0);
        }

        return $items;
    }

    private function inboxCondition(): string
    {
        return UsercheckModel::mailboxConditions(LegacyBootstrap::load()['config'])['received']['inbox'];
    }

    protected function getListQuery(): QueryInterface
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true);

        // Every user, with or without settings.
        $query->select($db->quoteName(['e.id', 'e.status', 'e.autoresponder', 'e.autoforward', 'e.moderated', 'e.locked', 'e.remindersent']))
            ->select($db->quoteName(['u.id', 'u.name', 'u.username', 'f.name'], ['uid', 'name', 'username', 'forwardname']))
            ->from($db->quoteName('#__users', 'u'))
            ->join('LEFT', $db->quoteName('#__uddeim_emn', 'e'), $db->quoteName('e.userid') . ' = ' . $db->quoteName('u.id'))
            ->join('LEFT', $db->quoteName('#__users', 'f'), $db->quoteName('f.id') . ' = ' . $db->quoteName('e.autoforwardid'));

        $selection = $this->getSelection();
        $search    = $selection['search'] ?? '';

        if ($search !== '') {
            if (stripos($search, 'id:') === 0) {
                $uid = (int) substr($search, 3);
                $query->where($db->quoteName('u.id') . ' = :uid')->bind(':uid', $uid, ParameterType::INTEGER);
            } else {
                $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
                $query->where('(' . $db->quoteName('u.username') . ' LIKE :search1 OR ' . $db->quoteName('u.name') . ' LIKE :search2)')
                    ->bind(':search1', $like)
                    ->bind(':search2', $like);
            }
        }

        if (isset($selection['group'])) {
            $query->where(self::GROUPS[$selection['group']]);
        }

        // First letter of username or name, as in the original filters.
        foreach (['username', 'name'] as $column) {
            $letter = $selection[$column] ?? '';

            if (preg_match('/^[a-z]$/D', $letter)) {
                $prefix = $letter . '%';
                $query->where($db->quoteName('u.' . $column) . ' LIKE :' . $column . 'letter')
                    ->bind(':' . $column . 'letter', $prefix);
            }
        }

        $status = $selection['status'] ?? '';

        if (\in_array($status, self::STATUS_VALUES, true)) {
            $value = (int) $status;
            $query->where($db->quoteName('e.status') . ' = :status')->bind(':status', $value, ParameterType::INTEGER);
        }

        foreach (self::YES_NO_FILTERS as $filter => $column) {
            $choice = $selection[$filter] ?? '';

            if ($choice === '0' || $choice === '1') {
                $query->where($db->quoteName('e.' . $column) . ' = ' . (int) $choice);
            }
        }

        // Settings present or not.
        $entry = $selection['entry'] ?? '';

        if ($entry === '1') {
            $query->where($db->quoteName('e.id') . ' IS NOT NULL');
        } elseif ($entry === '0') {
            $query->where($db->quoteName('e.id') . ' IS NULL');
        }

        $ordering  = $this->getState('list.ordering', 'u.name');
        $direction = strtoupper((string) $this->getState('list.direction', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        if (!\in_array($ordering, self::SORT_FIELDS, true)) {
            $ordering = 'u.name';
        }

        if ($ordering === 'inbox') {
            // Count first: one join on the messages is far too slow with many users.
            $counts = $db->getQuery(true)
                ->select([$db->quoteName('toid'), 'COUNT(*) AS ' . $db->quoteName('number')])
                ->from($db->quoteName('#__uddeim'))
                ->where($this->inboxCondition())
                ->group($db->quoteName('toid'));
            $query->join('LEFT', '(' . $counts . ') AS ' . $db->quoteName('i'), $db->quoteName('i.toid') . ' = ' . $db->quoteName('u.id'));
            $ordering = 'i.number';
        }

        $query->order($db->quoteName($ordering) . ' ' . $direction);

        // Many users have the same name or number: keep the pages apart.
        if ($ordering !== 'u.id') {
            $query->order($db->quoteName('u.id') . ' ASC');
        }

        return $query;
    }

    /**
     * Only ids of existing Joomla users, each once.
     *
     * @param  array  $ids  Posted user ids
     *
     * @return int[]
     */
    public function existingUserIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn ($id) => $id > 0)));

        if (!$ids) {
            return [];
        }

        $db    = $this->getDatabase();
        $known = [];

        foreach (array_chunk($ids, self::CHUNK) as $some) {
            $query = $db->getQuery(true)
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__users'))
                ->whereIn($db->quoteName('id'), $some);
            $known = [...$known, ...array_map('intval', $db->setQuery($query)->loadColumn())];
        }

        return $known;
    }

    /**
     * Delete the settings rows of these users; they fall back to the site defaults.
     *
     * @return int Number of rows removed
     */
    public function removeSettings(array $userIds): int
    {
        $db      = $this->getDatabase();
        $removed = 0;

        foreach (array_chunk($userIds, self::CHUNK) as $some) {
            $query = $db->getQuery(true)
                ->delete($db->quoteName('#__uddeim_emn'))
                ->whereIn($db->quoteName('userid'), $some);
            $db->setQuery($query)->execute();
            $removed += (int) $db->getAffectedRows();
        }

        return $removed;
    }

    /**
     * Move all sent and received messages of these users to the trash. Unread
     * messages stay unread, so the sender does not see them as read. Messages to
     * these users that wait for approval stay, the recipient has not seen them yet.
     *
     * @return int[] [sent, received] messages moved
     */
    public function trashMessages(array $userIds): array
    {
        $config = LegacyBootstrap::load()['config'];
        $now    = (int) uddetime($config->timezone);
        $db     = $this->getDatabase();
        $moved  = [0, 0];

        foreach (array_chunk($userIds, self::CHUNK) as $some) {
            foreach ([['fromid', 'totrashoutbox', 'totrashdateoutbox'], ['toid', 'totrash', 'totrashdate']] as $side => [$user, $flag, $date]) {
                $query = $db->getQuery(true)
                    ->update($db->quoteName('#__uddeim'))
                    ->set($db->quoteName($flag) . ' = 1')
                    ->set($db->quoteName($date) . ' = :now')
                    ->where($db->quoteName($flag) . ' = 0')
                    ->whereIn($db->quoteName($user), $some)
                    ->bind(':now', $now, ParameterType::INTEGER);

                if ($user === 'toid') {
                    $query->where($db->quoteName('delayed') . ' = 0');
                }

                $db->setQuery($query)->execute();
                $moved[$side] += (int) $db->getAffectedRows();
            }
        }

        return $moved;
    }
}
