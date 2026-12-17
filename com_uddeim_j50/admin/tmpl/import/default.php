<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Moved from the former "Import" tab of the global settings.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Model\ImportModel;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Import\HtmlView $this */
$config = $this->config;

// An import adds messages: POST with a token and a confirmation, never a plain link.
$import = function (int $source, int $batch, string $label, string $class): string {
    return '<form action="' . Route::_('index.php?option=com_uddeim') . '" method="post" class="d-inline"'
        . ' onsubmit="return confirm(' . $this->escape(json_encode(Text::_('COM_UDDEIM_IMPORT_CONFIRM'))) . ');">'
        . '<input type="hidden" name="task" value="import.import">'
        . '<input type="hidden" name="source" value="' . $source . '">'
        . '<input type="hidden" name="batch" value="' . $batch . '">'
        . HTMLHelper::_('form.token')
        . '<button type="submit" class="btn btn-sm ' . $class . '">' . $label . '</button></form>';
};
?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim">
			<tr align="center" valign="middle">
				<td align="left" valign="top">
					<h2><?php echo _UDDEADM_IMPORT_HEADER; ?></h2>
					<?php echo _UDDEADM_IMPORT_HELP; ?>
				</td>
			</tr>
			<tr align="center" valign="middle">				
				<td align="left" valign="top">
<?php
					$pmsfounds = array_keys($this->sources);

					echo "<p>"._UDDEADM_PMSFOUND."</p>";
					echo "<p>";
					foreach ($this->sources as $pmsfound => $allpms) {
						echo $import($pmsfound, 0, _UDDEADM_IMPORT_CAPS, 'btn-primary').' '.$this->escape(uddeIMnamePMS($pmsfound))." (";
						echo $allpms." "._UDDEADM_MESSAGES.") ";

						if ($allpms > ImportModel::BATCH) {
							echo _UDDEADM_IMPORT_PARTIAL." ";
							for ($batch = 1; ($batch - 1) * ImportModel::BATCH < $allpms; $batch++) {
								echo $import($pmsfound, $batch, '['.$batch.']', 'btn-outline-secondary').' ';
							}
						}
						echo "<br />";
					}
					echo "</p>";
					echo "<p>&nbsp;</p>";

					// Detection is read-only. Only a completed import may record import status.
					if (empty($pmsfounds)) {
						echo "<p>"._UDDEADM_PMSNOTFOUND."</p>";
					} elseif ($config->pmsimportdone == 1) {
						echo "<p>"._UDDEADM_ALREADYIMPORTED."</p>";
					}
?>
				</td>
			</tr>
		</table>
