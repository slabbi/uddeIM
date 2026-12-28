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
    private const YES_NO_FILTERS = [
        'popup'         => 'popup',
        'public'        => 'public',
        'autoresponder' => 'autoresponder',
        'autoforward'   => 'autoforward',
        'locked'        => 'locked',
        'moderated'     => 'moderated',
    ];

    /** Notification values offered by the filter. */
    public const STATUS_VALUES = ['0', '1', '2', '10', '20'];

    public function __construct($config = [], $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = array_merge(
                ['search', 'username', 'name', 'status', 'entry', 'u.name', 'u.username', 'u.id'],
                array_keys(self::YES_NO_FILTERS)
            );
        }

        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'u.name', $direction = 'ASC')
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = '')
    {
        $id .= ':' . $this->getState('filter.search');

        foreach (array_merge(['username', 'name', 'status', 'entry'], array_keys(self::YES_NO_FILTERS)) as $filter) {
            $id .= ':' . $this->getState('filter.' . $filter);
        }

        return parent::getStoreId($id);
    }

    /**
     * Change one setting of one user. Only users that already have a settings row can be changed.
     *
     * @param   integer       $userId  User
     * @param   string        $column  status, popup, public, moderated or locked
     * @param   integer|null  $value   New value, null switches a yes/no setting to the other value
     *
     * @return  boolean  False when the user or the settings row does not exist
     */
    public function changeSetting(int $userId, string $column, ?int $value): bool
    {
        if (!\in_array($column, ['status', 'popup', 'public', 'moderated', 'locked'], true)) {
            return false;
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['e.id', 'e.' . $column], ['id', 'value']))
            ->from($db->quoteName('#__uddeim_emn', 'e'))
            ->join('INNER', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('e.userid'))
            ->where($db->quoteName('e.userid') . ' = :userid')
            ->bind(':userid', $userId, ParameterType::INTEGER);
        $row = $db->setQuery($query, 0, 1)->loadObject();

        if ($row === null) {
            return false;
        }

        $value ??= (int) $row->value ? 0 : 1;
        $id      = (int) $row->id;

        $query = $db->getQuery(true)
            ->update($db->quoteName('#__uddeim_emn'))
            ->set($db->quoteName($column) . ' = :value')
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':value', $value, ParameterType::INTEGER)
            ->bind(':id', $id, ParameterType::INTEGER);
        $db->setQuery($query)->execute();

        return true;
    }

    protected function getListQuery(): QueryInterface
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true);

        // Same rows as the original RIGHT JOIN: every user, with or without settings.
        $query->select('e.*')
            ->select($db->quoteName(['u.id', 'u.name', 'u.username', 'u.block'], ['uid', 'name', 'username', 'block']))
            ->from($db->quoteName('#__users', 'u'))
            ->join('LEFT', $db->quoteName('#__uddeim_emn', 'e'), $db->quoteName('e.userid') . ' = ' . $db->quoteName('u.id'));

        $search = trim((string) $this->getState('filter.search'));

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

        // First letter of username or name, as in the original filters.
        foreach (['username', 'name'] as $column) {
            $letter = (string) $this->getState('filter.' . $column);

            if (preg_match('/^[a-z]$/D', $letter)) {
                $prefix = $letter . '%';
                $query->where($db->quoteName('u.' . $column) . ' LIKE :' . $column . 'letter')
                    ->bind(':' . $column . 'letter', $prefix);
            }
        }

        $status = (string) $this->getState('filter.status');

        if (\in_array($status, self::STATUS_VALUES, true)) {
            $value = (int) $status;
            $query->where($db->quoteName('e.status') . ' = :status')->bind(':status', $value, ParameterType::INTEGER);
        }

        foreach (self::YES_NO_FILTERS as $filter => $column) {
            $choice = (string) $this->getState('filter.' . $filter);

            if ($choice === '0' || $choice === '1') {
                $query->where($db->quoteName('e.' . $column) . ' = ' . (int) $choice);
            }
        }

        // Settings present or not.
        $entry = (string) $this->getState('filter.entry');

        if ($entry === '1') {
            $query->where($db->quoteName('e.id') . ' IS NOT NULL');
        } elseif ($entry === '0') {
            $query->where($db->quoteName('e.id') . ' IS NULL');
        }

        $ordering  = $this->getState('list.ordering', 'u.name');
        $direction = strtoupper((string) $this->getState('list.direction', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        if (!\in_array($ordering, ['u.name', 'u.username', 'u.id'], true)) {
            $ordering = 'u.name';
        }

        $query->order($db->quoteName($ordering) . ' ' . $direction);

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
        $query = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__users'))
            ->whereIn($db->quoteName('id'), $ids);

        return array_map('intval', $db->setQuery($query)->loadColumn());
    }

    /**
     * Create a settings row with the site defaults for users that have none.
     *
     * @return int Number of rows created
     */
    public function createSettings(array $userIds): int
    {
        $config  = LegacyBootstrap::load()['config'];
        $db      = $this->getDatabase();
        $created = 0;

        foreach ($userIds as $userId) {
            if ($this->hasSettings($userId)) {
                continue;
            }

            $row = (object) [
                'userid'            => (int) $userId,
                'status'            => (int) $config->notifydefault,
                'popup'             => (int) $config->popupdefault,
                'public'            => (int) $config->pubfrontenddefault,
                'moderated'         => uddeIMisReggedOnly(uddeIMgetGID((int) $userId), $config) ? (int) $config->modnewusers : 0,
                'autorespondertext' => '',
            ];
            $db->insertObject('#__uddeim_emn', $row);
            $created++;
        }

        return $created;
    }

    /**
     * Delete the settings rows of these users; they fall back to the site defaults.
     *
     * @return int Number of rows removed
     */
    public function removeSettings(array $userIds): int
    {
        if (!$userIds) {
            return 0;
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__uddeim_emn'))
            ->whereIn($db->quoteName('userid'), $userIds);
        $db->setQuery($query)->execute();

        return (int) $db->getAffectedRows();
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
        if (!$userIds) {
            return [0, 0];
        }

        $config = LegacyBootstrap::load()['config'];
        $now    = (int) uddetime($config->timezone);
        $db     = $this->getDatabase();

        $query = $db->getQuery(true)
            ->update($db->quoteName('#__uddeim'))
            ->set($db->quoteName('totrashoutbox') . ' = 1')
            ->set($db->quoteName('totrashdateoutbox') . ' = :now')
            ->where($db->quoteName('totrashoutbox') . ' = 0')
            ->whereIn($db->quoteName('fromid'), $userIds)
            ->bind(':now', $now, ParameterType::INTEGER);
        $db->setQuery($query)->execute();
        $sent = (int) $db->getAffectedRows();

        $query = $db->getQuery(true)
            ->update($db->quoteName('#__uddeim'))
            ->set($db->quoteName('totrash') . ' = 1')
            ->set($db->quoteName('totrashdate') . ' = :now')
            ->where($db->quoteName('totrash') . ' = 0')
            ->where($db->quoteName('delayed') . ' = 0')
            ->whereIn($db->quoteName('toid'), $userIds)
            ->bind(':now', $now, ParameterType::INTEGER);
        $db->setQuery($query)->execute();
        $received = (int) $db->getAffectedRows();

        return [$sent, $received];
    }

    private function hasSettings(int $userId): bool
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__uddeim_emn'))
            ->where($db->quoteName('userid') . ' = :userid')
            ->bind(':userid', $userId, ParameterType::INTEGER);

        return (int) $db->setQuery($query)->loadResult() > 0;
    }
}
