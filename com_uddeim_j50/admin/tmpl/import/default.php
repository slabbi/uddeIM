<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Moved unchanged from the former "Import" tab of the global settings.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Import\HtmlView $this */
$config = $this->config;
$database = $this->database;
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
					$pmsfounds = uddeIMcheckPMStype();

					echo "<p>"._UDDEADM_PMSFOUND."</p>";
					echo "<p>";
					foreach ($pmsfounds as $pmsfound) {
						$importlink = "<a href=".uddeIMredirectIndex()."?option=com_uddeim&task=importpms&act=".(int)$pmsfound.">"._UDDEADM_IMPORT_CAPS."</a>";
						echo $importlink.": ".uddeIMnamePMS($pmsfound)." (";
						switch($pmsfound) {
							case  1: $sql = "SELECT count(id) FROM `#__pms`"; break;
							case  2: $sql = "SELECT count(id) FROM `#__pms`"; break;
							case  3: $sql = "SELECT count(id) FROM `#__jim`"; break;
							case  4: $sql = "SELECT count(id) FROM `#__abim_data`"; break;
							case  5: $sql = "SELECT count(*) FROM `#__jam` AS m LEFT JOIN `#__jam_receivers` AS r ON r.mid=m.id WHERE draft=0"; break;
							case  6: $sql = "SELECT count(id) FROM `#__mypms`"; break;
							case  7: $sql = "SELECT count(m.id) FROM `#__missus` AS m JOIN `#__missus_receipt` AS r WHERE m.id = r.id AND m.is_draft=0"; break;
							case  8: $sql = "SELECT count(id) FROM `#__primezilla_inbox`"; break;
							case  9: $sql = "SELECT count(id) FROM `#__pms`"; break;
							case 10: $sql = "SELECT count(id) FROM `#__mypms`"; break;
							case 11: $sql = "SELECT count(id) FROM `#__jim`"; break;
							case 12: $sql = "SELECT count(id) FROM `#__pms`"; break;
							case 13: $sql = "SELECT count(*) FROM `#__community_msg_recepient`"; break;
							case 14: $sql = "SELECT count(n) FROM `#__messaging`"; break;
							case 15: $sql = "SELECT count(id) FROM `#__cdpuremessenger`"; break;
						}
						$database->setQuery($sql);
						$allpms=(int)$database->loadResult();
						echo $allpms." "._UDDEADM_MESSAGES.") ";

						$count = 5000;
						if ($allpms>$count) {
							$cnt = 1;
							echo _UDDEADM_IMPORT_PARTIAL." ";
							for ($start = 0; $start < $allpms; $start+=$count) {
								$importlink = "<a href='".uddeIMredirectIndex()."?option=com_uddeim&task=importpms&act=".(int)$pmsfound."&importstart=".(int)$start."&importcount=".(int)$count."'>[".$cnt++."]</a> ";
								echo $importlink;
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
