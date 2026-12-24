<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Same data as the former legacy page; filters, sorting and pagination are Joomla's.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Spamcontrol\HtmlView $this */
HTMLHelper::_('behavior.multiselect');
HTMLHelper::_('bootstrap.dropdown');

$e = static fn ($text): string => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
// "Trashed" is shown under the name, only when it applies.
$trashed = static fn ($value, string $label): string => $value ? '<br><span class="badge bg-secondary">' . $e($label) . '</span>' : '';
// An entry of the Actions menu of one row: asks for confirmation, selects the row's checkbox and submits the task.
$rowAction = static function (int $i, string $task, string $confirm, string $label, string $class = '') use ($e): string {
    return '<li><button type="button" class="dropdown-item ' . $class . '" onclick="if (confirm(' . $e(json_encode($confirm)) . ')) { Joomla.listItemTask(\'cb' . $i . '\',\'spamcontrol.' . $task . '\'); } return false;">' . $e($label) . '</button></li>';
};
// The report keeps a copy of the message as HTML made when it was reported; show it as plain text.
$text = static function ($stored) use ($e): string {
    $html  = uddeIMdecodeReport((string) $stored);
    $plain = html_entity_decode(strip_tags(preg_replace('#<br\s*/?>\r?\n?#i', "\n", $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

    return nl2br($e(trim($plain)));
};
$date = static fn ($value): string => $value ? date('Y-m-d H:i:s', (int) $value + (3600 * uddeIMgetUserTZ())) : '-';
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
?>
<form action="<?php echo Route::_(ReturnUrl::keep('index.php?option=com_uddeim&view=spamcontrol')); ?>" method="post" name="adminForm" id="adminForm">
    <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>

    <?php if (empty($this->items)) : ?>
        <div class="alert alert-info">
            <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo Text::_('INFO'); ?></span>
            <?php echo Text::_($this->isFiltered() ? 'JGLOBAL_NO_MATCHING_RESULTS' : 'COM_UDDEIM_SPAMCONTROL_EMPTY'); ?>
        </div>
    <?php else : ?>
    <div class="table-responsive position-relative">
    <table class="table table-striped" id="spamList">
        <caption class="visually-hidden"><?php echo $e($this->pageTitle()); ?></caption>
        <thead>
            <tr>
                <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                <th scope="col" class="w-1 d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?></th>
                <th scope="col" class="w-1 d-none d-md-table-cell">MID</th>
                <th scope="col"><?php echo $e(Text::_('COM_UDDEIM_ADM_SPAMCONTROL_FROM')); ?></th>
                <th scope="col"><?php echo $e(Text::_('COM_UDDEIM_ADM_SPAMCONTROL_TO')); ?></th>
                <th scope="col" class="d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JDATE', 'a.datum', $listDirn, $listOrder); ?></th>
                <th scope="col" class="d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', Text::_('COM_UDDEIM_ADM_SPAMCONTROL_REPORTED'), 'a.reported', $listDirn, $listOrder); ?></th>
                <th scope="col"><?php echo $e(Text::_('COM_UDDEIM_ADM_SPAMCONTROL_TEXT')); ?></th>
                <th scope="col" class="w-1"><span class="visually-hidden"><?php echo Text::_('JACTION'); ?></span></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($this->items as $i => $row) :
            $messageExists = !($row->trashoutbox === null && $row->trashinbox === null);
            $recipients    = $this->copies[(int) $row->mid]['recipients'] ?? 0;
            ?>
            <tr>
                <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, (int) $row->id); ?></td>
                <td class="d-none d-md-table-cell"><?php echo (int) $row->id; ?></td>
                <td class="d-none d-md-table-cell"><?php echo (int) $row->mid; ?></td>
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
                    <?php echo $trashed($row->trashoutbox, Text::_('COM_UDDEIM_ADM_SPAMCONTROL_TRASHED')); ?>
                </td>
                <td><?php echo $e($row->toname); ?> <span class="small text-body-secondary">(<?php echo $e($row->tousername); ?>)</span><?php echo $trashed($row->trashinbox, Text::_('COM_UDDEIM_ADM_SPAMCONTROL_TRASHED')); ?></td>
                <td class="text-nowrap d-none d-md-table-cell"><?php echo $e($date($row->datum)); ?></td>
                <td class="text-nowrap d-none d-md-table-cell"><?php echo $e($date($row->reported)); ?></td>
                <td>
                    <details>
                        <summary><?php echo $e(Text::_('COM_UDDEIM_ADM_SPAMCONTROL_SHOWHIDE')); ?></summary>
                        <div class="mt-2"><?php echo $text($row->message); ?></div>
                    </details>
                </td>
                <td>
                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-secondary dropdown-toggle" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed","modifiers":[{"name":"flip","options":{"padding":70}},{"name":"offset","options":{"offset":[0,2]}}]}' aria-expanded="false">
                            <?php echo Text::_('JTOOLBAR_CHANGE_STATUS'); ?><span class="visually-hidden">: ID <?php echo (int) $row->id; ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php echo $rowAction($i, 'removeReport', Text::_('COM_UDDEIM_ADM_SPAMCONTROL_NOTEREMOVE'), Text::_('COM_UDDEIM_TOOLBAR_REMOVEREPORT')); ?>
                            <?php if ($messageExists) : ?>
                                <?php echo $rowAction($i, 'deleteMessage', Text::_('COM_UDDEIM_ADM_SPAMCONTROL_NOTEDEL'), $recipients > 1 ? Text::_('COM_UDDEIM_SPAMCONTROL_THIS_COPY') : Text::_('COM_UDDEIM_TOOLBAR_REMOVESPAM'), 'text-danger'); ?>
                                <?php if ($recipients > 1) : ?>
                                    <?php echo $rowAction($i, 'deleteForEveryone', Text::sprintf('COM_UDDEIM_SPAMCONTROL_EVERYONE_CONFIRM', $recipients), Text::sprintf('COM_UDDEIM_SPAMCONTROL_EVERYONE', $recipients), 'text-danger'); ?>
                                <?php elseif ((int) $row->cryptmode === 4) : ?>
                                    <li><span class="dropdown-item-text small text-wrap text-body-secondary"><?php echo $e(Text::_('COM_UDDEIM_SPAMCONTROL_PASSWORD')); ?></span></li>
                                <?php endif; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                    <?php if (!$messageExists) : ?>
                        <span class="small text-body-secondary"><?php echo $e(Text::_('COM_UDDEIM_SPAMCONTROL_MESSAGE_GONE')); ?></span>
                    <?php endif; ?>
                </td>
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
