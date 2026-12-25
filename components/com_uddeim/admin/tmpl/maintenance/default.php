<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Moved from the former "Maintenance" tab of the global settings.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Maintenance\HtmlView $this */
$link = fn (string $url, string $label): string => '<a class="btn btn-primary" href="' . Route::_($url) . '">' . $this->escape(Text::_($label)) . '</a>';

$paragraph = fn (string $text): string => '<p>' . $this->escape($text) . '</p>';
$nothing   = '<p><span class="icon-check text-success" aria-hidden="true"></span> ' . $this->escape(Text::_('COM_UDDEIM_MAINTENANCE_PRUNE_NOTHING')) . '</p>';

// The dialog shows what a clean-up does with the current settings, and how many messages that concerns now.
$pruneRows = '';
$pruneNow  = 0;
foreach (['read' => 'TOTRASH', 'unread' => 'TOTRASH', 'sent' => 'TOTRASH', 'trash' => 'DELETED', 'expired' => 'DELETED', 'reports' => 'DELETED'] as $kind => $result) {
    if ($kind === 'reports' && !$this->pruneDays[$kind]) {
        continue;
    }
    $period = isset($this->pruneDays[$kind])
        ? Text::sprintf('COM_UDDEIM_MAINTENANCE_PRUNE_AFTER_DAYS', $this->pruneDays[$kind])
        : Text::_('COM_UDDEIM_MAINTENANCE_PRUNE_AFTER_EXPIRY');
    $pruneRows .= '<tr><th scope="row" class="fw-normal">' . $this->escape(Text::_('COM_UDDEIM_MAINTENANCE_PRUNE_' . strtoupper($kind)))
        . '<br><small class="text-body-secondary">' . $this->escape($period) . '</small></th>'
        . '<td>' . $this->escape(Text::_('COM_UDDEIM_MAINTENANCE_PRUNE_' . $result)) . '</td>'
        . '<td class="text-end fw-bold">' . $this->prunePreview[$kind] . '</td></tr>';
    $pruneNow += $this->prunePreview[$kind];
}
$pruneBody = ($pruneNow ? $paragraph(Text::_('COM_UDDEIM_MAINTENANCE_PRUNE_CONFIRM')) : $nothing)
    . '<div class="table-responsive position-relative"><table class="table table-sm align-middle" id="uddeim-prune-preview"><thead><tr>'
    . '<th scope="col">' . $this->escape(Text::_('COM_UDDEIM_MAINTENANCE_PRUNE_COL_KIND')) . '</th>'
    . '<th scope="col">' . $this->escape(Text::_('COM_UDDEIM_MAINTENANCE_PRUNE_COL_RESULT')) . '</th>'
    . '<th scope="col" class="text-end">' . $this->escape(Text::_('COM_UDDEIM_MAINTENANCE_PRUNE_COL_NOW')) . '</th>'
    . '</tr></thead><tbody>' . $pruneRows . '</tbody></table></div>'
    . $paragraph(Text::_('COM_UDDEIM_MAINTENANCE_PRUNE_NOTE_TRASH'))
    . $paragraph(Text::_($this->archiveEnabled ? 'COM_UDDEIM_MAINTENANCE_PRUNE_NOTE_ARCHIVE' : 'COM_UDDEIM_MAINTENANCE_PRUNE_NOTE_NOARCHIVE'))
    . $paragraph(Text::_('COM_UDDEIM_MAINTENANCE_PRUNE_NOTE_APPROVAL'))
    . $paragraph(Text::_('COM_UDDEIM_MAINTENANCE_PRUNE_NOTE_' . $this->pruneStart));

$files     = $this->prunePreview['files'];
$filesBody = $files
    ? $paragraph(Text::sprintf('COM_UDDEIM_MAINTENANCE_FILEPRUNE_NOW', $files)) . $paragraph(Text::_('COM_UDDEIM_MAINTENANCE_FILEPRUNE_CONFIRM'))
    : $nothing;

// Folder of the attachments; the dialog asks for the new folder.
$att        = $this->attachmentFolder;
$attFormId  = 'uddeim-maintenance-moveattachments-form';
$attText    = Text::sprintf('COM_UDDEIM_ATTFOLDER_NOW', '<code>' . $this->escape($att['path']) . '</code>', $att['files'])
    . '</p><p>' . $this->escape(Text::_($att['standard'] ? 'COM_UDDEIM_ATTFOLDER_INSIDE' : 'COM_UDDEIM_ATTFOLDER_OUTSIDE'));
