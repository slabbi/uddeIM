<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimChat\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\Database\DatabaseInterface;
use Uddeim\Component\Uddeim\Administrator\Helper\GroupRules;

/**
 * Who is on the site now, for one user. Members who hide this in Kunena, members who blocked the user,
 * and members whom the administrator hides, are not online here.
 */
final class Online
{
    public const MAX_PEOPLE = 20;

    /** Of these, the users who belong to the page come first. */
    private const MAX_ONLINE = 2000;

    private ?bool $isShown = null;

    private ?array $kunena6Settings = null;

    /** @param int $lifetime Minutes without a sign of life before somebody is not online any more */
    public function __construct(private object $config, private DatabaseInterface $db, private int $userId, private int $lifetime, private PagePeople $pagePeople)
    {
    }

    /** The setting "Show online status" of uddeIM. If the forum or Community Builder does not show who is online, nobody is online here. */
    public function isShown(): bool
    {
        return $this->isShown ??= $this->config->showonline && $this->isShownInKunena('userStatus') && $this->isShownInCommunityBuilder();
    }

    /** Is there a list of the users who are online? */
    public function hasList(): bool
    {
        return $this->isShown() && $this->isShownInKunena('showWhoIsOnline');
    }

    /**
     * Only users to whom this user may write, or with whom there is a conversation already.
     *
     * @return array<int, true> the users of the list who are online, as keys
     */
    public function filter(array $ids): array
    {
        $ids = array_filter(array_map('intval', $ids));

        if (!$ids || !$this->isShown()) {
            return [];
        }

        $where = ' AND s.userid IN (' . implode(',', $ids) . ')' . $this->notBlockedBy() . $this->notHidden();
        $rule  = $this->mayWrite();

        if ($rule) {
            $where .= ' AND ((1 = 1' . $rule . ') OR ' . $this->hasConversation() . ')';
        }

        return array_fill_keys($this->select($where, \count($ids)), true);
    }

    /**
     * Users to write to, the last active first. The rules are those of the names that uddeIM suggests.
     *
     * There is one more than MAX_PEOPLE if the list is not complete.
     *
     * @return array<int, bool> user => true if the user belongs to the page, see PagePeople. They come before the others.
     */
    public function getPeople(string $page = ''): array
    {
        if (!$this->hasList()) {
            return [];
        }

        $config = $this->config;
        $where  = ' AND s.userid <> ' . $this->userId . $this->notBlockedBy() . $this->notHidden() . $this->mayWrite();

        if ($config->blocksystem) {
            $where .= ' AND NOT EXISTS (SELECT 1 FROM ' . $this->db->quoteName('#__uddeim_blocks', 'mine')
                . ' WHERE mine.blocker = ' . $this->userId . ' AND mine.blocked = s.userid)';
        }

        if ($page === '') {
            return array_fill_keys($this->select($where, self::MAX_PEOPLE + 1), false);
        }

        $online = $this->select($where, self::MAX_ONLINE);
        $first  = array_fill_keys(array_intersect($online, $this->pagePeople->filter($page, $online)), true);

        return \array_slice($first + array_fill_keys($online, false), 0, self::MAX_PEOPLE + 1, true);
    }

    private function select(string $where, int $limit): array
    {
        $join = '';

        if (ComponentHelper::isEnabled('com_kunena')) {
            // Status 3 is "Invisible". Somebody who never opened the forum has no row.
            $join   = ' LEFT JOIN ' . $this->db->quoteName('#__kunena_users', 'k') . ' ON k.userid = s.userid';
            $where .= ' AND COALESCE(k.' . $this->db->quoteName('showOnline') . ', 1) = 1 AND COALESCE(k.' . $this->db->quoteName('status') . ', 0) <> 3';
        }

        // The administrator pages are not the site. With shared sessions there is no client.
        $query = 'SELECT s.userid FROM ' . $this->db->quoteName('#__session', 's')
            . ' INNER JOIN ' . $this->db->quoteName('#__users', 'u') . ' ON u.id = s.userid AND u.block = 0' . $join
            . ' WHERE s.guest = 0 AND COALESCE(s.client_id, 0) = 0 AND s.time > ' . (time() - 60 * $this->lifetime) . $where
            . ' GROUP BY s.userid ORDER BY MAX(s.time) DESC';

        try {
            return array_map('intval', $this->db->setQuery($query, 0, $limit)->loadColumn());
        } catch (\RuntimeException $e) {
            // An unknown version of Kunena: better show nobody than somebody who wants to be hidden.
            return [];
        }
    }

