<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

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
}