$attBody    = $paragraph(Text::_('COM_UDDEIM_ATTFOLDER_DIALOG'))
    . '<label class="form-label" for="uddeim-attachmentfolder">' . $this->escape(Text::_('COM_UDDEIM_ATTFOLDER_FIELD')) . '</label>'
    . '<input type="text" class="form-control" id="uddeim-attachmentfolder" name="attachmentfolder" form="' . $attFormId . '"'
    . ' value="' . $this->escape($att['standard'] ? $att['example'] : '') . '" spellcheck="false" autocomplete="off">'
    . '<p class="small text-body-secondary mt-2">' . $this->escape(Text::_('COM_UDDEIM_ATTFOLDER_FIELD_HINT')) . '</p>';

// Scheduled tasks: per routine the tasks with their last and next run.
$sched     = $this->scheduledTasks;
$date      = fn (?string $value): string => $value ? HTMLHelper::_('date', $value, Text::_('DATE_FORMAT_LC6')) : Text::_('COM_UDDEIM_TASKS_NEVER');
$schedRows = '';
$schedWarn = '';
foreach (['messages', 'files'] as $routine) {
    $runs = [];
    $enabled = false;
    foreach ($sched['tasks'][$routine] as $task) {
        $enabled = $enabled || (int) $task->state === 1;
        $runs[] = $this->escape(Text::sprintf(
            (int) $task->state === 1 ? 'COM_UDDEIM_TASKS_RUN' : 'COM_UDDEIM_TASKS_DISABLED',
            $task->title,
            $date($task->last_execution),
            $date($task->next_execution)
        ));
    }
    $schedRows .= '<li><strong>' . $this->escape(Text::_('COM_UDDEIM_TASKS_' . strtoupper($routine))) . '</strong><br>'
        . ($runs ? implode('<br>', $runs) : $this->escape(Text::_('COM_UDDEIM_TASKS_NONE'))) . '</li>';
    if ($sched['waits'][$routine] && (!$enabled || $sched['plugin'] !== 1)) {
        $schedWarn = 'COM_UDDEIM_TASKS_WARNING';
    }
}
$schedButtons = [];
if ($sched['plugin'] === 1) {
    foreach (['messages', 'files'] as $routine) {
        if (!$sched['tasks'][$routine]) {
            $schedButtons[] = $link('index.php?option=com_scheduler&task=task.add&type=uddeim.' . $routine, 'COM_UDDEIM_TASKS_ADD_' . strtoupper($routine));
        }
    }
    $schedButtons[] = $link('index.php?option=com_scheduler&view=tasks', 'COM_UDDEIM_TASKS_LIST');
} elseif ($sched['plugin'] === 0) {
    $schedButtons[] = $link('index.php?option=com_plugins&task=plugin.edit&extension_id=' . $sched['pluginId'], 'COM_UDDEIM_TASKS_PLUGIN');
}
$schedText = $this->escape(Text::_('COM_UDDEIM_TASKS_EXP')) . '</p><p>'
    . $this->escape(Text::_(match ($sched['plugin']) { null => 'COM_UDDEIM_TASKS_NOPLUGIN', 0 => 'COM_UDDEIM_TASKS_PLUGIN_OFF', default => 'COM_UDDEIM_TASKS_SETTING' }))
    . '</p><ul class="list-unstyled">' . $schedRows . '</ul><p class="small text-body-secondary mb-0">' . $this->escape(Text::_('COM_UDDEIM_TASKS_WHEN'));