    /** A setting of Kunena: "Show User Status" or "Show Who is Online". */
    private function isShownInKunena(string $setting): bool
    {
        if (!ComponentHelper::isEnabled('com_kunena')) {
            return true;
        }

        $value = ComponentHelper::getParams('com_kunena')->get($setting);

        return (bool) ($value ?? $this->getKunena6Settings()[$setting] ?? true);
    }

    /** Kunena 6 has its settings in a table. Kunena 7 has no such table, or no setting that was ever changed. */
    private function getKunena6Settings(): array
    {
        if ($this->kunena6Settings === null) {
            try {
                $params = $this->db->setQuery('SELECT params FROM ' . $this->db->quoteName('#__kunena_configuration') . ' WHERE id = 1')->loadResult();
            } catch (\RuntimeException $e) {
                $params = null;
            }

            $this->kunena6Settings = json_decode((string) $params, true) ?: [];
        }

        return $this->kunena6Settings;
    }

    /** Is the online status on in Community Builder, and may this user see the field with it? */
    private function isShownInCommunityBuilder(): bool
    {
        if (!ComponentHelper::isEnabled('com_comprofiler')) {
            return true;
        }

        $levels = implode(',', array_map('intval', Access::getAuthorisedViewLevels($this->userId)));
        // The settings of Community Builder are those of its first plugin.
        $query = 'SELECT p.params FROM ' . $this->db->quoteName('#__comprofiler_plugin', 'p') . ' WHERE p.id = 1 AND EXISTS (SELECT 1 FROM '
            . $this->db->quoteName('#__comprofiler_fields', 'f') . ' INNER JOIN ' . $this->db->quoteName('#__comprofiler_tabs', 't') . ' ON t.tabid = f.tabid'
            . ' WHERE f.name = ' . $this->db->quote('onlinestatus') . ' AND f.published = 1 AND f.profile > 0 AND t.enabled = 1 AND t.viewaccesslevel IN (' . $levels . '))';

        try {
            $params = $this->db->setQuery($query)->loadResult();
        } catch (\RuntimeException $e) {
            return false;       // an unknown version, see select()
        }

        return $params !== null && (json_decode($params, true)['allow_onlinestatus'] ?? 1);
    }

    /** Users and groups whom the administrator hides from the lists of uddeIM. Administrators see them. */
    private function notHidden(): string
    {
        $config = $this->config;
        $groups = match ((int) $config->hideallusers) {
            1       => '8',
            2       => '7,8,' . $config->groupsadmin,
            3       => '3,4,5,6,7,8,' . $config->groupsadmin . ',' . $config->groupsspecial,
            default => '',
        };

        if (!$config->hideusers && !$groups) {
            return '';
        }

        $group = \uddeIMgetGID($this->userId);

        if (\uddeIMisAdmin($group) || \uddeIMisAdmin2($group, $config)) {
            return '';
        }

        return ($config->hideusers ? ' AND s.userid NOT IN (' . \uddeIMquoteSmart($config->hideusers) . ')' : '')
            . ($groups ? $this->notInGroups(\uddeIMwithSubGroups($groups)) : '');
    }

    /** The groups to which this user may write. Empty if there are no such rules. */
    private function mayWrite(): string
    {
        $config = $this->config;
        $group  = \uddeIMgetGID($this->userId);
        $rule   = (new GroupRules($config, $this->userId, $group))->condition('s.userid');

        return ($config->blockgroups && \uddeIMisReggedOnly($group, $config) ? $this->notInGroups(\uddeIMquoteSmart($config->blockgroups)) : '')
            . ($rule ? ' AND ' . $rule : '');
    }

    /** @param string $groups list for a query */
    private function notInGroups(string $groups): string
    {
        return ' AND NOT EXISTS (SELECT 1 FROM ' . $this->db->quoteName('#__user_usergroup_map', 'x') . ' WHERE x.user_id = s.userid AND x.group_id IN (' . $groups . '))';
    }

    private function hasConversation(): string
    {
        $table = 'EXISTS (SELECT 1 FROM ' . $this->db->quoteName('#__uddeim', 'm') . ' WHERE m.systemflag = 0 AND ';

        return '(' . $table . 'm.toid = ' . $this->userId . ' AND m.fromid = s.userid AND m.totrash = 0 AND m.' . $this->db->quoteName('delayed') . ' = 0)'
            . ' OR ' . $table . 'm.fromid = ' . $this->userId . ' AND m.toid = s.userid AND m.totrashoutbox = 0))';
    }

    private function notBlockedBy(): string
    {
        return $this->config->blocksystem ? ' AND NOT EXISTS (SELECT 1 FROM ' . $this->db->quoteName('#__uddeim_blocks', 'b')
            . ' WHERE b.blocker = s.userid AND b.blocked = ' . $this->userId . ')' : '';
    }
}
