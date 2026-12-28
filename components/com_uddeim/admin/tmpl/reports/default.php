<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Uddeim\Component\Uddeim\Administrator\Helper\Attachments;
use Uddeim\Component\Uddeim\Administrator\Helper\MessageFilter;
use Uddeim\Component\Uddeim\Administrator\Helper\Reports;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Reports\HtmlView $this */
HTMLHelper::_('bootstrap.dropdown');

// Selects the checkbox of one report and submits the task, after a question when there is one.
$submit = fn (int $i, string $task, string $confirm = ''): string => $this->escape(
    ($confirm === '' ? '' : 'if (confirm(' . json_encode($confirm) . ')) ') . "Joomla.listItemTask('cb" . $i . "','reports." . $task . "');"
);
$button = fn (int $i, string $task, string $key, string $class, string $icon = ''): string => '<button type="button" class="btn ' . $class . '" onclick="' . $submit($i, $task) . '">'
    . ($icon === '' ? '' : '<span class="icon-' . $icon . '" aria-hidden="true"></span> ') . $this->escape(Text::_($key)) . '</button>';
$entry  = fn (int $i, string $task, string $confirm, string $label, string $class = ''): string => '<li><button type="button" class="dropdown-item ' . $class . '" onclick="' . $submit($i, $task, $confirm) . '">' . $this->escape($label) . '</button></li>';
// The report keeps a copy of the message as HTML made when it was reported; show it as plain text.
// It has no text when the message has a password. Older versions stored an English sentence instead.
$text = function ($stored): string {
    $html  = uddeIMdecodeReport((string) $stored);
    $plain = trim(html_entity_decode(strip_tags(preg_replace('#<br\s*/?>\r?\n?#i', "\n", $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

    return \in_array($plain, ['', 'Cannot display - Message is encrypted.'], true)
        ? '<em>' . $this->escape(Text::_('COM_UDDEIM_REPORTS_UNREADABLE')) . '</em>' : nl2br($this->escape($plain));
};
$type    = [Reports::STATUS_NEW => 'warn', Reports::STATUS_ACTIVE => '', Reports::STATUS_HANDLED => 'good'];
$current = (string) $this->state->get('filter.status');
$here    = ReturnUrl::keep('index.php?option=com_uddeim&view=reports');
$tabs    = ['' => ['JALL', array_sum($this->counts)]];

foreach (array_reverse(Reports::STATUSES, true) as $status => $key) {
    $tabs = [$status => ['COM_UDDEIM_REPORTS_STATUS_' . $key, $this->counts[$status] ?? 0]] + $tabs;
}
?>
<form action="<?php echo Route::_($here); ?>" method="post" name="adminForm" id="adminForm" class="uim-page">
    <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>

    <nav class="uim-tabs" aria-label="<?php echo Text::_('JSTATUS'); ?>">
        <input type="hidden" name="filter[status]" value="<?php echo $this->escape($current); ?>">
        <?php foreach ($tabs as $status => [$key, $number]) : ?>
            <?php // Submits the form, so the search and the filters stay. A tab starts at its first page. ?>
            <button type="submit" onclick="if (this.form.limitstart) { this.form.limitstart.value = 0; }" name="filter[status]" value="<?php echo $status; ?>"<?php echo (string) $status === $current ? ' aria-current="page"' : ''; ?>><?php echo $this->escape(Text::_($key)); ?> <span class="uim-count"><?php echo $this->number($number); ?></span></button>
        <?php endforeach; ?>
    </nav>

    <?php if (!$this->items) : ?>
        <div class="uim-card uim-empty">
            <?php if (!$this->isFiltered()) : ?>
                <span class="uim-round uim-fine"><span class="icon-check" aria-hidden="true"></span></span>
            <?php endif; ?>
            <p><?php echo $this->escape(Text::_($this->isFiltered() ? 'JGLOBAL_NO_MATCHING_RESULTS' : ($this->counts ? 'COM_UDDEIM_REPORTS_NONE_HERE' : 'COM_UDDEIM_REPORTS_EMPTY'))); ?></p>
        </div>
    <?php else : ?>
        <div class="uim-bar"><label class="uim-all"><?php echo HTMLHelper::_('grid.checkall'); ?> <?php echo Text::_('COM_UDDEIM_PAGE_SELECT_ALL'); ?></label></div>
    <?php endif; ?>

    <?php foreach ($this->items as $i => $row) :
        $messageExists = !($row->trashoutbox === null && $row->trashinbox === null);
        $status        = isset(Reports::STATUSES[(int) $row->status]) ? (int) $row->status : Reports::STATUS_NEW;
        $files         = $messageExists ? $this->attachments[(int) $row->mid] ?? [] : [];
        $automatic     = $row->reason === Reports::AUTOMATIC;
        // Nobody reported this message, so the setting for held messages applies.
        $hidden        = $automatic && !$this->config->showheldtext;
        $held          = $messageExists && (int) $row->delayed !== 0;
        $recipients    = $this->copies[(int) $row->mid]['recipients'] ?? 0;
        $from          = $this->personName((int) $row->fromid, $row->fromname, $row->publicname);
        $to            = $this->personName((int) $row->toid, $row->toname);
        $reason        = $automatic ? Text::_('COM_UDDEIM_REPORTS_AUTOMATIC') : ((string) $row->reason !== '' ? Reports::reasonText($row->reason) : Text::_('COM_UDDEIM_REPORTS_NO_REASON'));
        $email         = (int) $row->fromid === 0 ? (string) $row->publicemail : '';
        ?>
        <article class="uim-card uim-message" aria-labelledby="uddeim-report-<?php echo (int) $row->id; ?>">
            <?php echo HTMLHelper::_('grid.id', $i, (int) $row->id); ?>
            <div>
                <header>
                    <?php echo $this->avatar($from); ?>
                    <div>
                        <h2 id="uddeim-report-<?php echo (int) $row->id; ?>"><?php echo $this->escape($reason); ?></h2>
                        <small>
                            <?php echo $this->escape(Text::sprintf('COM_UDDEIM_REPORTS_WROTE', $from . ($email !== '' ? ' (' . $email . ')' : ''), $to, $this->dateTime($row->datum))); ?><br>
                            <?php echo $this->escape(Text::sprintf($automatic ? 'COM_UDDEIM_REPORTS_HELD_AT' : 'COM_UDDEIM_REPORTS_REPORTED_AT', $this->dateTime($row->reported)) . ' · ID ' . (int) $row->id); ?>
                        </small>
                    </div>
                    <span class="uim-chips">
                        <?php echo $this->chip(Text::_('COM_UDDEIM_REPORTS_STATUS_' . Reports::STATUSES[$status]), $type[$status]); ?>
                        <?php echo $held ? $this->chip(Text::_('COM_UDDEIM_REPORTS_HELD'), 'warn') : ''; ?>
                        <?php foreach (($automatic ? MessageFilter::SIGNALS : []) as $signal => $key) : ?>
                            <?php echo (int) $row->signals & $signal ? $this->chip(Text::_('COM_UDDEIM_REPORTS_SIGNAL_' . $key), 'plain') : ''; ?>
                        <?php endforeach; ?>
                        <?php echo $messageExists ? '' : $this->chip(Text::_('COM_UDDEIM_REPORTS_MESSAGE_GONE'), 'plain'); ?>
                        <?php echo $row->trashoutbox ? $this->chip(Text::_('COM_UDDEIM_MCP_TRASHED_SENDER'), 'plain') : ''; ?>
                        <?php echo $row->trashinbox ? $this->chip(Text::_('COM_UDDEIM_MCP_TRASHED_RECIPIENT'), 'plain') : ''; ?>
                    </span>
                </header>
                <div class="uim-body" tabindex="0" role="group" aria-label="<?php echo $this->escape(Text::_('COM_UDDEIM_MAILS_TAG_PMESSAGE')); ?>"><?php echo $hidden ? '<em>' . $this->escape(Text::_('COM_UDDEIM_MCP_TEXT_HIDDEN')) . '</em>' : $text($row->message); ?></div>
                <?php foreach ($files as $file) : ?>
                    <p class="uim-file">
                        <span class="icon-paperclip" aria-hidden="true"></span>
                        <?php if (!Attachments::isDangerousType($file->filename) && Reports::isReadable($row->cryptmode) && !$hidden) : ?>
                            <a href="<?php echo Route::_('index.php?option=com_uddeim&task=reports.download&id=' . (int) $file->id . '&' . Session::getFormToken() . '=1'); ?>" onclick="return confirm(<?php echo $this->escape(json_encode(Text::_('COM_UDDEIM_REPORTS_FILE_CONFIRM'))); ?>);"><?php echo $this->escape($file->filename); ?></a>
                        <?php else : ?>
                            <?php echo $this->escape($file->filename); ?>
                        <?php endif; ?>
                        (<?php echo HTMLHelper::_('number.bytes', (int) $file->size); ?>)
                        <?php echo Attachments::isDangerousType($file->filename) ? $this->chip(Text::_('COM_UDDEIM_REPORTS_FILE_BLOCKED'), 'wrong') : ''; ?>
                    </p>
                <?php endforeach; ?>
                <div class="uim-actions">
                    <?php echo $held ? $button($i, 'deliver', 'COM_UDDEIM_REPORTS_DELIVER', 'btn-success', 'check') : ''; ?>
                    <?php echo $status === Reports::STATUS_NEW ? $button($i, 'start', 'COM_UDDEIM_REPORTS_TAKE', $held ? 'btn-secondary' : 'btn-primary') : ''; ?>
                    <?php echo $status !== Reports::STATUS_HANDLED && !$held ? $button($i, 'handle', 'COM_UDDEIM_REPORTS_STATUS_HANDLED', $status === Reports::STATUS_ACTIVE ? 'btn-primary' : 'btn-secondary', 'check') : ''; ?>
                    <?php echo $status !== Reports::STATUS_NEW ? $button($i, 'reopen', 'COM_UDDEIM_REPORTS_REOPEN_SHORT', 'btn-secondary', 'undo') : ''; ?>
                    <?php if (!$held || $messageExists) : ?>
                        <div class="dropdown">
                            <button type="button" class="btn btn-secondary dropdown-toggle uim-delete" data-bs-toggle="dropdown" data-bs-popper-config='{"modifiers":[{"name":"flip","options":{"padding":70}}]}' aria-expanded="false">
                                <span class="icon-trash" aria-hidden="true"></span> <?php echo $this->escape(Text::_('COM_UDDEIM_ADM_MCP_DELETE')); ?></button>
                            <ul class="dropdown-menu">
                                <?php echo $held ? '' : $entry($i, 'removeReport', Text::_('COM_UDDEIM_REPORTS_NOTEREMOVE'), Text::_('COM_UDDEIM_REPORTS_ONLY_REPORT')); ?>
                                <?php if ($messageExists) : ?>
                                    <?php echo $entry($i, 'deleteMessage', Text::_('COM_UDDEIM_REPORTS_NOTEDEL'), $recipients > 1 ? Text::_('COM_UDDEIM_REPORTS_THIS_COPY') : Text::_('COM_UDDEIM_REPORTS_THE_MESSAGE'), 'text-danger'); ?>
                                    <?php if ($recipients > 1) : ?>
                                        <?php echo $entry($i, 'deleteForEveryone', Text::sprintf('COM_UDDEIM_REPORTS_EVERYONE_CONFIRM', $recipients), Text::sprintf('COM_UDDEIM_REPORTS_EVERYONE', $recipients), 'text-danger'); ?>
                                    <?php elseif ((int) $row->cryptmode === 4) : ?>
                                        <li><span class="dropdown-item-text small text-wrap"><?php echo $this->escape(Text::_('COM_UDDEIM_REPORTS_PASSWORD')); ?></span></li>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    <?php if ((int) $row->fromid) : ?>
                        <a class="btn btn-secondary" href="<?php echo Route::_(ReturnUrl::from('index.php?option=com_uddeim&view=usercheck&userid=' . (int) $row->fromid, $here)); ?>"><span class="icon-user" aria-hidden="true"></span> <?php echo $this->escape(Text::_('COM_UDDEIM_REPORTS_VIEW_SENDER')); ?></a>
                    <?php endif; ?>
                    <?php if ($row->changed) : ?>
                        <small><?php echo $this->escape(implode(', ', array_filter([$row->changedname, $this->dateTime($row->changed)]))); ?></small>
                    <?php endif; ?>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
    <?php echo $this->items ? $this->pagination->getListFooter() : ''; ?>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
