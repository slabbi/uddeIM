<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Same data as the former legacy page; filters, sorting and pagination are Joomla's.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Mcp\HtmlView $this */
HTMLHelper::_('behavior.multiselect');

$config = $this->config;
$e = static fn ($text): string => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
// "Trashed" is shown under the name, only when it applies.
$trashed = static fn ($value, string $label): string => $value ? '<br><span class="badge bg-secondary">' . $e($label) . '</span>' : '';
// A button for one row: asks for confirmation, selects the row's checkbox and submits the task.
$rowAction = static function (int $i, string $task, string $confirm, string $label, string $class) use ($e): string {
    return '<button type="button" class="btn btn-sm ' . $class . '" onclick="if (confirm(' . $e(json_encode($confirm)) . ')) { Joomla.listItemTask(\'cb' . $i . '\',\'mcp.' . $task . '\'); } return false;">' . $e($label) . '</button>';
};
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
?>
<form action="<?php echo Route::_(ReturnUrl::keep('index.php?option=com_uddeim&view=mcp')); ?>" method="post" name="adminForm" id="adminForm">
    <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>

    <?php if (empty($this->items)) : ?>
        <div class="alert alert-info">
            <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo Text::_('INFO'); ?></span>
            <?php echo Text::_($this->isFiltered() ? 'JGLOBAL_NO_MATCHING_RESULTS' : 'COM_UDDEIM_MCP_EMPTY'); ?>
        </div>
    <?php else : ?>
    <div class="table-responsive position-relative">
    <table class="table table-striped" id="mcpList">
        <caption class="visually-hidden"><?php echo $e($this->pageTitle()); ?></caption>
        <thead>
            <tr>
                <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                <th scope="col" class="w-1 d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?></th>
                <th scope="col"><?php echo $e(Text::_('COM_UDDEIM_ADM_MCP_FROM')); ?></th>
                <th scope="col"><?php echo $e(Text::_('COM_UDDEIM_ADM_MCP_TO')); ?></th>
                <th scope="col" class="d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JDATE', 'a.datum', $listDirn, $listOrder); ?></th>
                <th scope="col"><?php echo $e(Text::_('COM_UDDEIM_ADM_MCP_TEXT')); ?></th>
                <th scope="col" class="w-1"><span class="visually-hidden"><?php echo Text::_('JACTION'); ?></span></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($this->items as $i => $row) :
            $message = $config->showheldtext ? uddeIMgetMessage($row->message, '', $row->cryptmode, $row->crypthash, $config->cryptkey) : '';
            ?>
            <tr>
                <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, (int) $row->id); ?></td>
                <td class="d-none d-md-table-cell"><?php echo (int) $row->id; ?></td>
                <td>
                    <?php if ((int) $row->fromid) : ?>
                        <?php echo $e($row->fromname); ?> <span class="small text-body-secondary">(<?php echo $e($row->fromusername); ?>)</span>
                    <?php else : ?>
                        <span class="badge bg-secondary"><?php echo $e(Text::_('COM_UDDEIM_MCP_PUBLIC')); ?></span>
                        <?php echo $e($row->publicname); ?> <span class="small text-body-secondary">(<?php echo $e($row->publicemail); ?>)</span>
                    <?php endif; ?>
                    <?php echo $trashed($row->trashoutbox, Text::_('COM_UDDEIM_ADM_MCP_TRASHED')); ?>
                </td>
                <td><?php echo $e($row->toname); ?> <span class="small text-body-secondary">(<?php echo $e($row->tousername); ?>)</span><?php echo $trashed($row->trashinbox, Text::_('COM_UDDEIM_ADM_MCP_TRASHED')); ?></td>
                <td class="text-nowrap d-none d-md-table-cell"><?php echo $e(date('Y-m-d H:i:s', (int) $row->datum + (3600 * uddeIMgetUserTZ()))); ?></td>
                <td>
                    <?php if ($config->showheldtext) : ?>
                        <details>
                            <summary><?php echo $e(Text::_('COM_UDDEIM_ADM_MCP_SHOWHIDE')); ?></summary>
                            <div class="mt-2"><?php echo nl2br($e(stripslashes((string) $message))); ?></div>
                        </details>
                    <?php else : ?>
                        <em><?php echo $e(Text::_('COM_UDDEIM_MCP_TEXT_HIDDEN')); ?></em>
                    <?php endif; ?>
                </td>
                <td class="text-nowrap">
                    <?php echo $rowAction($i, 'deliver', Text::_('COM_UDDEIM_ADM_MCP_NOTEDELIVER'), Text::_('COM_UDDEIM_ADM_MCP_DELIVER'), 'btn-success'); ?>
                    <?php echo $rowAction($i, 'delete', Text::_('COM_UDDEIM_ADM_MCP_NOTEDEL'), Text::_('COM_UDDEIM_ADM_MCP_DELETE'), 'btn-danger'); ?>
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
