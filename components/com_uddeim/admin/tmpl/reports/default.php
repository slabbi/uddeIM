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
HTMLHelper::_('behavior.multiselect');
HTMLHelper::_('bootstrap.dropdown');

$e = static fn ($text): string => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
// "Trashed" is shown under the name, only when it applies.
$trashed = static fn ($value, string $label): string => $value ? '<br><span class="badge bg-secondary">' . $e($label) . '</span>' : '';
// An entry of the Actions menu of one row: asks for confirmation when there is a question, selects the row's checkbox and submits the task.
$rowAction = static function (int $i, string $task, string $confirm, string $label, string $class = '') use ($e): string {
    return '<li><button type="button" class="dropdown-item ' . $class . '" onclick="if (' . ($confirm === '' ? 'true' : 'confirm(' . $e(json_encode($confirm)) . ')') . ') { Joomla.listItemTask(\'cb' . $i . '\',\'reports.' . $task . '\'); } return false;">' . $e($label) . '</button></li>';
};
$statusClass = [Reports::STATUS_NEW => 'bg-warning text-dark', Reports::STATUS_ACTIVE => 'bg-info', Reports::STATUS_HANDLED => 'bg-success'];
// The report keeps a copy of the message as HTML made when it was reported; show it as plain text.
// It has no text when the message has a password. Older versions stored an English sentence instead.
$text = static function ($stored) use ($e): string {
    $html  = uddeIMdecodeReport((string) $stored);
    $plain = html_entity_decode(strip_tags(preg_replace('#<br\s*/?>\r?\n?#i', "\n", $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

    $plain = trim($plain);

    return \in_array($plain, ['', 'Cannot display - Message is encrypted.'], true)
        ? '<em>' . $e(Text::_('COM_UDDEIM_REPORTS_UNREADABLE')) . '</em>' : nl2br($e($plain));
};
$date = static fn ($value): string => $value ? date('Y-m-d H:i:s', (int) $value + (3600 * uddeIMgetUserTZ())) : '-';
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
?>
<form action="<?php echo Route::_(ReturnUrl::keep('index.php?option=com_uddeim&view=reports')); ?>" method="post" name="adminForm" id="adminForm">
    <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>

    <?php if (empty($this->items)) : ?>
        <div class="alert alert-info">
            <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo Text::_('INFO'); ?></span>
            <?php echo Text::_($this->isFiltered() ? 'JGLOBAL_NO_MATCHING_RESULTS' : 'COM_UDDEIM_REPORTS_EMPTY'); ?>
        </div>
    <?php else : ?>
    <div class="table-responsive position-relative">
    <table class="table table-striped" id="spamList">
        <caption class="visually-hidden"><?php echo $e($this->pageTitle()); ?></caption>
        <thead>
            <tr>
                <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'JSTATUS', 'a.status', $listDirn, $listOrder); ?></th>
                <th scope="col"><?php echo $e(Text::_('COM_UDDEIM_REPORTS_REASON')); ?></th>
                <th scope="col"><?php echo $e(Text::_('COM_UDDEIM_REPORTS_FROM')); ?></th>
                <th scope="col"><?php echo $e(Text::_('COM_UDDEIM_REPORTS_TO')); ?></th>
                <th scope="col" class="d-none d-xxl-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JDATE', 'a.datum', $listDirn, $listOrder); ?></th>
                <th scope="col" class="d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', Text::_('COM_UDDEIM_REPORTS_REPORTED'), 'a.reported', $listDirn, $listOrder); ?></th>
                <th scope="col"><?php echo $e(Text::_('COM_UDDEIM_REPORTS_TEXT')); ?></th>
                <th scope="col" class="w-1"><span class="visually-hidden"><?php echo Text::_('JACTION'); ?></span></th>
                <th scope="col" class="w-1 d-none d-xxl-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($this->items as $i => $row) :
            $messageExists = !($row->trashoutbox === null && $row->trashinbox === null);
            $status        = isset(Reports::STATUSES[(int) $row->status]) ? (int) $row->status : Reports::STATUS_NEW;
            $files         = $messageExists ? $this->attachments[(int) $row->mid] ?? [] : [];
            $automatic     = $row->reason === Reports::AUTOMATIC;
            // Nobody reported this message, so the setting for held messages applies.
            $hidden        = $automatic && !$this->config->showheldtext;
            $held          = $messageExists && (int) $row->delayed !== 0;
            $recipients    = $this->copies[(int) $row->mid]['recipients'] ?? 0;
            ?>
            <tr>
                <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, (int) $row->id); ?></td>
                <td>
                    <span class="badge <?php echo $statusClass[$status]; ?>"><?php echo $e(Text::_('COM_UDDEIM_REPORTS_STATUS_' . Reports::STATUSES[$status])); ?></span>
                    <?php if ($held) : ?>
                        <br><span class="small text-body-secondary"><?php echo $e(Text::_('COM_UDDEIM_REPORTS_HELD')); ?></span>
                    <?php endif; ?>
                    <?php if ($row->changed) : ?>
                        <br><span class="small text-body-secondary"><?php echo $e($row->changedname); ?><br><?php echo $e($date($row->changed)); ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($automatic) : ?>
                        <?php echo $e(Text::_('COM_UDDEIM_REPORTS_AUTOMATIC')); ?>
                        <?php foreach (MessageFilter::SIGNALS as $signal => $key) : ?>
                            <?php if ((int) $row->signals & $signal) : ?>
                                <br><span class="small text-body-secondary"><?php echo $e(Text::_('COM_UDDEIM_REPORTS_SIGNAL_' . $key)); ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <?php echo (string) $row->reason !== '' ? $e(Reports::reasonText($row->reason)) : '-'; ?>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ((int) $row->fromid === 0) : ?>
                        <span class="badge bg-secondary"><?php echo $e(Text::_('COM_UDDEIM_MCP_PUBLIC')); ?></span>
                        <?php echo $e($row->publicname); ?>
                        <?php if ((string) $row->publicemail !== '') : ?><span class="small text-body-secondary">(<?php echo $e($row->publicemail); ?>)</span><?php endif; ?>
                    <?php elseif ($row->fromusername === null) : ?>
                        <?php echo $e(Text::_('COM_UDDEIM_DELETEDUSER')); ?>
                    <?php else : ?>
                        <?php echo $e($row->fromname); ?> <span class="small text-body-secondary">(<?php echo $e($row->fromusername); ?>)</span>
                    <?php endif; ?>
                    <?php echo $trashed($row->trashoutbox, Text::_('COM_UDDEIM_REPORTS_TRASHED')); ?>
                </td>
                <td><?php echo $e($row->toname); ?> <span class="small text-body-secondary">(<?php echo $e($row->tousername); ?>)</span><?php echo $trashed($row->trashinbox, Text::_('COM_UDDEIM_REPORTS_TRASHED')); ?></td>
                <td class="d-none d-xxl-table-cell"><?php echo $e($date($row->datum)); ?></td>
                <td class="d-none d-md-table-cell"><?php echo $e($date($row->reported)); ?></td>
                <td>
                    <details>
                        <summary><?php echo $e(Text::_('COM_UDDEIM_REPORTS_SHOWHIDE')); ?></summary>
                        <div class="mt-2"><?php echo $hidden ? '<em>' . $e(Text::_('COM_UDDEIM_MCP_TEXT_HIDDEN')) . '</em>' : $text($row->message); ?></div>
                    </details>
                    <?php foreach ($files as $file) : ?>
                        <div class="small text-break mt-1">
                            <span class="icon-paperclip" aria-hidden="true"></span>
                            <?php if (Attachments::isDangerousType($file->filename)) : ?>
                                <?php echo $e($file->filename); ?> <span class="badge bg-danger"><?php echo $e(Text::_('COM_UDDEIM_REPORTS_FILE_BLOCKED')); ?></span>
                            <?php elseif (Reports::isReadable($row->cryptmode) && !$hidden) : ?>
                                <a href="<?php echo Route::_('index.php?option=com_uddeim&task=reports.download&id=' . (int) $file->id . '&' . Session::getFormToken() . '=1'); ?>" onclick="return confirm(<?php echo $e(json_encode(Text::_('COM_UDDEIM_REPORTS_FILE_CONFIRM'))); ?>);"><?php echo $e($file->filename); ?></a>
                            <?php else : ?>
                                <?php echo $e($file->filename); ?>
                            <?php endif; ?>
                            (<?php echo HTMLHelper::_('number.bytes', (int) $file->size); ?>)
                        </div>
                    <?php endforeach; ?>
                </td>
                <td>
                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-secondary dropdown-toggle" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed","modifiers":[{"name":"flip","options":{"padding":70}},{"name":"offset","options":{"offset":[0,2]}}]}' aria-expanded="false">
                            <?php echo Text::_('JTOOLBAR_CHANGE_STATUS'); ?><span class="visually-hidden">: ID <?php echo (int) $row->id; ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php if ($held) : ?>
                                <?php echo $rowAction($i, 'deliver', '', Text::_('COM_UDDEIM_REPORTS_DELIVER')); ?>
                                <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <?php if ($status !== Reports::STATUS_ACTIVE) : ?>
                                <?php echo $rowAction($i, 'start', '', Text::_('COM_UDDEIM_REPORTS_START')); ?>
                            <?php endif; ?>
                            <?php if ($status !== Reports::STATUS_HANDLED && !$held) : ?>
                                <?php echo $rowAction($i, 'handle', '', Text::_('COM_UDDEIM_REPORTS_HANDLE')); ?>
                            <?php endif; ?>
                            <?php if ($status !== Reports::STATUS_NEW) : ?>
                                <?php echo $rowAction($i, 'reopen', '', Text::_('COM_UDDEIM_REPORTS_REOPEN')); ?>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <?php if (!$held) : ?>
                                <?php echo $rowAction($i, 'removeReport', Text::_('COM_UDDEIM_REPORTS_NOTEREMOVE'), Text::_('COM_UDDEIM_TOOLBAR_REMOVEREPORT')); ?>
                            <?php endif; ?>
                            <?php if ($messageExists) : ?>
                                <?php echo $rowAction($i, 'deleteMessage', Text::_('COM_UDDEIM_REPORTS_NOTEDEL'), $recipients > 1 ? Text::_('COM_UDDEIM_REPORTS_THIS_COPY') : Text::_('COM_UDDEIM_TOOLBAR_REMOVESPAM'), 'text-danger'); ?>
                                <?php if ($recipients > 1) : ?>
                                    <?php echo $rowAction($i, 'deleteForEveryone', Text::sprintf('COM_UDDEIM_REPORTS_EVERYONE_CONFIRM', $recipients), Text::sprintf('COM_UDDEIM_REPORTS_EVERYONE', $recipients), 'text-danger'); ?>
                                <?php elseif ((int) $row->cryptmode === 4) : ?>
                                    <li><span class="dropdown-item-text small text-wrap text-body-secondary"><?php echo $e(Text::_('COM_UDDEIM_REPORTS_PASSWORD')); ?></span></li>
                                <?php endif; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                    <?php if (!$messageExists) : ?>
                        <span class="small text-body-secondary"><?php echo $e(Text::_('COM_UDDEIM_REPORTS_MESSAGE_GONE')); ?></span>
                    <?php endif; ?>
                </td>
                <td class="d-none d-xxl-table-cell"><?php echo (int) $row->id; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php echo $this->pagination->getListFooter(); ?>
    <?php endif; ?>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
