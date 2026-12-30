<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

/**
 * Whom the mailbox shows as online to the current user. Members who hide this in Kunena and members who blocked the user
 * are shown as offline. If the forum or Community Builder does not show who is online, nobody is online here.
 *
 * E-mails depend on who is really online, see uddeIMisOnline().
 */
final class OnlineStatus
{
    /** @var array<int, bool> */
    private static array $online = [];

    private static ?bool $isShown = null;

    /** Looks up a list of users at once. After that, isOnline() needs no query for them. */
    public static function preload(array $ids, object $config): void
    {
        $ids = array_diff(array_filter(array_unique(array_map('intval', $ids))), array_keys(self::$online));

        if (!$ids) {
            return;
        }

        self::$online += array_fill_keys($ids, false);

        if (!(self::$isShown ??= self::isShownInKunena() && self::isShownInCommunityBuilder())) {
            return;
        }

        foreach (self::select($ids, $config) as $id) {
            self::$online[(int) $id] = true;
        }
    }

    public static function isOnline(int $id, object $config): bool
    {
        self::preload([$id], $config);

        return self::$online[$id] ?? false;
    }

    private static function select(array $ids, object $config): array
    {
        $db    = self::getDatabase();
        $query = 'SELECT DISTINCT s.userid FROM ' . $db->quoteName('#__session', 's');
        $where = ' WHERE ' . \uddeIMonlineCondition('s') . ' AND s.userid IN (' . implode(',', $ids) . ')';

        if (ComponentHelper::isEnabled('com_kunena')) {
            // Status 3 is "Invisible". Somebody who never opened the forum has no row.
            $query .= ' LEFT JOIN ' . $db->quoteName('#__kunena_users', 'k') . ' ON k.userid = s.userid';
            $where .= ' AND COALESCE(k.' . $db->quoteName('showOnline') . ', 1) = 1 AND COALESCE(k.' . $db->quoteName('status') . ', 0) <> 3';
        }

        if ($config->blocksystem) {
            $where .= ' AND NOT EXISTS (SELECT 1 FROM ' . $db->quoteName('#__uddeim_blocks', 'b')
                . ' WHERE b.blocker = s.userid AND b.blocked = ' . self::getViewer() . ')';
        }

        try {
            return $db->setQuery($query . $where)->loadColumn();
        } catch (\RuntimeException $e) {
            // An unknown version of Kunena: better show nobody than somebody who wants to be hidden.
            return [];
        }
    }

    /** The setting "Show User Status" of the forum. */
    private static function isShownInKunena(): bool
    {
        if (!ComponentHelper::isEnabled('com_kunena')) {
            return true;
        }

        $value = ComponentHelper::getParams('com_kunena')->get('userStatus');

        if ($value === null) {
            // Kunena 6 has its settings in a table. Kunena 7 has no such table, or no setting that was ever changed.
            $db = self::getDatabase();

            try {
                $params = $db->setQuery('SELECT params FROM ' . $db->quoteName('#__kunena_configuration') . ' WHERE id = 1')->loadResult();
                $value  = json_decode((string) $params, true)['userStatus'] ?? null;
            } catch (\RuntimeException $e) {
                $value = null;
            }
        }

        return (bool) ($value ?? true);
    }

    /** Is the online status on in Community Builder, and may this user see the field with it? */
    private static function isShownInCommunityBuilder(): bool
    {
        if (!ComponentHelper::isEnabled('com_comprofiler')) {
            return true;
        }

        $db     = self::getDatabase();
        $levels = implode(',', array_map('intval', Access::getAuthorisedViewLevels(self::getViewer())));
        // The settings of Community Builder are those of its first plugin.
        $query = 'SELECT p.params FROM ' . $db->quoteName('#__comprofiler_plugin', 'p') . ' WHERE p.id = 1 AND EXISTS (SELECT 1 FROM '
            . $db->quoteName('#__comprofiler_fields', 'f') . ' INNER JOIN ' . $db->quoteName('#__comprofiler_tabs', 't') . ' ON t.tabid = f.tabid'
            . ' WHERE f.name = ' . $db->quote('onlinestatus') . ' AND f.published = 1 AND f.profile > 0 AND t.enabled = 1'
            . ' AND t.viewaccesslevel IN (' . $levels . '))';

        try {
            $params = $db->setQuery($query)->loadResult();
        } catch (\RuntimeException $e) {
            return false;       // an unknown version, see select()
        }

        return $params !== null && (json_decode($params, true)['allow_onlinestatus'] ?? 1);
    }

    private static function getViewer(): int
    {
        return (int) Factory::getApplication()->getIdentity()?->id;
    }

    private static function getDatabase(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }
}
