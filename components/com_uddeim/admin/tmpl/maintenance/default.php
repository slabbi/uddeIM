<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\Helper\SettingsLayout;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Maintenance\HtmlView $this */
$link = fn (string $url, string $label): string => '<a class="btn btn-secondary" href="' . Route::_($url) . '">' . $this->escape(Text::_($label)) . '</a>';

$paragraph = fn (string $text): string => '<p>' . $this->escape($text) . '</p>';
$nothing   = '<p><span class="icon-check text-success" aria-hidden="true"></span> ' . $this->escape(Text::_('COM_UDDEIM_MAINTENANCE_PRUNE_NOTHING')) . '</p>';

// The dialog shows what a clean-up does with the current settings, and how many messages that concerns now.
$pruneRows = '';
$pruneNow  = 0;
foreach (['read' => 'TOTRASH', 'notices' => 'TOTRASH', 'unread' => 'TOTRASH', 'sent' => 'TOTRASH', 'trash' => 'DELETED', 'expired' => 'DELETED', 'reports' => 'DELETED'] as $kind => $result) {
    if (\in_array($kind, ['notices', 'reports'], true) && !$this->pruneDays[$kind]) {
        continue;
    }
    $days   = $this->pruneDays[$kind] ?? null;
    $period = match (true) {
        $days === null                  => Text::_('COM_UDDEIM_MAINTENANCE_PRUNE_AFTER_EXPIRY'),
        $days >= SettingsLayout::ALWAYS => Text::_('COM_UDDEIM_SETTINGS_ALWAYS'),
        default                         => Text::sprintf('COM_UDDEIM_MAINTENANCE_PRUNE_AFTER_DAYS', $days),
    };
    $pruneRows .= '<tr><th scope="row" class="fw-normal">' . $this->escape(Text::_('COM_UDDEIM_MAINTENANCE_PRUNE_' . strtoupper($kind)))
        . '<br><small class="text-body-secondary">' . $this->escape($period) . '</small></th>'
        . '<td>' . ($days !== null && $days >= SettingsLayout::ALWAYS ? '–' : $this->escape(Text::_('COM_UDDEIM_MAINTENANCE_PRUNE_' . $result))) . '</td>'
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
    . ' ' . $this->escape(Text::_($att['standard'] ? 'COM_UDDEIM_ATTFOLDER_INSIDE' : 'COM_UDDEIM_ATTFOLDER_OUTSIDE'));
$attBody    = $paragraph(Text::_('COM_UDDEIM_ATTFOLDER_DIALOG'))
    . '<label class="form-label" for="uddeim-attachmentfolder">' . $this->escape(Text::_('COM_UDDEIM_ATTFOLDER_FIELD')) . '</label>'
    . '<input type="text" class="form-control" id="uddeim-attachmentfolder" name="attachmentfolder" form="' . $attFormId . '"'
    . ' value="' . $this->escape($att['standard'] ? $att['example'] : '') . '" spellcheck="false" autocomplete="off">'
    . '<p class="small text-body-secondary mt-2">' . $this->escape(Text::_('COM_UDDEIM_ATTFOLDER_FIELD_HINT')) . '</p>';

// Scheduled tasks: per routine the tasks with their last and next run.
$sched     = $this->scheduledTasks;
$date      = fn (?string $value): string => $value ? HTMLHelper::_('date', $value, Text::_('DATE_FORMAT_LC6')) : Text::_('COM_UDDEIM_TASKS_NEVER');
$schedRows = '';
$running   = $sched['plugin'] === 1;
foreach (['messages', 'files'] as $routine) {
    $runs = [];
    $on   = false;
    foreach ($sched['tasks'][$routine] as $task) {
        $on     = $on || (int) $task->state === 1;
        $runs[] = $this->escape(Text::sprintf(
            (int) $task->state === 1 ? 'COM_UDDEIM_TASKS_RUN' : 'COM_UDDEIM_TASKS_DISABLED',
            $task->title,
            $date($task->last_execution),
            $date($task->next_execution)
        ));
    }
    $running    = $running && $on;
    $schedRows .= '<li><strong>' . $this->escape(Text::_('COM_UDDEIM_TASKS_' . strtoupper($routine))) . '</strong><br>'
        . ($runs ? implode('<br>', $runs) : $this->escape(Text::_('COM_UDDEIM_TASKS_NONE'))) . '</li>';
}
$schedButtons = [];
if ($sched['plugin'] !== null) {
    if (($sched['plugin'] === 0 || \in_array([], $sched['tasks'], true)) && $this::maySetupTasks()) {
        $schedButtons[] = $this->postButton('maintenance.setupTasks', 'COM_UDDEIM_TASKS_SETUP');
    }
    $schedButtons[] = $link('index.php?option=com_scheduler&view=tasks', 'COM_UDDEIM_TASKS_LIST');
}
$schedMore = '<p>' . $this->escape(Text::_(match ($sched['plugin']) { null => 'COM_UDDEIM_TASKS_NOPLUGIN', 0 => 'COM_UDDEIM_TASKS_PLUGIN_OFF', default => 'COM_UDDEIM_TASKS_SETTING' }))
    . '</p><ul class="list-unstyled">' . $schedRows . '</ul><p>' . $this->escape(Text::_('COM_UDDEIM_TASKS_WHEN')) . '</p>';

$checkUrl = ReturnUrl::keep('index.php?option=com_uddeim&view=maintenance&layout=check');
$here     = ReturnUrl::keep('index.php?option=com_uddeim&view=maintenance');
$allClear = $this->chip(Text::_('COM_UDDEIM_CHECK_OK'), 'good', 'check');
$todo     = fn (string $key, int $number): string => $number ? $this->chip(Text::sprintf($key, $this->number($number))) : $this->chip(Text::_('COM_UDDEIM_MAINTENANCE_NOTHING'), 'plain');

// Per group the rows: title, text (HTML), status (HTML), buttons, more (HTML, folded).
$groups = [
    'CHECK' => ['stethoscope', [
        [
            'COM_UDDEIM_MAINTENANCE_DATABASE_HEAD', $this->escape(Text::_('COM_UDDEIM_MAINTENANCE_DATABASE_SHORT')),
            ($this->problems ? $this->chip(Text::sprintf('COM_UDDEIM_CHECK_FOUND', $this->problems), 'warn') : $allClear)
                . ($this->unicodeCount === 0 ? '' : $this->chip(Text::_($this->unicodeCount === null ? 'COM_UDDEIM_UNICODE_REVIEW' : 'COM_UDDEIM_UNICODE_NOTICE'), 'warn')),
            [$link($checkUrl, 'COM_UDDEIM_MAINTENANCE_CHECK')],
        ],
        ['COM_UDDEIM_USERCHECK_TITLE', $this->escape(Text::_('COM_UDDEIM_USERCHECK_SHORT')), '', [$link(ReturnUrl::from('index.php?option=com_uddeim&view=usercheck', $here), 'COM_UDDEIM_MAINTENANCE_CHOOSE_USER')]],
    ]],
    'CLEAN' => ['broom', [
        [
            'COM_UDDEIM_MAINTENANCE_PRUNE_HEAD', $this->escape(Text::sprintf('COM_UDDEIM_MAINTENANCE_PRUNE_SHORT', Text::_('COM_UDDEIM_SETTING_TAB_DELETION'))),
            $todo('COM_UDDEIM_MAINTENANCE_N_MESSAGES', $pruneNow),
            [$this->confirmButton('maintenance.prune', 'COM_UDDEIM_MAINTENANCE_PRUNE_START', 'COM_UDDEIM_MAINTENANCE_PRUNE_HEAD', $pruneBody, $pruneNow ? 'COM_UDDEIM_MAINTENANCE_PRUNE' : '')],
        ],
        [
            'COM_UDDEIM_MAINTENANCE_FILEPRUNE_HEAD', $this->escape(Text::_('COM_UDDEIM_MAINTENANCE_FILEPRUNE_SHORT')),
            $todo('COM_UDDEIM_MAINTENANCE_N_FILES', $files),
            [$this->confirmButton('maintenance.filePrune', 'COM_UDDEIM_MAINTENANCE_PRUNE_START', 'COM_UDDEIM_MAINTENANCE_FILEPRUNE_HEAD', $filesBody, $files ? 'COM_UDDEIM_MAINTENANCE_FILEPRUNE' : '')],
        ],
        [
            'COM_UDDEIM_TASKS_HEAD', $this->escape(Text::_('COM_UDDEIM_TASKS_EXP')),
            $this->cleanupStopped ? $this->chip(Text::_('COM_UDDEIM_DASHBOARD_TASK_CLEANUP'), 'warn') : ($running ? $this->chip(Text::_('JENABLED'), 'good', 'check') : $this->chip(Text::_('COM_UDDEIM_TASKS_NOT_SET'), 'plain')),
            $schedButtons, $schedMore,
        ],
    ]],
    'STORAGE' => ['folder-open', [
        [
            'COM_UDDEIM_ATTFOLDER_HEAD', $attText . ($att['problem'] ? '<br><strong>' . $this->escape(Text::_($att['problem'])) . '</strong>' : ''),
            $att['problem'] ? $this->chip(Text::_('COM_UDDEIM_USERCHECK_ATTENTION'), 'warn') : ($att['standard'] ? $this->chip(Text::_('COM_UDDEIM_ATTFOLDER_MOVE_ADVICE'), 'warn') : $allClear),
            [
                $this->confirmButton('maintenance.moveAttachments', 'COM_UDDEIM_ATTFOLDER_BUTTON', 'COM_UDDEIM_ATTFOLDER_HEAD', $attBody, 'COM_UDDEIM_ATTFOLDER_SUBMIT', 'btn-primary'),
                $att['foreign'] ? $this->confirmButton('maintenance.claimAttachments', 'COM_UDDEIM_ATTFOLDER_CLAIM', 'COM_UDDEIM_ATTFOLDER_HEAD', $paragraph(Text::_('COM_UDDEIM_ATTFOLDER_CLAIM_DIALOG')), 'COM_UDDEIM_ATTFOLDER_CLAIM') : '',
            ],
        ],
        ['COM_UDDEIM_MAINTENANCE_UPDATES_HEAD', Text::_('COM_UDDEIM_MAINTENANCE_UPDATES_EXP'), '', [$link('index.php?option=com_installer&view=update', 'COM_UDDEIM_MAINTENANCE_UPDATES_BUTTON')]],
    ]],
];

if ($this->importAvailable) {
    $groups['STORAGE'][1][] = ['COM_UDDEIM_DASHBOARD_IMPORT', $this->escape(Text::_('COM_UDDEIM_DASHBOARD_IMPORT_DESC')), '', [$link(ReturnUrl::from('index.php?option=com_uddeim&view=import', $here), 'COM_UDDEIM_DASHBOARD_IMPORT')]];
}
?>
<div class="uim-page" id="uddeim-maintenance">
    <section class="uim-card uim-head">
        <span class="uim-round <?php echo $this->problems ? 'uim-alert' : 'uim-fine'; ?>"><span class="icon-<?php echo $this->problems ? 'wrench' : 'check'; ?>" aria-hidden="true"></span></span>
        <div>
            <h2><?php echo $this->escape(Text::_($this->problems ? 'COM_UDDEIM_MAINTENANCE_TODO' : 'COM_UDDEIM_MAINTENANCE_FINE')); ?></h2>
            <p><?php echo $this->escape($this->problems ? Text::sprintf($this->problems === 1 ? 'COM_UDDEIM_MAINTENANCE_TODO_DESC_1' : 'COM_UDDEIM_MAINTENANCE_TODO_DESC', $this->problems) : Text::_('COM_UDDEIM_MAINTENANCE_FINE_DESC')); ?></p>
        </div>
        <?php if ($this->problems) : ?>
            <a class="btn btn-primary" href="<?php echo Route::_($checkUrl); ?>"><?php echo $this->escape(Text::_('COM_UDDEIM_DASHBOARD_ACTION_OPEN')); ?></a>
        <?php endif; ?>
    </section>

    <?php foreach ($groups as $group => [$icon, $rows]) : ?>
        <section class="uim-group">
            <div class="uim-heading">
                <span class="fas fa-<?php echo $icon; ?>" aria-hidden="true"></span>
                <div><h2><?php echo $this->escape(Text::_('COM_UDDEIM_MAINTENANCE_GROUP_' . $group)); ?></h2><p><?php echo $this->escape(Text::_('COM_UDDEIM_MAINTENANCE_GROUP_' . $group . '_DESC')); ?></p></div>
            </div>
            <?php foreach ($rows as $row) : ?>
                <?php [$title, $text, $status, $buttons] = $row; ?>
                <div class="uim-row uim-auto">
                    <div class="uim-text">
                        <h3><?php echo $this->escape(Text::_($title)); ?></h3>
                        <div class="uim-help"><?php echo $text; ?></div>
                        <?php if ($status !== '') : ?>
                            <div class="uim-chips"><?php echo $status; ?></div>
                        <?php endif; ?>
                        <?php if (isset($row[4])) : ?>
                            <details class="uim-help"><summary><?php echo $this->escape(Text::_('COM_UDDEIM_MAINTENANCE_MORE')); ?></summary><?php echo $row[4]; ?></details>
                        <?php endif; ?>
                    </div>
                    <div class="uim-buttons"><?php echo implode("\n", $buttons); ?></div>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
</div>
