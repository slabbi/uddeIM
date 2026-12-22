<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Moved from the former "Maintenance" tab of the global settings.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Maintenance\HtmlView $this */
$unicodeCount = $this->unicodeCount;
$unicodeStatus = $this->unicodeStatus;

$link = fn (string $url, string $label): string => '<a class="btn btn-primary" href="' . Route::_($url) . '">' . $this->escape(Text::_($label)) . '</a>';

$status = Text::_($unicodeStatus);
if ($unicodeCount > 0) {
    $status .= ' ' . Text::sprintf('COM_UDDEIM_UNICODE_TABLES', $unicodeCount);
}

$paragraph = fn (string $text): string => '<p>' . $this->escape($text) . '</p>';
$nothing   = '<p><span class="icon-check text-success" aria-hidden="true"></span> ' . $this->escape(Text::_('COM_UDDEIM_MAINTENANCE_PRUNE_NOTHING')) . '</p>';

// The dialog shows what a clean-up does with the current settings, and how many messages that concerns now.
$pruneRows = '';
$pruneNow  = 0;
foreach (['read' => 'TOTRASH', 'unread' => 'TOTRASH', 'sent' => 'TOTRASH', 'trash' => 'DELETED', 'expired' => 'DELETED'] as $kind => $result) {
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

$blocks = [
    [
        'title'   => 'COM_UDDEIM_MAINTENANCE_DATABASE_HEAD',
        'text'    => Text::_('COM_UDDEIM_MAINTENANCE_DATABASE_EXP'),
        'buttons' => [$link(ReturnUrl::keep('index.php?option=com_uddeim&view=maintenance&layout=check'), 'COM_UDDEIM_MAINTENANCE_CHECK')],
    ],
    [
        'title'   => 'COM_UDDEIM_UNICODE_TITLE',
        'status'  => $status,
        // The backup advice only matters while there is something to convert.
        'text'    => $unicodeCount === 0 ? '' : Text::_('COM_UDDEIM_UNICODE_HELP'),
        'buttons' => $unicodeCount > 0
            ? [$this->confirmButton('maintenance.unicode', 'COM_UDDEIM_UNICODE_CONVERT', 'COM_UDDEIM_UNICODE_TITLE', $paragraph(Text::_('COM_UDDEIM_UNICODE_ONLINE')), 'COM_UDDEIM_UNICODE_CONVERT', 'btn-primary', ['confirm_unicode' => '1'])]
            : [],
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
                        <?php if (isset($block['status'])) : ?>
                            <p><span class="<?php echo $unicodeCount === 0 ? 'icon-check text-success' : 'icon-warning text-warning'; ?>" aria-hidden="true"></span>
                                <?php echo $this->escape($block['status']); ?></p>
                        <?php endif; ?>
                        <?php if ($block['text'] !== '') : ?>
                            <p><?php echo $block['text']; ?></p>
                        <?php endif; ?>
                        <?php if ($block['buttons']) : ?>
                            <div class="d-flex flex-wrap gap-2 mt-auto"><?php echo implode("\n", $block['buttons']); ?></div>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
        <?php endforeach; ?>
    </div>
</div>
