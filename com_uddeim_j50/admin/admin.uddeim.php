<?php
// ********************************************************************************************
// @title         udde Instant Messages (uddeIM)
// @description   Instant Messages System for Joomla 5, main admin file
// @author        Stephan Slabihoud, Benjamin Zweifel
// @copyright     © 2007-2024 Stephan Slabihoud, © 2024 v5 joomod.de, © 2006 Benjamin Zweifel
// @license       GNU/GPLv3 http://www.gnu.org/licenses/gpl-3.0.html
//                This program is free software: you may redistribute it and/or modify under the
//                terms of the GNU General Public License as published by the Free Software Foundation,
//                either version 3 of the License, or (at your option) any later version.
//
//                uddeIM is distributed in the hope to be useful but comes with absolutely NO WARRENTY.
//                You should have received a copy of the GNU General Public License along with this program.
//                Use at your own risk. For details, see the license at http://www.gnu.org/licenses/gpl.txt
//                Other licenses may be found in LICENSES folder.
//                Redistributing this file is only allowed when keeping the header unchanged.
// ********************************************************************************************

defined('_JEXEC') or die( 'Direct Access to this location is not allowed.' );

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

require __DIR__.'/admin.bootstrap.php';

uddeIMcompTitle(""._UDDEADM_UDDEIM."");

$task	= uddeIMmosGetParam( $_REQUEST, 'task', 'settings');
$option	= uddeIMmosGetParam( $_REQUEST, 'option', 'com_uddeim');

if ($config->version!=$configversion) {
    echo 'configversion='.$configversion.' ';
	$task='convertconfig';	// its the wrong configuration file, so we have to convert it first
}

if (uddeIMcheckJversion()>=4) {	// Joomla >=2.5
	if (!Factory::getApplication()->getIdentity()->authorise('core.manage', 'com_uddeim')) {
        return Factory::getApplication()->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'warning');
    }
} else {
	$userid = uddeIMgetUserID();
	$my_gid = uddeIMgetGID($userid);
	if (!uddeIMisAdmin($my_gid) && !uddeIMisAdmin2($my_gid, $config)) {
		$mosmsg = _UDDEIM_VIOLATION;
		$redirecturl = uddeIMredirectIndex();
		uddeIMmosRedirect($redirecturl, $mosmsg);
	}
}

// Reading global settings and snapshots requires the same permission as saving them.
if ($task === 'settings' && !Factory::getApplication()->getIdentity()->authorise('core.admin', 'com_uddeim')) {
    Factory::getApplication()->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'warning');
    return;
}

$act	= uddeIMmosGetParam($_REQUEST, 'act', '');
$id		= uddeIMmosGetParam($_REQUEST, 'id', 0);

echo "\n<!-- ".$versionstring." output below -->\n";

uddeIMadminCSS($config, $pathtouser, $pathtoadmin, $pathtosite);


// Unicode database maintenance: inspection on GET, confirmed conversion on POST only.
if ($task === 'unicodemaintenance') {
    $app = Factory::getApplication();
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if ($option !== 'com_uddeim' || $act !== '' || !$app->getIdentity()->authorise('core.admin', 'com_uddeim')) {
        $app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'warning');
        return;
    }
    require_once __DIR__.'/UnicodeSchemaMigration.php';
    $url = uddeIMredirectIndex().'?option=com_uddeim&task=settings';
    $escape = static fn($key) => htmlspecialchars(Text::_($key), ENT_QUOTES, 'UTF-8');
    $db = uddeIMgetDatabase();
    if ($method === 'GET' && $_POST === []) {
        echo '<h2>'.$escape('COM_UDDEIM_UNICODE_TITLE').'</h2>';
        try {
            $plan = UddeimUnicodeSchemaMigration::inspect($db);
            echo '<p>'.$escape($plan ? 'COM_UDDEIM_UNICODE_PENDING' : 'COM_UDDEIM_UNICODE_READY').'</p>';
            if ($plan) {
                echo '<p>'.$escape('COM_UDDEIM_UNICODE_EFFECT').'</p>';
                echo '<p>'.htmlspecialchars(Text::sprintf('COM_UDDEIM_UNICODE_TABLES', count($plan)), ENT_QUOTES, 'UTF-8').'</p>';
                echo '<p class="alert alert-warning">'.$escape('COM_UDDEIM_UNICODE_ONLINE').'</p>';
                echo '<form method="post" action="'.htmlspecialchars(uddeIMredirectIndex(), ENT_QUOTES, 'UTF-8').'">';
                echo '<input type="hidden" name="option" value="com_uddeim"><input type="hidden" name="task" value="unicodemaintenance">';
                echo \Joomla\CMS\HTML\HTMLHelper::_('form.token');
                echo '<button type="submit" name="confirm_unicode" value="1" class="btn btn-primary me-2">'.$escape('COM_UDDEIM_UNICODE_CONVERT').'</button></form>';
            }
        } catch (\Throwable $e) {
            echo '<p class="alert alert-warning">'.$escape('COM_UDDEIM_UNICODE_REVIEW').'</p>';
        }
        return;
    }
    if ($method !== 'POST' || ($_POST['confirm_unicode'] ?? '') !== '1' || !\Joomla\CMS\Session\Session::checkToken('post')) {
        $app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'warning');
        return;
    }
    try {
        if (UddeimUnicodeSchemaMigration::migrateOnline($db)) {
            $app->enqueueMessage(Text::_('COM_UDDEIM_UNICODE_READY'), 'message');
        } else {
            $app->enqueueMessage(Text::_('COM_UDDEIM_UNICODE_BUSY'), 'warning');
        }
    } catch (\Throwable $e) {
        $app->enqueueMessage(Text::_('COM_UDDEIM_UNICODE_STOPPED'), 'warning');
    }
    $app->redirect($url);
    return;
}

