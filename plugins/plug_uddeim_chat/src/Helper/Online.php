<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimChat\Helper;

defined('_JEXEC') or die;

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

    /** @param int $lifetime Minutes without a sign of life before somebody is not online any more */
    public function __construct(private object $config, private DatabaseInterface $db, private int $userId, private int $lifetime, private PagePeople $pagePeople)
    {
    }

    /** The setting "Show online status" of uddeIM. */
    public function isShown(): bool
    {
        return (bool) $this->config->showonline;
    }

    /** @return array<int, true> the users of the list who are online, as keys */
    public function filter(array $ids): array
    {
        $ids = array_filter(array_map('intval', $ids));

        if (!$ids || !$this->isShown()) {
            return [];
        }

        $where = ' AND s.userid IN (' . implode(',', $ids) . ')' . $this->notBlockedBy() . $this->notHidden();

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
        if (!$this->isShown()) {
            return [];
        }

        $config = $this->config;
        $group  = \uddeIMgetGID($this->userId);
        $where  = ' AND s.userid <> ' . $this->userId . $this->notBlockedBy() . $this->notHidden();

        if ($config->blocksystem) {
            $where .= ' AND NOT EXISTS (SELECT 1 FROM ' . $this->db->quoteName('#__uddeim_blocks', 'mine')
                . ' WHERE mine.blocker = ' . $this->userId . ' AND mine.blocked = s.userid)';
        }

        if ($config->blockgroups && \uddeIMisReggedOnly($group, $config)) {
            $where .= ' AND NOT EXISTS (SELECT 1 FROM ' . $this->db->quoteName('#__user_usergroup_map', 'x')
                . ' WHERE x.user_id = s.userid AND x.group_id IN (' . \uddeIMquoteSmart($config->blockgroups) . '))';
        }

        $rule = (new GroupRules($config, $this->userId, $group))->condition('s.userid');

        $where .= $rule ? ' AND ' . $rule : '';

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

    /** Users whom the administrator hides from the lists of uddeIM. Administrators see them. */
    private function notHidden(): string
    {
        $config = $this->config;

        if (!$config->hideusers) {
            return '';
        }

        $group = \uddeIMgetGID($this->userId);

        return \uddeIMisAdmin($group) || \uddeIMisAdmin2($group, $config) ? '' : ' AND s.userid NOT IN (' . \uddeIMquoteSmart($config->hideusers) . ')';
    }

    private function notBlockedBy(): string
    {
        return $this->config->blocksystem ? ' AND NOT EXISTS (SELECT 1 FROM ' . $this->db->quoteName('#__uddeim_blocks', 'b')
            . ' WHERE b.blocker = s.userid AND b.blocked = ' . $this->userId . ')' : '';
    }
}
