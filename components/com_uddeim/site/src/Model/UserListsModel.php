<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Uddeim\Component\Uddeim\Administrator\Helper\GroupRules;

/**
 * The contact lists of one user. An administrator also gets the lists that other users share.
 *
 * State, set by the controller: user.id, list.id (the list to edit, 0 for a new one), list.start and list.limit.
 */
class UserListsModel extends BaseDatabaseModel
{
    private ?int $total = null;

    public function getTotal($config): int
    {
        return $this->total ??= \uddeIMgetUserlistCount($this->getState('user.id'), $this->withShared($config));
    }

    /** First list of the page. Shows the page before when the last list of a page is gone. */
    public function getStart($config): int
    {
        $start = (int) $this->getState('list.start');

        return $start >= $this->getTotal($config) ? max(0, $start - $this->getLimit($config)) : $start;
    }

    public function getLimit($config): int
    {
        return (int) ($this->getState('list.limit') ?: $config->perpage);
    }

    /** @return object[] rows of #__uddeim_userlists */
    public function getItems($config): array
    {
        return \uddeIMselectUserlists(
            $this->getState('user.id'), $this->getStart($config), $this->getLimit($config), $this->withShared($config)
        );
    }

    /** The list to edit, null for a new list or without access. */
    public function getItem($config): ?object
    {
        $listId = (int) $this->getState('list.id');
        $rows   = $listId
            ? \uddeIMselectUserlistsListFromID($this->getState('user.id'), $listId, $this->withShared($config)) : [];

        return $rows ? reset($rows) : null;
    }

    /**
     * Members of a list.
     *
     * @param int[] $userIds
     *
     * @return object[] id and displayname
     */
    public function getMembers(array $userIds, $config): array
    {
        return $userIds ? $this->selectUsers('id IN (' . implode(',', $userIds) . ')', $config) : [];
    }

    /**
     * Users that can be added to a list: all users, or only the connections of the user (setting restrictcon).
     *
     * @param int[] $userIds members of the list, they are left out
     *
     * @return object[] id and displayname
     */
    public function getCandidates(array $userIds, $config): array
    {
        $ids = implode(',', $userIds);

        if (\uddeIMisListRestricted($config->usergid, $config)) {
            return \uddeIMselectConnections(
                $this->getState('user.id'), $config, $ids ? 'u.id NOT IN (' . $ids . ') AND ' : ''
            );
        }

        $conditions = $ids ? ['id NOT IN (' . $ids . ')'] : [];

        // Leave out the same users as in the form for a new message.
        if ($config->hideusers && !$this->withShared($config)) {
            $conditions[] = 'id NOT IN (' . \uddeIMquoteSmart($config->hideusers) . ')';
        }
        if ($config->blockgroups && \uddeIMisReggedOnly($config->usergid, $config)) {
            $conditions[] = 'id NOT IN (SELECT x.user_id FROM #__user_usergroup_map AS x WHERE x.group_id IN ('
                . \uddeIMquoteSmart($config->blockgroups) . '))';
        }
        if ($rule = (new GroupRules($config, (int) $this->getState('user.id'), $config->usergid))->condition($this->getDatabase()->quoteName('#__users.id'))) {
            $conditions[] = $rule;
        }

        return $this->selectUsers(implode(' AND ', $conditions), $config);
    }

    private function selectUsers(string $condition, $config): array
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select($db->quoteName('id'))
            ->select($db->quoteName($config->realnames ? 'name' : 'username', 'displayname'))
            ->from($db->quoteName('#__users'))
            ->where($db->quoteName('block') . ' = 0')
            ->order($db->quoteName('displayname'));

        if ($condition) {
            $query->where($condition);
        }

        return $db->setQuery($query)->loadObjectList() ?: [];
    }

    private function withShared($config): bool
    {
        return \uddeIMisAdmin($config->usergid) || \uddeIMisAdmin2($config->usergid, $config);
    }
}
