<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Extension\MVCComponent;

/**
 * Component class for uddeIM.
 *
 * Intentionally minimal: later MVC steps add services (router, fields, ...)
 * here one at a time.
 */
class UddeimComponent extends MVCComponent
{
    /** The API for other extensions, see DEVELOPER/API.md. */
    public function getApi(): \uddeIMAPI
    {
        require_once JPATH_SITE . '/components/com_uddeim/uddeim.api.php';

        return new \uddeIMAPI();
    }
}
