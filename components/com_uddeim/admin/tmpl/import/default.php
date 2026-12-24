<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Moved from the former "Import" tab of the global settings.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\Model\ImportModel;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Import\HtmlView $this */
$config = $this->config;

// An import adds messages: POST with a token and a confirmation, never a plain link.
$import = function (int $source, int $batch, string $label, string $class): string {
    return '<form action="' . Route::_(ReturnUrl::keep('index.php?option=com_uddeim')) . '" method="post" class="d-inline"'
        . ' onsubmit="return confirm(' . $this->escape(json_encode(Text::_('COM_UDDEIM_IMPORT_CONFIRM'))) . ');">'
        . '<input type="hidden" name="task" value="import.import">'
        . '<input type="hidden" name="source" value="' . $source . '">'
        . '<input type="hidden" name="batch" value="' . $batch . '">'
        . HTMLHelper::_('form.token')
        . '<button type="submit" class="btn btn-sm ' . $class . '">' . $label . '</button></form>';
};
?>
<div class="card">
	<div class="card-body">
		<h2 class="card-title h4"><?php echo Text::_('COM_UDDEIM_ADM_IMPORT_HEADER'); ?></h2>
		<p><?php echo Text::_('COM_UDDEIM_ADM_IMPORT_HELP'); ?></p>
<?php
					$pmsfounds = array_keys($this->sources);

					echo "<p>".Text::_('COM_UDDEIM_ADM_PMSFOUND')."</p>";
					echo "<p>";
					foreach ($this->sources as $pmsfound => $allpms) {
						echo $import($pmsfound, 0, Text::_('COM_UDDEIM_ADM_IMPORT_CAPS'), 'btn-primary').' '.$this->escape($this->names[$pmsfound])." (";
						echo $allpms." ".Text::_('COM_UDDEIM_ADM_MESSAGES').") ";

						if ($allpms > ImportModel::BATCH) {
							echo Text::_('COM_UDDEIM_ADM_IMPORT_PARTIAL')." ";
							for ($batch = 1; ($batch - 1) * ImportModel::BATCH < $allpms; $batch++) {
								echo $import($pmsfound, $batch, '['.$batch.']', 'btn-outline-secondary').' ';
							}
						}
						echo "<br />";
					}
					echo "</p>";

					// Detection is read-only. Only a completed import may record import status.
					if (empty($pmsfounds)) {
						echo "<p>".Text::_('COM_UDDEIM_ADM_PMSNOTFOUND')."</p>";
					} elseif ($config->pmsimportdone == 1) {
						echo "<p>".Text::_('COM_UDDEIM_ADM_ALREADYIMPORTED')."</p>";
					}
?>
	</div>
</div>
