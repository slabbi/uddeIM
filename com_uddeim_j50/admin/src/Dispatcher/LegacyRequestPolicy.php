<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Dispatcher;

defined('_JEXEC') or die;

final class LegacyRequestPolicy
{
    public static function isSettingsLandingRequest(string $task, string $method): bool
    {
        return $task === 'settings' && $method === 'GET';
    }
}
