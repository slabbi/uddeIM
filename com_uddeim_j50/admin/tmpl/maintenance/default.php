<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Moved unchanged from the former "Maintenance" tab of the global settings.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Maintenance\HtmlView $this */
$unicodeCount = $this->unicodeCount;
$unicodeStatus = $this->unicodeStatus;
?>
        <table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim">
            <tr align="center" valign="middle">
                <td align="left" valign="top"><strong><?php echo htmlspecialchars(Text::_('COM_UDDEIM_UNICODE_TITLE'), ENT_QUOTES, 'UTF-8'); ?></strong></td>
                <td align="left" valign="top">
                    <p class="<?php echo $unicodeCount === 0 ? 'text-success' : 'text-warning'; ?>"><?php echo htmlspecialchars(Text::_($unicodeStatus), ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php if ($unicodeCount > 0) echo '<p>'.htmlspecialchars(Text::sprintf('COM_UDDEIM_UNICODE_TABLES', $unicodeCount), ENT_QUOTES, 'UTF-8').'</p>'; ?>
                </td>
                <td align="left" valign="top" width="40%"><?php echo htmlspecialchars(Text::_('COM_UDDEIM_UNICODE_HELP'), ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
			<tr align="center" valign="middle">
				<td align="left" valign="top">
					<strong><?php echo _UDDEADM_MAINTENANCE_HEAD; ?></strong>
				</td>
				<td align="left" valign="top">
					<?php
						echo "<a class='btn btn-sm btn-info' href=".uddeIMredirectIndex()."?option=com_uddeim&task=maintenance&act=check>"._UDDEADM_MAINTENANCE_CHECK."</a>&nbsp;";
						echo "<a class='btn btn-sm btn-outline-action' href=".uddeIMredirectIndex()."?option=com_uddeim&task=maintenance&act=trash>"._UDDEADM_MAINTENANCE_TRASH."</a>&nbsp;";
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
						echo "<a class='btn btn-sm btn-outline-danger' href=".uddeIMredirectIndex()."?option=com_uddeim&task=maintenanceprune>"._UDDEADM_MAINTENANCEDEL_ERASE."</a>";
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
						echo "<a class='btn btn-sm btn-outline-danger' href=".uddeIMredirectIndex()."?option=com_uddeim&task=filemaintenanceprune>"._UDDEADM_FILEMAINTENANCEDEL_ERASE."</a>";
					?>
				</td>
				<td align="left" valign="top" width="40%">
					<?php echo _UDDEADM_FILEMAINTENANCEDEL_EXP; ?>
				</td>
			</tr>						
<?php
		if (uddeIMcheckJversion()>15) { //not needed for joomla5
?>
			<tr align="center" valign="middle">
				<td align="left" valign="top">
					<strong><?php echo _UDDEADM_MAINTENANCEFIX_HEAD; ?></strong>
				</td>
				<td align="left" valign="top">
					<?php
						echo "<a class='btn btn-sm btn-info' href=".uddeIMredirectIndex()."?option=com_uddeim&task=maintenancefix&act=check>"._UDDEADM_MAINTENANCE_CHECK."</a>&nbsp;";
						echo "<a class='btn btn-sm btn-outline-action' href=".uddeIMredirectIndex()."?option=com_uddeim&task=maintenancefix&act=fix>"._UDDEADM_MAINTENANCE_FIX."</a>&nbsp;";
					?>
				</td>
				<td align="left" valign="top" width="40%">
					<?php echo _UDDEADM_MAINTENANCEFIX_EXP; ?>
				</td>
			</tr>						
<?php
		}
?>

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
						echo "<a class='btn btn-sm btn-secondary' href=".uddeIMredirectIndex()."?option=com_uddeim&task=showstatistics>"._UDDEADM_STATISTICS_CHECK."</a>";
					?>
				</td>
				<td align="left" valign="top" width="40%">
					<?php echo _UDDEADM_STATISTICS_EXP; ?>
				</td>
			</tr>						
		</table>														
