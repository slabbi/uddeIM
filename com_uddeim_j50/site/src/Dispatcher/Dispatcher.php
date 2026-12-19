<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Dispatcher;

defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\ComponentDispatcher;

/**
 * Site dispatcher for uddeIM.
 *
 * Runs the existing legacy entry file exactly like Joomla's
 * LegacyComponentDispatcher did before this component had a service
 * provider. The component language is already loaded by the parent
 * constructor. Requests move to MVC controllers in later steps.
 */
class Dispatcher extends ComponentDispatcher
{
    public function dispatch()
    {
        if ($this->input->getCmd('task', '') === 'captcha.image') {
            parent::dispatch();

            return;
        }

        $path = JPATH_BASE . '/components/com_uddeim/uddeim.php';

        if (!is_file($path)) {
            throw new \Exception($this->app->getLanguage()->_('JLIB_APPLICATION_ERROR_COMPONENT_NOT_FOUND'), 404);
        }

        // Same isolated scope as LegacyComponentDispatcher: the legacy file's
        // top-level variables stay local to this closure.
        $loader = static function ($path) {
            require_once $path;
        };
        $loader($path);
    }
}
