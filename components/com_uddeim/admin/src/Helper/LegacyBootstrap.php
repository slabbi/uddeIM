<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Helper;

defined('_JEXEC') or die;

/**
 * Loads the legacy administrator environment (libraries, premium plugins,
 * configuration and language constants) for MVC classes and returns the
 * values the legacy code keeps in local variables.
 */
final class LegacyBootstrap
{
    private static ?array $context = null;

    public static function load(): array
    {
        if (self::$context === null) {
            require JPATH_ADMINISTRATOR . '/components/com_uddeim/admin.bootstrap.php';

            self::$context = compact('config', 'storedContext', 'usedlanguage', 'pathtoadmin', 'pathtouser', 'pathtosite')
                + ['versionstring' => $versionstring, 'configversion' => $configversion];
        }

        return self::$context;
    }
}
