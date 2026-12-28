<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Maintenance;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Uddeim\Component\Uddeim\Administrator\Helper\Attachments;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** Database and file maintenance, scheduled tasks and updates; layout "check" shows the check report. */
class HtmlView extends LegacyHtmlView
{
    /** @var int|null Number of tables still needing the Unicode update, null if unknown */
    public $unicodeCount;

    /** @var array|null Check report (layout "check") */
    public $report;

    /** @var int[] Number of messages and files per kind that a clean-up handles now */
    public $prunePreview;

    /** @var array Days per kind of message, from the settings */
    public $pruneDays;

    /** @var string Who starts the clean-up by opening the inbox: ADMINS, USERS or MANUAL (nobody) */
    public $pruneStart;

    /** @var bool Whether users can archive messages */
    public $archiveEnabled;

    /** @var array Folder of the attachments: path, standard (bool), files (number), problem (language key), foreign (bool), example */
    public $attachmentFolder;

    /** @var array Scheduled tasks: plugin, pluginId, tasks */
    public $scheduledTasks;

    /** @var bool Whether the settings wait for a scheduled task that is not there */
    public $cleanupStopped;

    /** @var int|null Number of things to repair in the database */
    public $problems;

    /** @var bool Whether there are messages of another component to import */
    public $importAvailable;

    protected function prepare(array $legacy): void
    {
        require_once $legacy['pathtoadmin'] . '/UnicodeSchemaMigration.php';

        try {
            $this->unicodeCount = count(\UddeimUnicodeSchemaMigration::inspect(uddeIMgetDatabase()));
        } catch (\Throwable $e) {
            // Keep the page accessible; no database details.
            $this->unicodeCount = null;
        }

        if ($this->getLayout() === 'check') {
            $this->report = $this->getModel()->getReport($legacy['config']);

            return;
        }

        $config = $legacy['config'];
        $this->attachmentFolder = ['path' => Attachments::folder(), 'standard' => Attachments::isStandardFolder(),
            'files' => Attachments::fileCount(), 'problem' => Attachments::problem(), 'foreign' => Attachments::isForeign(),
            'example' => \dirname(JPATH_ROOT) . '/uddeimfiles'];
        $this->prunePreview = $this->getModel()->getPrunePreview($config);
        $this->pruneDays = [
            'read'   => $config->ReadMessagesLifespan,
            'notices' => $config->noticelifespan,
            'unread' => $config->UnreadMessagesLifespan,
            'sent'   => $config->SentMessagesLifespan,
            'trash'  => $config->TrashLifespan,
            'reports' => $config->reportlifespan,
        ];
        $this->pruneStart = [0 => 'USERS', 1 => 'ADMINS', 3 => 'TASK'][(int) $config->adminignitiononly] ?? 'MANUAL';
        $this->scheduledTasks = $this->getModel()->getScheduledTasks();
        $this->cleanupStopped = $this->getModel()->isCleanupStopped($config);
        $this->archiveEnabled = (bool) $config->allowarchive;
        $this->problems = \count(array_filter($this->getModel()->getReport($config)['checks'])) + ($this->unicodeCount === 0 ? 0 : 1);
        $this->importAvailable = Factory::getApplication()->bootComponent('com_uddeim')->getMVCFactory()
            ->createModel('Dashboard', 'Administrator', ['ignore_request' => true])->isImportAvailable();
    }

    /** Setting up the tasks enables a plugin and creates tasks, so it needs the rights for both. */
    public static function maySetupTasks(): bool
    {
        $user = Factory::getApplication()->getIdentity();

        return $user->authorise('core.manage', 'com_plugins') && $user->authorise('core.edit.state', 'com_plugins')
            && $user->authorise('core.manage', 'com_scheduler') && $user->authorise('core.create', 'com_scheduler');
    }

    /** A button that runs a task at once: POST with a token. */
    protected function postButton(string $task, string $label): string
    {
        return '<form action="' . Route::_(ReturnUrl::keep('index.php?option=com_uddeim')) . '" method="post">'
            . '<input type="hidden" name="task" value="' . $this->escape($task) . '">' . HTMLHelper::_('form.token')
            . '<button type="submit" class="btn btn-primary">' . $this->escape(Text::_($label)) . '</button></form>';
    }

    /**
     * A button that opens a dialog. Only the button in the dialog runs the
     * task: POST with a token.
     *
     * @param string $task   Task of this component
     * @param string $label  Language key of the button on the page
     * @param string $title  Language key of the title of the dialog
     * @param string $body   HTML of the dialog
     * @param string $submit Language key of the button that runs the task, '' when there is nothing to do
     * @param string $class  Class of that button
     * @param array  $fields Extra hidden fields
     * @param string $open   Class of the button on the page
     */
    protected function confirmButton(string $task, string $label, string $title, string $body, string $submit, string $class = 'btn-danger', array $fields = [], string $open = 'btn-secondary'): string
    {
        HTMLHelper::_('bootstrap.modal');
        $id = 'uddeim-' . strtolower(str_replace('.', '-', $task));
        $hidden = '';

        foreach (['task' => $task] + $fields as $name => $value) {
            $hidden .= '<input type="hidden" name="' . $this->escape($name) . '" value="' . $this->escape($value) . '">';
        }

        return '<button type="button" class="btn ' . $open . '" data-bs-toggle="modal" data-bs-target="#' . $id . '">' . $this->escape(Text::_($label)) . '</button>'
            . '<div class="modal fade" id="' . $id . '" tabindex="-1" aria-labelledby="' . $id . '-title" aria-hidden="true">'
            . '<div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">'
            . '<div class="modal-header"><h2 class="modal-title h5" id="' . $id . '-title">' . $this->escape(Text::_($title)) . '</h2>'
            . '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="' . $this->escape(Text::_('JCLOSE')) . '"></button></div>'
            . '<div class="modal-body p-3">' . $body . '</div>'
            . '<form id="' . $id . '-form" class="d-flex flex-wrap justify-content-end gap-2 p-3 border-top" action="' . Route::_(ReturnUrl::keep('index.php?option=com_uddeim')) . '" method="post">'
            . '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">' . $this->escape(Text::_($submit === '' ? 'JCLOSE' : 'JCANCEL')) . '</button>'
            . ($submit === '' ? '' : $hidden . HTMLHelper::_('form.token') . '<button type="submit" class="btn ' . $class . '">' . $this->escape(Text::_($submit)) . '</button>')
            . '</form></div></div></div>';
    }

    protected function pageTitle(): string
    {
        return Text::_('COM_UDDEIM_DASHBOARD_MAINTENANCE');
    }

    protected function pageIcon(): string
    {
        return 'wrench';
    }

    /** The check report returns to the Maintenance page. */
    protected function addToolbar(): void
    {
        if ($this->getLayout() !== 'check') {
            parent::addToolbar();

            return;
        }

        ToolbarHelper::title(Text::_('COM_UDDEIM_ADM_UDDEIM') . ': ' . $this->pageTitle(), $this->pageIcon());
        ToolbarHelper::link(ReturnUrl::keep('index.php?option=com_uddeim&view=maintenance'), 'JTOOLBAR_BACK', 'arrow-left');
    }
}
