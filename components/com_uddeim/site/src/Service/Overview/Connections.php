<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service\Overview;

defined('_JEXEC') or die;

use CBLib\Application\Application;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\Database\DatabaseInterface;
use Uddeim\Component\Uddeim\Site\Service\OnlineStatus;

/** The connections of one user in Community Builder 2. */
final class Connections
{
    private const FOUNDATION = JPATH_ADMINISTRATOR . '/components/com_comprofiler/plugin.foundation.php';

    /** Of these, the users who are online come first. */
    private const MAX_CHECKED = 500;

    private ?bool $isReady = null;

    public function __construct(
        private DatabaseInterface $db,
        private \uddeIMAPI $api,
        private object $config,
        private int $userId,
        private Pictures $pictures
    ) {
    }

    /**
     * @return ?object url (page to manage connections), requested (number of requests), requests (id, name, picture, url),
     *                 total, online (number) and items: id, name, picture, url (profile), online, compose (address) and quick
     *                 (attributes for the link), both empty when the user may not write to this connection.
     *                 null without connections in Community Builder.
     */
    public function get(int $limit): ?object
    {
        if (!$this->isAvailable()) {
            return null;
        }

        // Somebody who asks for a connection has the user as "member", as long as the request is pending.
        [$requested, $requests] = $this->select('m.memberid = ' . $this->userId . ' AND m.pending = 1', 'referenceid', $limit);
        [$total, $accepted]     = $this->select('m.referenceid = ' . $this->userId . ' AND m.accepted = 1 AND m.pending = 0', 'memberid', self::MAX_CHECKED);

        if (!$requested && !$total) {
            return null;
        }

        $online = [];

        if ($this->config->showonline) {
            OnlineStatus::preload(array_column($accepted, 'id'), $this->config);
            $online   = array_filter($accepted, fn (object $row): bool => OnlineStatus::isOnline((int) $row->id, $this->config));
            $accepted = $online + $accepted;
        }

        $accepted = \array_slice($accepted, 0, $limit);
        $this->pictures->prepare([...array_column($requests, 'id'), ...array_column($accepted, 'id')]);

        return (object) [
            'url'       => $this->getFramework()->viewUrl('manageconnections', false),
            'requested' => $requested,
            'requests'  => array_map($this->describe(...), $requests),
            'total'     => $total,
            'online'    => \count($online),
            'items'     => array_map($this->describeConnection(...), $accepted),
        ];
    }

    /**
     * Accepts or declines a request, with the rules, events and notifications of Community Builder.
     *
     * @return ?string null when it is done, otherwise the reason, which can be empty
     */
    public function answer(int $id, bool $accept): ?string
    {
        global $_PLUGINS;

        if ($id < 1 || !$this->isAvailable()) {
            return '';
        }

        \cbimport('language.front');
        \cbimport('cb.tabs');

        $connection = new \cbConnection($this->userId);

        if (!$connection->isConnectionPending($this->userId, $id)) {
            return '';
        }

        // As in comprofiler.php. A plugin can refuse the action with a message.
        $refusal = null;
        $_PLUGINS->loadPluginGroup('user');
        $_PLUGINS->trigger(
            $accept ? 'onBeforeAcceptConnectionRequest' : 'onBeforeRemoveConnectionRequest',
            [$this->userId, $id, &$refusal, 'connections']
        );

        if ($refusal) {
            return strip_tags((string) $refusal);
        }

        $isDone = $accept ? $connection->acceptConnection($this->userId, $id) : $connection->denyConnection($this->userId, $id);

        // The other user can have no address for the notification, so look at the request itself.
        return $isDone || !$connection->isConnectionPending($this->userId, $id)
            ? null : strip_tags((string) ($connection->getErrorMSG() ?: $connection->getUserMSG()));
    }

    public function getProfileUrl(int $id = 0): string
    {
        return $this->isReady() ? (string) $this->getFramework()->userProfileUrl($id ?: $this->userId, false) : '';
    }

    private function describe(object $row): object
    {
        return (object) [
            'id'      => (int) $row->id,
            'name'    => (string) $row->name,
            'picture' => $this->pictures->get((int) $row->id),
            'url'     => $this->getProfileUrl((int) $row->id),
        ];
    }

    private function describeConnection(object $row): object
    {
        $item          = $this->describe($row);
        $mayWrite      = $this->api->canShowMessageLink($this->userId, $item->id);
        $item->online  = $this->config->showonline && OnlineStatus::isOnline($item->id, $this->config);
        $item->compose = $mayWrite ? $this->api->getLinkToCompose($item->id, 2) : '';
        $item->quick   = $mayWrite ? $this->api->getQuickMessageAttributes($item->id, 'inline') : '';

        return $item;
    }

    /**
     * The other users of some connections, the newest first. The conditions for these users are those of Community Builder.
     *
     * @param string $column Column with the ID of the other user
     *
     * @return array{0: int, 1: array<int, object>} number of all users, and user => id, name
     */
    private function select(string $where, string $column, int $limit): array
    {
        $from = ' FROM ' . $this->db->quoteName('#__comprofiler_members', 'm')
            . ' INNER JOIN ' . $this->db->quoteName('#__comprofiler', 'c') . ' ON c.id = m.' . $column
            . ' INNER JOIN ' . $this->db->quoteName('#__users', 'u') . ' ON u.id = m.' . $column
            . ' WHERE ' . $where . ' AND c.approved = 1 AND c.confirmed = 1 AND c.banned = 0 AND u.block = 0';
        $total = (int) $this->db->setQuery('SELECT COUNT(*)' . $from)->loadResult();
        $query = 'SELECT u.id, ' . \uddeIMrecipientNameSQL('u', $this->config) . ' AS name' . $from
            . ' ORDER BY m.membersince DESC, u.id DESC';

        return [$total, $total ? $this->db->setQuery($query, 0, $limit)->loadObjectList('id') : []];
    }

    private function getFramework(): object
    {
        global $_CB_framework;

        return $_CB_framework;
    }

    private function isAvailable(): bool
    {
        return $this->isReady() && Application::Config()->getBool('allowConnections', true);
    }

    private function isReady(): bool
    {
        if ($this->isReady === null) {
            $this->isReady = ComponentHelper::isEnabled('com_comprofiler') && is_file(self::FOUNDATION)
                && is_file(JPATH_SITE . '/libraries/CBLib/CBLib/Core/CBLib.php');

            if ($this->isReady) {
                include_once self::FOUNDATION;
                // Its addresses need the database object, which is not loaded yet on a page without other parts of it.
                \cbimport('cb.database');
            }
        }

        return $this->isReady;
    }
}
