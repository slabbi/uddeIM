<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Moved from the former "Maintenance" tab of the global settings.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Maintenance\HtmlView $this */
$unicodeCount = $this->unicodeCount;
$unicodeStatus = $this->unicodeStatus;

// Maintenance actions change data: POST with a token and a confirmation, never a plain link.
$action = function (string $task, string $label, string $confirm, string $class): string {
    return '<button type="button"'
        . ' onclick="if (confirm(' . $this->escape(json_encode(Text::_($confirm))) . ')) { Joomla.submitform('
        . $this->escape(json_encode($task)) . ', this.form); } return false;"'
        . ' class="btn btn-sm ' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '">' . $label . '</button>';
};
?>
<form action="<?php echo Route::_('index.php?option=com_uddeim'); ?>" method="post" name="adminForm" id="adminForm">
    <input type="hidden" name="task" value="">
    <input type="hidden" name="confirm_unicode" value="1">
    <?php echo HTMLHelper::_('form.token'); ?>
        <table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim">
            <tr align="center" valign="middle">
                <td align="left" valign="top"><strong><?php echo htmlspecialchars(Text::_('COM_UDDEIM_UNICODE_TITLE'), ENT_QUOTES, 'UTF-8'); ?></strong></td>
                <td align="left" valign="top">
                    <p class="<?php echo $unicodeCount === 0 ? 'text-success' : 'text-warning'; ?>"><?php echo htmlspecialchars(Text::_($unicodeStatus), ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php if ($unicodeCount > 0) echo '<p>'.htmlspecialchars(Text::sprintf('COM_UDDEIM_UNICODE_TABLES', $unicodeCount), ENT_QUOTES, 'UTF-8').'</p>'; ?>
                    <?php if ($unicodeCount > 0) : ?>
                        <?php echo $action('maintenance.unicode', htmlspecialchars(Text::_('COM_UDDEIM_UNICODE_CONVERT'), ENT_QUOTES, 'UTF-8'), 'COM_UDDEIM_UNICODE_ONLINE', 'btn-primary'); ?>
                    <?php endif; ?>
                </td>
                <td align="left" valign="top" width="40%"><?php echo htmlspecialchars(Text::_('COM_UDDEIM_UNICODE_HELP'), ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
			<tr align="center" valign="middle">
				<td align="left" valign="top">
					<strong><?php echo _UDDEADM_MAINTENANCE_HEAD; ?></strong>
				</td>
				<td align="left" valign="top">
					<?php
						echo '<a class="btn btn-sm btn-info" href="' . Route::_('index.php?option=com_uddeim&view=maintenance&layout=check') . '">' . _UDDEADM_MAINTENANCE_CHECK . '</a> ';
						echo $action('maintenance.repair', _UDDEADM_MAINTENANCE_TRASH, 'COM_UDDEIM_MAINTENANCE_REPAIR_CONFIRM', 'btn-outline-action');
					?>
				</td>
				<td align="left" valign="top" width="40%">
					<?php echo _UDDEADM_MAINTENANCE_EXP; ?>
				</td>
			</tr>						
			<tr align="center" valign="middle">
				<td align="left" valign="top">
					<strong><?php echo _UDDEADM_MAINTENANCEDEL_HEAD; ?></strong>
				</td>
				<td align="left" valign="top">
					<?php
						echo $action('maintenance.prune', _UDDEADM_MAINTENANCEDEL_ERASE, 'COM_UDDEIM_MAINTENANCE_PRUNE_CONFIRM', 'btn-outline-danger');
					?>
				</td>
				<td align="left" valign="top" width="40%">
					<?php echo _UDDEADM_MAINTENANCEDEL_EXP; ?>
				</td>
			</tr>
			<tr align="center" valign="middle">
				<td align="left" valign="top">
					<strong><?php echo _UDDEADM_FILEMAINTENANCEDEL_HEAD; ?></strong>
				</td>
				<td align="left" valign="top">
					<?php
						echo $action('maintenance.filePrune', _UDDEADM_FILEMAINTENANCEDEL_ERASE, 'COM_UDDEIM_MAINTENANCE_FILEPRUNE_CONFIRM', 'btn-outline-danger');
					?>
				</td>
				<td align="left" valign="top" width="40%">
					<?php echo _UDDEADM_FILEMAINTENANCEDEL_EXP; ?>
				</td>
			</tr>						

			<tr align="center" valign="middle">
				<td align="left" valign="top">
					<strong><?php echo Text::_('COM_UDDEIM_MAINTENANCE_UPDATES_HEAD'); ?></strong>
				</td>
				<td align="left" valign="top">
					<?php
						echo '<a class="btn btn-sm btn-info" href="' . Route::_('index.php?option=com_installer&view=update') . '">' . Text::_('COM_UDDEIM_MAINTENANCE_UPDATES_BUTTON') . '</a>';
					?>
				</td>
				<td align="left" valign="top" width="40%">
					<?php echo Text::_('COM_UDDEIM_MAINTENANCE_UPDATES_EXP'); ?>
				</td>
			</tr>						
			<tr align="center" valign="middle">
				<td align="left" valign="top">
					<strong><?php echo _UDDEADM_STATISTICS_HEAD; ?></strong>
				</td>
				<td align="left" valign="top">
					<?php
						echo "<a class='btn btn-sm btn-secondary' href=".uddeIMredirectIndex()."?option=com_uddeim&view=statistics>"._UDDEADM_STATISTICS_CHECK."</a>";
					?>
				</td>
				<td align="left" valign="top" width="40%">
					<?php echo _UDDEADM_STATISTICS_EXP; ?>
				</td>
			</tr>						
		</table>														
</form>
