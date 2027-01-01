<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * How many messages a user may keep: the limit of the user, else the one of the user group, else the general setting
 * "maxarchive". Which messages count is another question, see uddeIMgetLimitCount().
 */
final class MailboxLimit
{
    public const LOWEST  = 10;
    public const HIGHEST = 1000000;

    /** Whose limit it is. */
    public const USER    = 'USER';
    public const GROUP   = 'GROUP';
    public const GENERAL = 'GENERAL';

    /** @param array|null $groups groups that are assigned to the user, null to look them up */
    public static function get(int $userId, object $config, ?array $groups = null): ?int
    {
        $groups ??= \uddeIMgetGID($userId);

        return \uddeIMisAdmin($groups) || \uddeIMisAdmin2($groups, $config) ? null : self::find($userId, $config, $groups)[0];
    }

    /** @return array{int, string} the limit and whose it is, for a user who is not an administrator */
    public static function find(int $userId, object $config, array $groups): array
    {
        $own = self::getOwn($userId);

        return $own === null ? self::findInherited($userId, $config, $groups) : [$own, self::USER];
    }

    /** @return array{int, string} the limit for a user without a limit of their own */
    public static function findInherited(int $userId, object $config, array $groups): array
    {
        $group = (new GroupRules($config, $userId, $groups))->getMailboxLimit();

        return $group === null ? [(int) $config->maxarchive, self::GENERAL] : [$group, self::GROUP];
    }

    /** Whether this can be stored as a limit. */
    public static function isValid(string $limit): bool
    {
        return preg_match('/^\d{1,7}$/D', $limit) && (int) $limit >= self::LOWEST && (int) $limit <= self::HIGHEST;
    }

    private static function getOwn(int $userId): ?int
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('mailboxlimit'))
            ->from($db->quoteName('#__uddeim_emn'))
            ->where($db->quoteName('userid') . ' = :user')
            ->bind(':user', $userId, ParameterType::INTEGER);
        $limit = $db->setQuery($query)->loadResult();

        return $limit === null ? null : (int) $limit;
    }
}