// Manual configuration snapshot actions are not exposed in the administrator UI.
if ($task === 'settings' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['backup_action'])) {
    Factory::getApplication()->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_MAINTENANCE_REFUSED'), 'warning');
    return;
}

// Separate archive decision; never move messages as a Save side effect.
if ($task === 'settings' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['archive_decision'])) {
    $app=Factory::getApplication();
    if (!\Joomla\CMS\Session\Session::checkToken('post') || !$app->getIdentity()->authorise('core.admin','com_uddeim') || !$app->getSession()->get('com_uddeim.archive_decision') || $storedContext->allowarchive!==0 || !in_array($_POST['archive_decision'],['leave','inbox'],true)) {
        $app->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_ARCHIVE_REFUSED'),'warning'); return;
    }
    if ($_POST['archive_decision']==='inbox') {
        // Same update as the original archive choice, only after explicit POST confirmation.
        uddeIMgetDatabase()->setQuery('UPDATE #__uddeim SET archived=0 WHERE archived=1')->execute();
    }
    $app->getSession()->set('com_uddeim.archive_decision', false);
    $app->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_ARCHIVE_COMPLETED'),'message');
    $app->redirect(uddeIMredirectIndex().'?option=com_uddeim&task=settings'); return;
}
$method = $_SERVER['REQUEST_METHOD'] ?? '';
// The user settings list, its switches and the autoresponder/autoforward form are native
// (view=usersettings, UsersettingsController, EmnController), and so is the Message Control
// Center (view=mcp, McpController), spam control (view=spamcontrol, SpamcontrolController)
// and the statistics (view=statistics), including their selection-based actions.
// The maintenance check and actions and the PMS import are native too (view=maintenance&layout=check,
// MaintenanceController, ImportController).
// Save and Cancel of the settings are handled by SettingsController (settings.save / settings.cancel).
if (!($task === 'settings' && $method === 'GET')) {
    Factory::getApplication()->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_ACTION_UNAVAILABLE'), 'warning');
    return;
}
require_once $pathtoadmin.'/DatabaseConfigWriter.php';


switch ($task) {

	case "archivetotrash":
		uddeIMarchivetoTrash($option, $task, $act, $config);
		break;	

	default:
		// The settings page is a native view (view=settings).
		Factory::getApplication()->redirect('index.php?option=com_uddeim&view=settings');
		break;
}

function uddeIMarchivetoTrash($option, $task, $act, $config) {
	$database = uddeIMgetDatabase();

	if($act=="inbox") {
		$rightnow=uddetime($config->timezone);
		$sql="UPDATE `#__uddeim` SET archived=0 WHERE archived=1";
		$database->setQuery($sql);
		try {
			$database->execute();
		} catch(Exception $e) {
			throw new Exception("SQL error when attempting to unarchive messages. " . get_class($e));
		}
		$mosmsg = _UDDEADM_ARCHIVETOTRASH_INBOX_DONE;
		$redirecturl = uddeIMredirectIndex()."?option=com_uddeim&view=settings";
		uddeIMmosRedirect($redirecturl, $mosmsg);
	} else {

?>

	  <table cellpadding="4" cellspacing="0" border="0" width="100%">
	  	<tr>
    		<td width="100%" class="sectionname">
			      <h4><?php echo _UDDEADM_SETTINGS; ?></h4>
		    </td>
		</tr>
	  </table>

	  <table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm">
		    <tr align="center" valign="middle">
			    <td align="left" valign="top">
						<?php
						echo "<p><b>"._UDDEADM_ARCHIVETOTRASH_INTRO."</b></p>";
						echo "<p>";
						echo "<a href='".uddeIMredirectIndex()."?option=com_uddeim&task=archivetotrash&act=inbox'>"._UDDEADM_ARCHIVETOTRASH_INBOX_LINK."</a><br />"._UDDEADM_ARCHIVETOTRASH_INBOX_EXP;
						echo "</p>";
						echo "<p>";
						echo "<a href='".uddeIMredirectIndex()."?option=com_uddeim&amp;view=settings'>"._UDDEADM_ARCHIVETOTRASH_LEAVE_LINK."</a><br />"._UDDEADM_ARCHIVETOTRASH_LEAVE_EXP;
						echo "</p>";
						?>
				</td>
			</tr>
	  </table>
<?php			
	}
}

