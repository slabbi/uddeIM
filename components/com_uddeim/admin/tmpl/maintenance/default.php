<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Moved from the former "Maintenance" tab of the global settings.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Maintenance\HtmlView $this */
$unicodeCount = $this->unicodeCount;
$unicodeStatus = $this->unicodeStatus;

// Maintenance actions change data: POST with a token and a confirmation, never a plain link.
$action = function (string $task, string $label, string $confirm, string $class): string {
    return '<button type="button"'
        . ' onclick="if (confirm(' . $this->escape(json_encode(Text::_($confirm))) . ')) { Joomla.submitform('
        . $this->escape(json_encode($task)) . ', this.form); } return false;"'
        . ' class="btn ' . $class . '">' . $this->escape(Text::_($label)) . '</button>';
};
$link = fn (string $url, string $label): string => '<a class="btn btn-primary" href="' . Route::_($url) . '">' . $this->escape(Text::_($label)) . '</a>';

$status = Text::_($unicodeStatus);
if ($unicodeCount > 0) {
    $status .= ' ' . Text::sprintf('COM_UDDEIM_UNICODE_TABLES', $unicodeCount);
}

$blocks = [
    [
        'title'   => 'COM_UDDEIM_MAINTENANCE_DATABASE_HEAD',
        'text'    => Text::_('COM_UDDEIM_MAINTENANCE_DATABASE_EXP'),
        'buttons' => [
            $link(ReturnUrl::keep('index.php?option=com_uddeim&view=maintenance&layout=check'), 'COM_UDDEIM_MAINTENANCE_CHECK'),
            $action('maintenance.repair', 'COM_UDDEIM_MAINTENANCE_REPAIR', 'COM_UDDEIM_MAINTENANCE_REPAIR_CONFIRM', 'btn-danger'),
        ],
    ],
    [
        'title'   => 'COM_UDDEIM_UNICODE_TITLE',
        'status'  => $status,
        // The backup advice only matters while there is something to convert.
        'text'    => $unicodeCount === 0 ? '' : Text::_('COM_UDDEIM_UNICODE_HELP'),
        'buttons' => $unicodeCount > 0
            ? [$action('maintenance.unicode', 'COM_UDDEIM_UNICODE_CONVERT', 'COM_UDDEIM_UNICODE_ONLINE', 'btn-primary')]
            : [],
    ],
    [
        'title'   => 'COM_UDDEIM_MAINTENANCE_PRUNE_HEAD',
        'text'    => Text::sprintf('COM_UDDEIM_MAINTENANCE_PRUNE_EXP', Text::_('COM_UDDEIM_SETTING_TAB_DELETION')),
        'buttons' => [$action('maintenance.prune', 'COM_UDDEIM_MAINTENANCE_PRUNE', 'COM_UDDEIM_MAINTENANCE_PRUNE_CONFIRM', 'btn-danger')],
    ],
    [
        'title'   => 'COM_UDDEIM_MAINTENANCE_FILEPRUNE_HEAD',
        'text'    => Text::_('COM_UDDEIM_MAINTENANCE_FILEPRUNE_EXP'),
        'buttons' => [$action('maintenance.filePrune', 'COM_UDDEIM_MAINTENANCE_FILEPRUNE', 'COM_UDDEIM_MAINTENANCE_FILEPRUNE_CONFIRM', 'btn-danger')],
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
<form action="<?php echo Route::_(ReturnUrl::keep('index.php?option=com_uddeim')); ?>" method="post" name="adminForm" id="adminForm">
    <input type="hidden" name="task" value="">
    <input type="hidden" name="confirm_unicode" value="1">
    <?php echo HTMLHelper::_('form.token'); ?>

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
</form>