$blocks = [
    [
        'title'   => 'COM_UDDEIM_MAINTENANCE_DATABASE_HEAD',
        // The check report explains this and has the button.
        'status'  => match ($this->unicodeCount) {
            0       => '',
            null    => 'COM_UDDEIM_UNICODE_REVIEW',
            default => 'COM_UDDEIM_UNICODE_NOTICE',
        },
        'text'    => Text::_('COM_UDDEIM_MAINTENANCE_DATABASE_EXP'),
        'buttons' => [$link(ReturnUrl::keep('index.php?option=com_uddeim&view=maintenance&layout=check'), 'COM_UDDEIM_MAINTENANCE_CHECK')],
    ],
    [
        'title'   => 'COM_UDDEIM_USERCHECK_TITLE',
        'text'    => $this->escape(Text::_('COM_UDDEIM_USERCHECK_EXP')),
        'buttons' => [$link(ReturnUrl::from('index.php?option=com_uddeim&view=usercheck', ReturnUrl::keep('index.php?option=com_uddeim&view=maintenance')), 'COM_UDDEIM_USERCHECK_TITLE')],
    ],
    [
        'title'   => 'COM_UDDEIM_MAINTENANCE_PRUNE_HEAD',
        'text'    => Text::sprintf('COM_UDDEIM_MAINTENANCE_PRUNE_EXP', Text::_('COM_UDDEIM_SETTING_TAB_DELETION')),
        'buttons' => [$this->confirmButton(
            'maintenance.prune',
            'COM_UDDEIM_MAINTENANCE_PRUNE_START',
            'COM_UDDEIM_MAINTENANCE_PRUNE_HEAD',
            $pruneBody,
            $pruneNow ? 'COM_UDDEIM_MAINTENANCE_PRUNE' : ''
        )],
    ],
    [
        'title'   => 'COM_UDDEIM_MAINTENANCE_FILEPRUNE_HEAD',
        'text'    => Text::_('COM_UDDEIM_MAINTENANCE_FILEPRUNE_EXP'),
        'buttons' => [$this->confirmButton(
            'maintenance.filePrune',
            'COM_UDDEIM_MAINTENANCE_PRUNE_START',
            'COM_UDDEIM_MAINTENANCE_FILEPRUNE_HEAD',
            $filesBody,
            $files ? 'COM_UDDEIM_MAINTENANCE_FILEPRUNE' : ''
        )],
    ],
    [
        'title'   => 'COM_UDDEIM_TASKS_HEAD',
        'status'  => $schedWarn,
        'text'    => $schedText,
        'buttons' => $schedButtons,
    ],
    [
        'title'   => 'COM_UDDEIM_ATTFOLDER_HEAD',
        'status'  => $att['standard'] ? 'COM_UDDEIM_ATTFOLDER_ADVICE' : '',
        'text'    => $attText,
        'buttons' => [$this->confirmButton(
            'maintenance.moveAttachments',
            'COM_UDDEIM_ATTFOLDER_BUTTON',
            'COM_UDDEIM_ATTFOLDER_HEAD',
            $attBody,
            'COM_UDDEIM_ATTFOLDER_SUBMIT',
            'btn-primary'
        )],
    ],
    [
        'title'   => 'COM_UDDEIM_MAINTENANCE_UPDATES_HEAD',
        'text'    => Text::_('COM_UDDEIM_MAINTENANCE_UPDATES_EXP'),
        'buttons' => [$link('index.php?option=com_installer&view=update', 'COM_UDDEIM_MAINTENANCE_UPDATES_BUTTON')],
    ],
    [
        'title'   => 'COM_UDDEIM_DASHBOARD_STATISTICS',
        'text'    => Text::_('COM_UDDEIM_MAINTENANCE_STATISTICS_EXP'),
        'buttons' => [$link(ReturnUrl::from('index.php?option=com_uddeim&view=statistics', ReturnUrl::keep('index.php?option=com_uddeim&view=maintenance')), 'COM_UDDEIM_MAINTENANCE_STATISTICS')],
    ],
];
?>
<div id="uddeim-maintenance">
    <div class="row g-3">
        <?php foreach ($blocks as $block) : ?>
            <div class="col-12 col-lg-6">
                <section class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <h2 class="card-title h5"><?php echo $this->escape(Text::_($block['title'])); ?></h2>
                        <?php if (!empty($block['status'])) : ?>
                            <p><span class="icon-warning text-warning" aria-hidden="true"></span>
                                <?php echo $this->escape(Text::_($block['status'])); ?></p>
                        <?php endif; ?>
                        <p><?php echo $block['text']; ?></p>
                        <?php if ($block['buttons']) : ?>
                            <div class="d-flex flex-wrap gap-2 mt-auto"><?php echo implode("\n", $block['buttons']); ?></div>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
        <?php endforeach; ?>
    </div>
</div>
