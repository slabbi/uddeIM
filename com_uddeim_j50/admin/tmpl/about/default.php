<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Moved unchanged from the former "About" tab of the global settings.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Administrator\View\About\HtmlView $this */
$versionstring = $this->versionstring;
$configversion = $this->configversion;
$usedlanguage = $this->usedlanguage;
?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm">
			<tr align="center" valign="middle">
				<td align="left" valign="top">
					<h2>uddeIM</h2>
					<?php echo "<p><span style='color: red;'>".($versionstring ?? 'uddeIM')." - config ".($configversion ?? UddeimConfigDefaults::CONFIG_VERSION)."</span></p>\n"; ?>

					<p><b>uddeIM (Instant Messsages)</b><br />
					PMS component for Joomla 5+<br />
					&copy; 2007-2014 Stephan Slabihoud, &copy; 2005-2006 by Benjamin Zweifel<br />
                    <b>version 5</b> (Joomla5):  2024  by joomod.de</p>

					<p>Language file: <?php echo $usedlanguage; ?></p>
					<?php echo "<p>"._UDDEADM_TRANSLATORS_CREDITS."</p>"; ?>

					<p><b>Thanks in advance...</b><br />
					You can use and distribute uddeIM freely, but if you really find it useful, a small donation would be 
					very appreciated. uddeIM is the result of hard work, spending hours developing and testing this component.
					If you feel that you would like to give a donation for your use of uddeIM, or just because you want to 
					support uddeIM for future updates, please make a small donation using the Paypal buttons below.</p>
					
					<p>This version is based on uddeIM 0.5b which has been written by Benjamin Zweifel in 2006.</p>

					<p>uddeIM comes with absolutely no warranty.<br />
					For details, see the license at <a href="http://www.gnu.org/licenses/gpl.txt">www.gnu.org/licenses/gpl.txt</a>.</p>

				</td>
			</tr>
		</table>
