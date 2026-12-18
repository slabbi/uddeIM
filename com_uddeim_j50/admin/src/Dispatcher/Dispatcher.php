<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Dispatcher;

defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\ComponentDispatcher;

/**
 * Administrator dispatcher for uddeIM.
 *
 * Requests in controller.task format and native views go through Joomla's MVC.
 * All other requests run the existing legacy entry file exactly like Joomla's
 * LegacyComponentDispatcher did before this component had a service provider.
 * The component language is already loaded by the parent constructor.
 */
class Dispatcher extends ComponentDispatcher
{
    /** Administrator views that are already native MVC. */
    private const NATIVE_VIEWS = ['settings', 'import', 'maintenance', 'about', 'usersettings', 'emn', 'mcp', 'spamcontrol', 'statistics', 'dashboard'];

    public function dispatch()
    {
        // Converted requests use Joomla's controller.task format (for example
        // settings.save) or name a native view (for example view=maintenance)
        // and run through the standard MVC path.
        $task = $this->input->getCmd('task', '');

        // The component start page opens the uddeIM dashboard.
        if ($task === '' && $this->input->getCmd('view', '') === '' && \in_array($this->input->getMethod(), ['GET', 'HEAD'], true)) {
            $this->input->set('view', 'dashboard');
        }

        // The old task=settings opens the native settings view.
        if ($task === 'settings' && \in_array($this->input->getCmd('view', ''), ['', 'settings'], true)
            && \in_array($this->input->getMethod(), ['GET', 'HEAD'], true)) {
            $this->input->set('task', '');
            $this->input->set('view', 'settings');
            $task = '';
        }

        // Old links to the user settings, the Message Control Center, spam control
        // and statistics (task=usersettings, task=mcp, task=spamcontrol, task=showstatistics)
        // open the native views.
        if (\in_array($task, ['usersettings', 'mcp', 'spamcontrol', 'showstatistics'], true) && \in_array($this->input->getMethod(), ['GET', 'HEAD'], true)) {
            $this->input->set('task', '');
            $this->input->set('view', $task === 'showstatistics' ? 'statistics' : $task);
            $task = '';
        }

        // The old import link (task=importpms) opens the Import page; importing is import.import (POST).
        if ($task === 'importpms' && \in_array($this->input->getMethod(), ['GET', 'HEAD'], true)) {
            $this->input->set('task', '');
            $this->input->set('act', '');
            $this->input->set('view', 'import');
            $task = '';
        }

        // Unicode maintenance is now a native Maintenance view/action.
        if ($task === 'unicodemaintenance' && \in_array($this->input->getMethod(), ['GET', 'HEAD'], true)) {
            $this->input->set('task', '');
            $this->input->set('view', 'maintenance');
            $task = '';
        } elseif ($task === 'unicodemaintenance' && $this->input->getMethod() === 'POST') {
            $this->input->set('task', 'maintenance.unicode');
            $task = 'maintenance.unicode';
        }

        // Old maintenance links never run an action: task=maintenance&act=check opens the
        // check report, the other former maintenance tasks open the Maintenance page.
        if (\in_array($task, ['maintenance', 'maintenancefix', 'maintenanceprune', 'filemaintenanceprune'], true)
            && \in_array($this->input->getMethod(), ['GET', 'HEAD'], true)) {
            $check = $task === 'maintenance' && $this->input->getCmd('act', '') === 'check';
            $this->input->set('task', '');
            $this->input->set('act', '');
            $this->input->set('view', 'maintenance');
            $this->input->set('layout', $check ? 'check' : 'default');
            $task = '';
        }

        if (str_contains($task, '.') || ($task === '' && \in_array($this->input->getCmd('view', ''), self::NATIVE_VIEWS, true))) {
            parent::dispatch();

            return;
        }

        // No checkAccess() here on purpose: the legacy entry file performs its
        // own core.manage check and message, so behaviour stays identical.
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
