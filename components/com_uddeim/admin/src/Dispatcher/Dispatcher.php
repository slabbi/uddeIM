<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Dispatcher;

defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\ComponentDispatcher;
use Joomla\CMS\Language\Text;

/**
 * Administrator dispatcher for uddeIM.
 *
 * Requests in controller.task format and native views go through Joomla's MVC.
 * Unsupported legacy requests are rejected here without loading the old admin
 * entry point. The component language is already loaded by the parent constructor.
 */
class Dispatcher extends ComponentDispatcher
{
    /** Administrator views that are already native MVC. */
    private const NATIVE_VIEWS = ['settings', 'mails', 'import', 'maintenance', 'about', 'usersettings', 'usercheck', 'emn', 'mcp', 'reports', 'statistics', 'modules', 'dashboard'];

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
        if ($task === 'settings' && \in_array($this->input->getMethod(), ['GET', 'HEAD'], true)) {
            $this->input->set('task', '');
            $this->input->set('view', 'settings');
            $task = '';
        }

        // The legacy entry point treated an unknown view without a task as the
        // settings landing request.
        if ($task === '' && $this->input->getCmd('view', '') !== ''
            && !\in_array($this->input->getCmd('view', ''), self::NATIVE_VIEWS, true)
            && \in_array($this->input->getMethod(), ['GET', 'HEAD'], true)) {
            $this->input->set('view', 'settings');
        }

        // Old links to the user settings, the Message Control Center, spam control
        // and statistics (task=usersettings, task=mcp, task=spamcontrol, task=showstatistics)
        // open the native views.
        if (\in_array($task, ['usersettings', 'mcp', 'spamcontrol', 'showstatistics'], true) && \in_array($this->input->getMethod(), ['GET', 'HEAD'], true)) {
            $this->input->set('task', '');
            $this->input->set('view', ['showstatistics' => 'statistics', 'spamcontrol' => 'reports'][$task] ?? $task);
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

        $this->rejectLegacyRequest($task);
    }

    /**
     * Preserve the legacy permission checks and refusal messages for tasks
     * that do not have a native administrator route.
     */
    private function rejectLegacyRequest(string $task): void
    {
        $identity = $this->app->getIdentity();

        if (!$identity->authorise('core.manage', 'com_uddeim')) {
            $this->app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'warning');

            return;
        }

        // The old entry point defaulted a missing task to "settings".
        $legacyTask = $task === '' ? 'settings' : $task;

        if ($legacyTask === 'settings' && !$identity->authorise('core.admin', 'com_uddeim')) {
            $this->app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'warning');

            return;
        }

        if ($legacyTask === 'settings' && $this->input->getMethod() === 'POST'
            && isset($this->input->post->getArray()['backup_action'])) {
            $this->app->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_MAINTENANCE_REFUSED'), 'warning');

            return;
        }

        $this->app->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_ACTION_UNAVAILABLE'), 'warning');
    }
}
