<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Every message that waits for approval, with its text. Filters, sorting and pagination are Joomla's.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\MessageFilter;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Mcp\HtmlView $this */
$config = $this->config;
// A button for one message: selects its checkbox and submits the task, after a question when there is one.
$button = function (int $i, string $task, string $confirm, string $label, string $icon, string $class): string {
    $submit = "Joomla.listItemTask('cb" . $i . "','mcp." . $task . "')";

    return '<button type="button" class="btn ' . $class . '" onclick="' . $this->escape($confirm === '' ? $submit : 'if (confirm(' . json_encode($confirm) . ')) { ' . $submit . '; }') . '">'
        . '<span class="icon-' . $icon . '" aria-hidden="true"></span> ' . $this->escape($label) . '</button>';
};
// Why the message waits. Without a known reason there is no label.
$reasons = function (object $row): string {
    $chips = [];

    if ((int) $row->fromid === 0) {
        $chips[] = $this->chip(Text::_('COM_UDDEIM_MCP_BY_VISITOR'), 'warn');
    } elseif ($row->moderated) {
        $chips[] = $this->chip(Text::_('COM_UDDEIM_MCP_BY_MODERATED'), 'warn');
    }

    foreach (MessageFilter::SIGNALS as $signal => $key) {
        if (($this->signals[(int) $row->id] ?? 0) & $signal) {
            $chips[] = $this->chip(Text::_('COM_UDDEIM_REPORTS_SIGNAL_' . $key), 'warn');
        }
    }

    return implode('', $chips);
};
$total = (int) $this->pagination->total;
?>
<form action="<?php echo Route::_(ReturnUrl::keep('index.php?option=com_uddeim&view=mcp')); ?>" method="post" name="adminForm" id="adminForm" class="uim-page">
    <?php if (!$this->items && !$this->isFiltered()) : ?>
        <div class="uim-card uim-empty">
            <span class="uim-round uim-fine"><span class="icon-check" aria-hidden="true"></span></span>
            <h2><?php echo $this->escape(Text::_('COM_UDDEIM_DASHBOARD_TASK_NONE')); ?></h2>
            <p><?php echo $this->escape(Text::_('COM_UDDEIM_MCP_EMPTY')); ?></p>
        </div>
    <?php else : ?>
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if (!$this->items) : ?>
            <div class="uim-card uim-empty"><p><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></p></div>
        <?php else : ?>
            <div class="uim-bar">
                <label class="uim-all"><?php echo HTMLHelper::_('grid.checkall'); ?> <?php echo Text::_('COM_UDDEIM_PAGE_SELECT_ALL'); ?></label>
                <p><?php echo $this->escape(Text::sprintf($total === 1 ? 'COM_UDDEIM_MCP_WAITING_1' : 'COM_UDDEIM_MCP_WAITING', $total)); ?></p>
            </div>
        <?php endif; ?>
        <?php foreach ($this->items as $i => $row) : ?>
            <?php $from = $this->personName((int) $row->fromid, $row->fromname, $row->publicname); ?>
            <?php $to = $this->personName((int) $row->toid, $row->toname); ?>
            <article class="uim-card uim-message" aria-labelledby="uddeim-held-<?php echo (int) $row->id; ?>">
                <?php echo HTMLHelper::_('grid.id', $i, (int) $row->id); ?>
                <div>
                    <header>
                        <?php echo $this->avatar($from); ?>
                        <div>
                            <h2 id="uddeim-held-<?php echo (int) $row->id; ?>"><?php echo sprintf($this->escape(Text::_('COM_UDDEIM_MCP_FROM_TO')), $this->escape($from), $this->escape($to)); ?></h2>
                            <small><?php echo $this->escape(implode(' · ', array_filter([(int) $row->fromid ? $row->fromusername : $row->publicemail, $this->dateTime($row->datum), 'ID ' . (int) $row->id]))); ?></small>
                        </div>
                        <span class="uim-chips">
                            <?php echo $reasons($row); ?>
                            <?php echo $row->trashoutbox ? $this->chip(Text::_('COM_UDDEIM_MCP_TRASHED_SENDER'), 'plain') : ''; ?>
                            <?php echo $row->trashinbox ? $this->chip(Text::_('COM_UDDEIM_MCP_TRASHED_RECIPIENT'), 'plain') : ''; ?>
                        </span>
                    </header>
                    <div class="uim-body" tabindex="0" role="group" aria-label="<?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_TAG_PMESSAGE')); ?>"><?php echo $config->showheldtext
                        ? nl2br($this->escape(stripslashes((string) uddeIMgetMessage($row->message, '', $row->cryptmode, $row->crypthash, $config->cryptkey))))
                        : '<em>' . $this->escape(Text::_('COM_UDDEIM_MCP_TEXT_HIDDEN')) . '</em>'; ?></div>
                    <div class="uim-actions">
                        <?php echo $button($i, 'deliver', '', Text::_('COM_UDDEIM_ADM_MCP_DELIVER'), 'check', 'btn-success'); ?>
                        <?php echo $button($i, 'delete', Text::_('COM_UDDEIM_ADM_MCP_NOTEDEL'), Text::_('COM_UDDEIM_ADM_MCP_DELETE'), 'trash', 'btn-secondary uim-delete'); ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
        <?php echo $this->pagination->getListFooter(); ?>
    <?php endif; ?>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
