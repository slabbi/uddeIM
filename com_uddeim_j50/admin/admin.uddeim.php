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
$uddeid	= uddeIMmosGetParam($_REQUEST, 'uddeid', array());
if (!is_array($uddeid)) {
	$uddeid = array();
}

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
// Keep the original maintenance links, but never run a destructive action on GET.
$pruneActions = [
    'maintenanceprune' => [_UDDEADM_MAINTENANCEDEL_HEAD, _UDDEADM_MAINTENANCEDEL_EXP, _UDDEADM_MAINTENANCEDEL_ERASE, 'uddeIMdoPrune', _UDDEADM_PRUNE_DONE],
    'filemaintenanceprune' => [_UDDEADM_FILEMAINTENANCEDEL_HEAD, _UDDEADM_FILEMAINTENANCEDEL_EXP, _UDDEADM_FILEMAINTENANCEDEL_ERASE, 'uddeIMdoFilePrune', _UDDEADM_FILEPRUNE_DONE],
];
if (is_string($task) && isset($pruneActions[$task])) {
    $app = Factory::getApplication();
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    $token = \Joomla\CMS\Session\Session::getFormToken();
    [$title, $description, $button, $handler, $done] = $pruneActions[$task];
    $valid = $option === 'com_uddeim' && $act === '' && $app->getIdentity()->authorise('core.admin', 'com_uddeim');
    if ($valid && $method === 'GET' && $_POST === []) {
        echo '<h2>'.$title.'</h2><p class="alert alert-warning">'.$description.'</p>';
        echo '<form method="post" action="'.htmlspecialchars(uddeIMredirectIndex(), ENT_QUOTES, 'UTF-8').'">';
        echo '<input type="hidden" name="option" value="com_uddeim"><input type="hidden" name="task" value="'.$task.'">';
        echo \Joomla\CMS\HTML\HTMLHelper::_('form.token');
        echo '<button type="submit" name="confirm_prune" value="1" class="btn btn-danger me-2">'.$button.'</button>';
        echo '<a class="btn btn-secondary" href="'.htmlspecialchars(uddeIMredirectIndex().'?option=com_uddeim&task=settings', ENT_QUOTES, 'UTF-8').'">'.Text::_('JCANCEL').'</a></form>';
        return;
    }
    $allowed = ['option'=>'com_uddeim', 'task'=>$task, 'confirm_prune'=>'1', $token=>'1'];
    if ($valid && $method === 'POST' && count($_POST) === count($allowed) && !array_diff_key($_POST, $allowed)) {
        foreach ($allowed as $name=>$value) if (($_POST[$name] ?? null) !== $value) $valid = false;
        if ($valid && \Joomla\CMS\Session\Session::checkToken('post')) {
            $handler($config);
            $app->enqueueMessage($done, 'message');
            $app->redirect(uddeIMredirectIndex().'?option=com_uddeim&task=settings');
            return;
        }
    }
    $app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'warning');
    return;
}
// Restore the original maintenance and import routes without destructive GET requests.
$legacyAction = ($task === 'maintenance' && $act === 'trash')
    || ($task === 'maintenancefix' && $act === 'fix') || $task === 'importpms';
if ($legacyAction) {
    $app = Factory::getApplication();
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    $request = $method === 'POST' ? $_POST : $_GET;
    $token = \Joomla\CMS\Session\Session::getFormToken();
    $allowed = ['option'=>'com_uddeim', 'task'=>$task, 'act'=>$act];
    $valid = $option === 'com_uddeim' && $app->getIdentity()->authorise('core.admin', 'com_uddeim');
    $start = $count = 0;
    if ($task === 'importpms') {
        $valid = $valid && is_string($act) && preg_match('/^(?:[1-9]|1[0-5])$/D', $act)
            && in_array((int)$act, uddeIMcheckPMStype(), true);
        if (isset($request['importstart']) || isset($request['importcount'])) {
            $from = $request['importstart'] ?? null;
            $size = $request['importcount'] ?? null;
            if (!is_string($from) || !preg_match('/^(0|[1-9][0-9]{0,8})$/D', $from) || $size !== '5000') $valid = false;
            else { $start = (int)$from; $count = (int)$size; $allowed += ['importstart'=>$from,'importcount'=>$size]; }
        }
        $title = _UDDEADM_IMPORT_HEADER;
        $description = _UDDEADM_IMPORT_HELP;
        $button = _UDDEADM_IMPORT_CAPS;
    } elseif ($task === 'maintenancefix') {
        $title = _UDDEADM_MAINTENANCEFIX_HEAD;
        $description = _UDDEADM_MAINTENANCEFIX_EXP;
        $button = _UDDEADM_MAINTENANCE_FIX;
    } else {
        $title = _UDDEADM_MAINTENANCE_HEAD;
        $description = _UDDEADM_MAINTENANCE_EXP;
        $button = _UDDEADM_MAINTENANCE_TRASH;
    }
    if ($method === 'POST') $allowed += ['confirm_legacy'=>'1',$token=>'1'];
    if (count($request) !== count($allowed) || array_diff_key($request, $allowed)) $valid = false;
    foreach ($allowed as $name=>$value) if (($request[$name] ?? null) !== $value) $valid = false;
    if ($valid && $method === 'GET' && $_POST === []) {
        echo '<h2>'.$title.'</h2><p class="alert alert-warning">'.$description.'</p>';
        echo '<form method="post" action="'.htmlspecialchars(uddeIMredirectIndex(), ENT_QUOTES, 'UTF-8').'">';
        foreach ($allowed as $name=>$value) echo '<input type="hidden" name="'.htmlspecialchars($name, ENT_QUOTES, 'UTF-8').'" value="'.htmlspecialchars($value, ENT_QUOTES, 'UTF-8').'">';
        echo \Joomla\CMS\HTML\HTMLHelper::_('form.token');
        echo '<button type="submit" name="confirm_legacy" value="1" class="btn btn-danger me-2">'.$button.'</button>';
        echo '<a class="btn btn-secondary" href="'.htmlspecialchars(uddeIMredirectIndex().'?option=com_uddeim&task=settings', ENT_QUOTES, 'UTF-8').'">'.Text::_('JCANCEL').'</a></form>';
        return;
    }
    if ($valid && $method === 'POST' && \Joomla\CMS\Session\Session::checkToken('post')) {
        if ($task === 'importpms') uddeIMimportPMS($option, $task, $act, $start, $count, $pathtoadmin, $config);
        elseif ($task === 'maintenancefix') uddeIMmaintenanceCheckFix($option, $task, $act, $config);
        else uddeIMmaintenanceCheckTrash($option, $task, $act, $config);
        return;
    }
    $app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'warning');
    return;
}
// Original list filters are read-only; permit only choices actually offered by those forms.
$listTasks = ['usersettings', 'mcp', 'spamcontrol'];
$method = $_SERVER['REQUEST_METHOD'] ?? '';
// Existing row switches submit the same tokenized list form as its filters.
$rowActions = ['status'=>'uddeIMchangeStatus', 'popup'=>'uddeIMchangePopup',
    'public'=>'uddeIMchangePublic', 'locked'=>'uddeIMchangeLocked', 'moderated'=>'uddeIMchangeModerated'];
$rowWrite = $method === 'POST' && $task === 'usersettings' && is_string($act) && isset($rowActions[$act]);
$personalEdit = $method === 'POST' && in_array($task, ['editautoresponder','editautoforward'], true) && $act === '';
$personalSave = $method === 'POST' && in_array($task, ['saveautoresponder','saveautoforward'], true) && $act === '';
$filterPost = $method === 'POST' && (in_array($task, $listTasks, true) || $personalEdit) && ($act === '' || $rowWrite);
if ($filterPost) {
    $rules = ['option'=>['com_uddeim'], 'task'=>[$task], 'act'=>[$rowWrite ? $act : ''], 'id'=>[($rowWrite || $personalEdit) ? ($_POST['id'] ?? '') : ''],
        'boxchecked'=>['0'], 'hidemainmenu'=>['0'], 'f_username'=>array_merge([''],range('a','z')),
        'f_name'=>array_merge([''],range('a','z'))];
    if ($task === 'usersettings' || $personalEdit) {
        $rules += ['f_id'=>['','NULL','NOT NULL'], 'f_status'=>['','0','1','2','10','20']];
        foreach (['f_popup','f_public','f_autor','f_autof','f_locked','f_moderated'] as $name) $rules[$name]=['','0','1'];
    }
    $token = \Joomla\CMS\Session\Session::getFormToken();
    if (!\Joomla\CMS\Session\Session::checkToken('post')) $filterPost=false;
    foreach ($_POST as $name=>$value) {
        if ($name === $token && $value === '1') continue;
        if (in_array($name,['limit','limitstart'],true)) {
            if (!is_string($value) || !preg_match('/^(0|[1-9][0-9]{0,6})$/D',$value)) $filterPost=false;
        } elseif (!isset($rules[$name]) || !is_string($value) || !in_array($value,$rules[$name],true)) $filterPost=false;
    }
    if (($_POST['task']??null)!==$task || ($_POST['option']??null)!=='com_uddeim') $filterPost=false;
}
if ($personalSave) {
    $app = Factory::getApplication();
    $token = \Joomla\CMS\Session\Session::getFormToken();
    $kind = $task === 'saveautoresponder' ? 'autoresponder' : 'autoforward';
    $check = $kind.'check';
    $value = $kind === 'autoresponder' ? 'autorespondertext' : 'autoforwardid';
    $valid = ($_POST['task'] ?? null) === $task && ($_POST['option'] ?? null) === 'com_uddeim'
        && ($_POST['act'] ?? null) === '' && ($_POST[$token] ?? null) === '1'
        && \Joomla\CMS\Session\Session::checkToken('post');
    $rules = ['option'=>'com_uddeim','task'=>$task,'act'=>'','boxchecked'=>'0','hidemainmenu'=>'0',$token=>'1'];
    foreach ($_POST as $name=>$posted) {
        if (!is_string($posted)) { $valid = false; continue; }
        if ($name === 'id' || $name === $value) continue;
        if ($name === $check) { if ($posted !== '1') $valid = false; continue; }
        if (!isset($rules[$name]) || $rules[$name] !== $posted) $valid = false;
    }
    if (isset($_POST[$check])) {
        $posted = $_POST[$value] ?? null;
        if (!is_string($posted)) $valid = false;
        elseif ($kind === 'autoresponder' && !preg_match('//u', $posted)) $valid = false;
        elseif ($kind === 'autoforward') {
            if (!preg_match('/^[1-9][0-9]{0,9}$/D', $posted) || (float)$posted > 4294967295) $valid = false;
            elseif ((int)uddeIMgetDatabase()->setQuery('SELECT COUNT(*) FROM #__users WHERE block=0 AND id='.(int)$posted)->loadResult() !== 1) $valid = false;
        }
    }
    if (!$valid) {
        $app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'warning');
        return;
    }
}
if ($rowWrite || $personalEdit || $personalSave) {
    $app = Factory::getApplication();
    $rowId = $_POST['id'] ?? null;
    if ((!$personalSave && !$filterPost) || $option !== 'com_uddeim' || ($_POST['act'] ?? null) !== $act
        || !$app->getIdentity()->authorise('core.admin', 'com_uddeim')
        || !is_string($rowId) || !preg_match('/^[1-9][0-9]{0,9}$/D', $rowId) || (float)$rowId > 4294967295) {
        $app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'warning');
        return;
    }
    $db = uddeIMgetDatabase();
    if ((int)$db->setQuery('SELECT COUNT(*) FROM #__uddeim_emn AS e INNER JOIN #__users AS u ON u.id=e.userid WHERE e.id='.(int)$rowId)->loadResult() !== 1) {
        $app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'warning');
        return;
    }
    if ($rowWrite) {
        // Reuse the original change handler; redirect so refresh does not toggle again.
        $rowActions[$act]($option, $task, (int)$rowId, $config);
        $app->redirect(uddeIMredirectIndex().'?option=com_uddeim&task=usersettings');
        return;
    }
}
$readOnlyTasks = ['usersettings', 'mcp', 'spamcontrol', 'showstatistics', 'versioncheck'];
$readOnlyTask = in_array($task, $readOnlyTasks, true) && $act === '' && (($method === 'GET' && $_POST === []) || $filterPost)
    && Factory::getApplication()->getIdentity()->authorise('core.admin', 'com_uddeim');
$maintenanceCheck = in_array($task,['maintenance','maintenancefix'],true) && $act === 'check' && $_POST === []
    && Factory::getApplication()->getIdentity()->authorise('core.admin', 'com_uddeim');
// Reuse original selection-based toolbar handlers after protected form validation.
// Each action is restricted to the same record type shown by its original list.
$selectedTables = [
    'usersettingsnew' => ['#__users', ''],
    'usersettingsremove' => ['#__users', ''],
    'usermessagesremove' => ['#__users', ''],
    'messagedeliver' => ['#__uddeim', ' AND `delayed`<>0'],
    'messageremove' => ['#__uddeim', ' AND `delayed`<>0'],
    'reportremove' => ['#__uddeim_spam', ''],
    'spamremove' => ['#__uddeim_spam', ''],
];
$selectedWrite = isset($selectedTables[$task]);
if ($selectedWrite) {
    $app = Factory::getApplication();
    $ids = $_POST['uddeid'] ?? null;
    if ($method !== 'POST' || ($_POST['task'] ?? null) !== $task
        || ($_POST['option'] ?? null) !== 'com_uddeim' || $option !== 'com_uddeim' || $act !== ''
        || !$app->getIdentity()->authorise('core.admin', 'com_uddeim')
        || !\Joomla\CMS\Session\Session::checkToken('post')
        || !is_array($ids) || !$ids) {
        $app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'warning');
        return;
    }
    foreach ($ids as $selectedId) {
        if (!is_string($selectedId) || !preg_match('/^[1-9][0-9]{0,9}$/D', $selectedId)
            || (float)$selectedId > 4294967295) {
            $app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'warning');
            return;
        }
        $db = uddeIMgetDatabase();
        [$table, $condition] = $selectedTables[$task];
        if (!(int)$db->setQuery('SELECT COUNT(*) FROM '.$db->quoteName($table).' WHERE id='.(int)$selectedId.$condition)->loadResult()) {
            $app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'warning');
            return;
        }
    }
    $uddeid = array_values(array_unique($ids));
}
// Save and Cancel of the settings are handled by SettingsController (settings.save / settings.cancel).
if (!(($task === 'settings' && $method === 'GET') || $readOnlyTask || ($maintenanceCheck && $method === 'GET') || $selectedWrite || $personalEdit || $personalSave)) {
    Factory::getApplication()->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_ACTION_UNAVAILABLE'), 'warning');
    return;
}
require_once $pathtoadmin.'/DatabaseConfigWriter.php';


switch ($task) {
	// Report Control Center
	case "spamcontrol":
		uddeIMshowSpamControl($option, $task, $act, $config);
		break;
	case "reportremove":
	case "spamremove":
		uddeIMremoveReportSPAM($option, $task, $uddeid, $config);
		break;

	// Message Control Center
	case "mcp":
		uddeIMshowMCP($option, $task, $act, $config);
		break;
	case "messageremove":
	case "messagedeliver":
		uddeIMremoveMessage($option, $task, $uddeid, $config);
		break;

	// User settings
	case "usermessagesremove":
		uddeIMusermessagesremove($option, $task, $uddeid, $config);
		break;
	case "usersettingsremove":
	case "usersettingsnew":
		uddeIMdolistEMN($option, $task, $uddeid, $config);
		break;
	case "editautoresponder":
		uddeIMeditAutoresponder($option, $task, $act, $config);
		break;
	case "saveautoresponder":
		uddeIMsaveAutoresponder($option, $task, $act, $config);
		break;
	case "editautoforward":
		uddeIMeditAutoforward($option, $task, $act, $config);
		break;
	case "saveautoforward":
		uddeIMsaveAutoforward($option, $task, $act, $config);
		break;
	case "usersettings":
		uddeIMshowUsersettings($option, $task, $act, $config);
		break;

	case "archivetotrash":
		uddeIMarchivetoTrash($option, $task, $act, $config);
		break;	

	case "maintenance":
		uddeIMmaintenanceCheckTrash($option, $task, $act, $config);		// act=trash/check
		break;	

	case "maintenancefix":
		uddeIMmaintenanceCheckFix($option, $task, $act, $config);		// act=fix/check
		break;	

	case "maintenanceprune":
		uddeIMmaintenancePrune($option, $task, $config);
		break;

	case "filemaintenanceprune":
		uddeIMfileMaintenancePrune($option, $task, $config);
		break;

	case "versioncheck":
		uddeIMversioncheck($option, $task, $checkversion, $checkhotfix);
		break;

	case "showstatistics":
		uddeIMshowstatistics($option, $task, $config);
		break;

	default:
		// The settings page is a native view (view=settings).
		Factory::getApplication()->redirect('index.php?option=com_uddeim&view=settings');
		break;
}

function uddeIMimportPMS($option, $task, $act, $start, $count, $pathtoadmin, $config) {
	$database = uddeIMgetDatabase();
	$act = (int)$act;
	$mypmstypes = uddeIMcheckPMStype();

	$mypmstype = 0;
	if ( in_array($act, $mypmstypes) ) {
		echo _UDDEADM_IMPORTING;
		$mypmstype = $act;
	}

	$limit = "";
	if ($count>0) {
		$limit = " LIMIT ".$start.",".$count;
	}
	
// **************************************************************************************************
	if ($mypmstype==1) {     // import myPMS II 2.x

		$sql="SELECT id, whofrom, username AS whoto, date, time, message, subject, readstate FROM `#__pms`".$limit;
		$database->setQuery($sql);
		$allpms=$database->loadObjectList();
		foreach($allpms as $thepms) {
			// convert the usernames saved in the PMS messages to user IDs
			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whofrom);
			$database->setQuery($sql);
			$fromid=$database->loadResult();
		
			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whoto);
			$database->setQuery($sql);
			$toid=$database->loadResult();
		
			// merge the PMS fields date and time into one single unix timestamp
			$totaldate=$thepms->date." ".$thepms->time;
			$unixdate=strtotime($totaldate);
		
			if ($thepms->subject)
				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
			else
				$pmessage=$thepms->message;

			$pmessage = uddeIMfixImport($pmessage);

			$toread=$thepms->readstate;
		
			if($fromid && $toid && $pmessage) {
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.")";
				$database->setQuery( $sql );
				$database->execute();
			}
		}

	} elseif ($mypmstype==2) {     // import myPMS Enhanced 2.x

		$sql="SELECT id, sender_id, recip_id, date, time, message, subject, readstate, inbox, sent_items FROM `#__pms`".$limit;
		$database->setQuery($sql);
		$allpms=$database->loadObjectList();
		foreach($allpms as $thepms) {
			$fromid=$thepms->sender_id;
			$toid  =$thepms->recip_id;
		
			// merge the PMS fields date and time into one single unix timestamp
			$totaldate=$thepms->date." ".$thepms->time;
			$unixdate=strtotime($totaldate);
		
			if ($thepms->subject)
				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
			else
				$pmessage=$thepms->message;
			$pmessage=str_replace("<br />", "", $pmessage);
			$pmessage=str_replace("<br/>", "", $pmessage);
			$pmessage=str_replace("<br>", "", $pmessage);	
			$pmessage=stripslashes($pmessage);
			$pmessage=addslashes($pmessage);	
			$pmessage=strip_tags($pmessage);
	
			$toread=$thepms->readstate;
			$totrash=0;
			$totrashoutbox=0;
			if ($thepms->inbox<0)
				$totrash=1;
			if ($thepms->sent_items<0)
				$totrashoutbox=1;

			$totrashdate="NULL";
			if ($totrash) {
				$totrashdate=uddetime($config->timezone);
			}
			$totrashdateoutbox="NULL";
			if ($totrashoutbox) {
				$totrashdateoutbox=uddetime($config->timezone);
			}

			if($fromid && $toid && $pmessage) {
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrash, totrashdate, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrash.", ".$totrashdate.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
				$database->setQuery( $sql );
				$database->execute();
			}
		}

	} elseif ($mypmstype==3) {    // import jim 1.x

		$sql="SELECT id, whofrom, username AS whoto, date, message, subject, outbox, readstate FROM `#__jim`".$limit;
		$database->setQuery($sql);
		$allpms=$database->loadObjectList();
		foreach($allpms as $thepms) {
			// convert the usernames saved in the PMS messages to user IDs
			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whofrom);
			$database->setQuery($sql);
			$fromid=$database->loadResult();
		
			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whoto);
			$database->setQuery($sql);
			$toid=$database->loadResult();
		
			// jim stores date and time in one field
			$totaldate=$thepms->date;
			$unixdate=strtotime($totaldate);
		
			if ($thepms->subject)
				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
			else
				$pmessage=$thepms->message;

			$pmessage = uddeIMfixImport($pmessage);

			$toread=$thepms->readstate;
		
			$totrashoutbox=0;
			if (!$thepms->outbox)
				$totrashoutbox=1;

			$totrashdateoutbox="NULL";
			if ($totrashoutbox)
				$totrashdateoutbox=uddetime($config->timezone);

			if($fromid && $toid && $pmessage) {
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
				$database->setQuery( $sql );
				$database->execute();
			}
		}

	} elseif ($mypmstype==4) {      // import Archaic Binary Private Messages 1.x

		$sql="SELECT id, sender AS whofrom, usern AS whoto, created, title, text, opened FROM `#__abim_data`".$limit;
		$database->setQuery($sql);
		$allpms=$database->loadObjectList();
		foreach($allpms as $thepms) {
			// convert the usernames saved in the PMS messages to user IDs
			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whofrom);
			$database->setQuery($sql);
			$fromid=$database->loadResult();
		
			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whoto);
			$database->setQuery($sql);
			$toid=$database->loadResult();
		
			$totaldate=$thepms->created;
			$unixdate=strtotime($totaldate);
		
			if ($thepms->title)
				$pmessage="[b]".$thepms->title."[/b]\n\n".$thepms->text;
			else
				$pmessage=$thepms->message;

			$pmessage = uddeIMfixImport($pmessage);

			$toread=$thepms->opened;
		
			if($fromid && $toid && $pmessage) {
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.")";
				$database->setQuery( $sql );
				$database->execute();
			}
		}

	} elseif ($mypmstype==5) {   // import JAM

		// Do not import drafts, but note that one message may have many receivers - improved code by Matias Griese <matias@kunena.com>
		$sql="SELECT m.id, m.sid, m.outbox, m.subject, m.message, m.datetime, m.system, r.rid, r.state, r.inbox FROM `#__jam` AS m LEFT JOIN `#__jam_receivers` AS r ON r.mid=m.id WHERE draft=0".$limit;
		$database->setQuery($sql);
		$allpms=$database->loadObjectList();
		foreach($allpms as $thepms) { 

			$toid	= $thepms->rid;
			$fromid	= $thepms->sid;
			
			$archived = 0;
			$totrash = 0;
			if ($thepms->inbox==-2) {
				$archived = 1;
				$totrash = 1;
			} elseif ($thepms->inbox==2) {
				$archived = 1;
				$totrash = 0;
			} elseif ($thepms->inbox==-1) {
				$archived = 0;
				$totrash = 1;
			}

			$totrashdate = "NULL";
			if ($totrash) {
				$totrashdate=uddetime($config->timezone);
			}
		
            $totrashoutbox = 0;
            if ($thepms->outbox<0) {
                $totrashoutbox = 1;
            }
            $totrashdateoutbox = "NULL";
			if ($totrashoutbox) {
				$totrashdateoutbox=uddetime($config->timezone);
			}

			$totaldate=$thepms->datetime;
			$unixdate=strtotime($totaldate);
		
			if ($thepms->subject)
				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
			else
				$pmessage=$thepms->message;

			$pmessage = uddeIMfixImport($pmessage);
			$toread=$thepms->state; 

			$disablereply=0;
			$systemflag=0;
			if ($thepms->system) {
				$disablereply=1;
				$systemflag=1;
			}

			if($fromid && $toid && $pmessage) {
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, systemflag, disablereply, archived, totrash, totrashdate, totrashoutbox, totrashdateoutbox) VALUES (".
						(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$systemflag.", ".(int)$disablereply.", ".(int)$archived.", ".(int)$totrash.", ".$totrashdate.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
				$database->setQuery( $sql );
				$database->execute();
			}
		}

	} elseif ($mypmstype==6) {     // import Clexus 2.0

		$sql="SELECT id, whofrom, userid AS whoto, time, message, subject, readstate FROM `#__mypms`".$limit;
		$database->setQuery($sql);
		$allpms=$database->loadObjectList();
		foreach($allpms as $thepms) {
			$fromid=$thepms->whofrom;
			$toid  =$thepms->whoto;

			// merge the PMS fields date and time into one single unix timestamp
			$totaldate=$thepms->time;
			$unixdate=strtotime($totaldate);
		
			if ($thepms->subject)
				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
			else
				$pmessage=$thepms->message;

			$pmessage = uddeIMfixImport($pmessage);

			$toread=$thepms->readstate;

			if($fromid && $toid && $pmessage) {
				if ($fromid==$toid) {
					$trashoffset=((float)$config->TrashLifespan)*86400;
					$deletetime=uddetime($config->timezone)-$trashoffset;
					$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", 1, ".$deletetime.")";
				} else {
					$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.")";
				}
				$database->setQuery( $sql );
				$database->execute();
			}
		}

	} elseif ($mypmstype==7) {     // import Missus 1.x

		$sql = "SELECT m.id, subject, message, senderid, sendername, sendermail, datesended, "
				."receptorid, broadcast, replied, forwarded, rptr_rstate AS readstate, rptr_tstate AS totrash, sdr_tstate AS totrashoutbox "
				."FROM `#__missus` AS m JOIN `#__missus_receipt` AS r "
				."WHERE m.id = r.id AND m.is_draft=0".$limit;
		$database->setQuery($sql);
		$allpms=$database->loadObjectList();
		foreach($allpms as $thepms) {
			$fromid=$thepms->senderid;
			$toid  =$thepms->receptorid;
		
			$totaldate=$thepms->datesended;
			$unixdate=strtotime($totaldate);
		
			if ($thepms->subject)
				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
			else
				$pmessage=$thepms->message;

			$pmessage = uddeIMfixImport($pmessage);
	
			$toread=$thepms->readstate;
			$totrash=$thepms->totrash;
			$totrashoutbox=$thepms->totrashoutbox;

			$totrashdate="NULL";
			if ($totrash) {
				$totrashdate=uddetime($config->timezone);
			}
			$totrashdateoutbox="NULL";
			if ($totrashoutbox) {
				$totrashdateoutbox=uddetime($config->timezone);
			}

			if($fromid && $toid && $pmessage) {
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrash, totrashdate, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrash.", ".$totrashdate.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
				$database->setQuery( $sql );
				$database->execute();
			}
		}

	} elseif ($mypmstype==8) {    // import Primezilla 1.0

		$sql="SELECT id, userid, userid_from, msg_date, msg_time, subject, message, flag_read, flag_deleted FROM `#__primezilla_inbox`".$limit;
		$database->setQuery($sql);
		$allpms=$database->loadObjectList();
		foreach($allpms as $thepms) {
			$fromid=$thepms->userid_from;
			$toid  =$thepms->userid;
		
			// merge the PMS fields date and time into one single unix timestamp
			$totaldate=$thepms->msg_date." ".$thepms->msg_time;
			$unixdate=strtotime($totaldate);
		
			if ($thepms->subject)
				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
			else
				$pmessage=$thepms->message;

			$pmessage = uddeIMfixImport($pmessage);
	
			$toread=$thepms->flag_read;
			$totrash=0;
			if ($thepms->flag_deleted)
				$totrash=1;
			$totrashoutbox=1;

			$totrashdate="NULL";
			if ($totrash) {
				$totrashdate=uddetime($config->timezone);
			}
			$totrashdateoutbox="NULL";
			if ($totrashoutbox) {
				$totrashdateoutbox=uddetime($config->timezone);
			}

			if($fromid && $toid && $pmessage) {
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrash, totrashdate, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrash.", ".$totrashdate.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
				$database->setQuery( $sql );
				$database->execute();
			}
		}

	} elseif ($mypmstype==9) {    // import myPMS OS 2.x

		$sql="SELECT id, whofrom, username AS whoto, date, message, subject, readstate FROM `#__pms`".$limit;
		$database->setQuery($sql);
		$allpms=$database->loadObjectList();
		foreach($allpms as $thepms) {
			// convert the usernames saved in the PMS messages to user IDs
			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whofrom);
			$database->setQuery($sql);
			$fromid=$database->loadResult();
		
			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whoto);
			$database->setQuery($sql);
			$toid=$database->loadResult();
		
			$totaldate=$thepms->date;
			$unixdate=strtotime($totaldate);
		
			if ($thepms->subject)
				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
			else
				$pmessage=$thepms->message;

			$pmessage = uddeIMfixImport($pmessage);

			$toread=$thepms->readstate;
		
			if($fromid && $toid && $pmessage) {
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.")";
				$database->setQuery( $sql );
				$database->execute();
			}
		}

	} elseif ($mypmstype==10) {   // import myPMS Pro 1.x

		$sql="SELECT id, whofrom, username AS whoto, time, message, subject, readstate FROM `#__mypms`".$limit;
		$database->setQuery($sql);
		$allpms=$database->loadObjectList();
		foreach($allpms as $thepms) {
			// convert the usernames saved in the PMS messages to user IDs
			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whofrom);
			$database->setQuery($sql);
			$fromid=$database->loadResult();
		
			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whoto);
			$database->setQuery($sql);
			$toid=$database->loadResult();
		
			$totaldate=$thepms->time;
			$unixdate=strtotime($totaldate);
		
			if ($thepms->subject)
				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
			else
				$pmessage=$thepms->message;

			$pmessage = uddeIMfixImport($pmessage);

			$toread=$thepms->readstate;

			$totrash=0;
			if ($toread==2) {
				$totrash=1;
				$toread=1;
			}
			$totrashdate="NULL";
			if ($totrash)
				$totrashdate=uddetime($config->timezone);

			if($fromid && $toid && $pmessage) {
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrash, totrashdate) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrash.", ".$totrashdate.")";
				$database->setQuery( $sql );
				$database->execute();
			}
		}

	} elseif ($mypmstype==11) {    // import jim reloaded 1.x

		$sql="SELECT id, whofrom, username AS whoto, date, message, subject, inbox, outbox, readstate FROM `#__jim`".$limit;
		$database->setQuery($sql);
		$allpms=$database->loadObjectList();
		foreach($allpms as $thepms) {
			// convert the usernames saved in the PMS messages to user IDs
			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whofrom);
			$database->setQuery($sql);
			$fromid=$database->loadResult();
		
			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whoto);
			$database->setQuery($sql);
			$toid=$database->loadResult();
		
			// jim stores date and time in one field
			$totaldate=$thepms->date;
			$unixdate=strtotime($totaldate);
		
			if ($thepms->subject)
				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
			else
				$pmessage=$thepms->message;

			$pmessage = uddeIMfixImport($pmessage);

			$toread=$thepms->readstate;
		
			$totrash=0;
			if (!$thepms->inbox)
				$totrash=1;

			$totrashoutbox=0;
			if (!$thepms->outbox)
				$totrashoutbox=1;

			$totrashdate="NULL";
			if ($totrash)
				$totrashdate=uddetime($config->timezone);
			$totrashdateoutbox="NULL";
			if ($totrashoutbox)
				$totrashdateoutbox=uddetime($config->timezone);

			if($fromid && $toid && $pmessage) {
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrash, totrashdate, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrash.", ".$totrashdate.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
				$database->setQuery( $sql );
				$database->execute();
			}
		}

	} elseif ($mypmstype==12) {   // import myPMS Enhanced 1.x

		$sql="SELECT id, whofrom, username AS whoto, date, time, message, subject, readstate, inbox, sent_items FROM `#__pms`".$limit;
		$database->setQuery($sql);
		$allpms=$database->loadObjectList();
		foreach($allpms as $thepms) {
			// convert the usernames saved in the PMS messages to user IDs
			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whofrom);
			$database->setQuery($sql);
			$fromid=$database->loadResult();

			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whoto);
			$database->setQuery($sql);
			$toid=$database->loadResult();

			// merge the PMS fields date and time into one single unix timestamp
			$totaldate=$thepms->date." ".$thepms->time;
			$unixdate=strtotime($totaldate);
		
			if ($thepms->subject)
				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
			else
				$pmessage=$thepms->message;

			$pmessage = uddeIMfixImport($pmessage);
	
			$toread=$thepms->readstate;

			$totrash=0;
			$totrashoutbox=0;
			if ($thepms->inbox<0)
				$totrash=1;
			if ($thepms->sent_items<0)
				$totrashoutbox=1;

			$totrashdate="NULL";
			if ($totrash) {
				$totrashdate=uddetime($config->timezone);
			}
			$totrashdateoutbox="NULL";
			if ($totrashoutbox) {
				$totrashdateoutbox=uddetime($config->timezone);
			}

			if($fromid && $toid && $pmessage) {
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrash, totrashdate, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrash.", ".$totrashdate.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
				$database->setQuery( $sql );
				$database->execute();
			}
		}

	} elseif ($mypmstype==13) {    // import JomSocial 1.x

		$sql = "SELECT m.posted_on AS thedatetime, m.subject, m.body, r.msg_from AS fromid, r.to AS toid, "
				."r.is_read AS readstate, r.deleted AS deletestate, m.deleted AS deletestateoutbox "
				."FROM `#__community_msg` AS m JOIN `#__community_msg_recepient` AS r "
				."WHERE m.id=r.msg_id".$limit;
		$database->setQuery($sql);
		$allpms=$database->loadObjectList();
		foreach($allpms as $thepms) {
			$fromid = $thepms->fromid;
			$toid   = $thepms->toid;

			// convert into unix timestamp
			$totaldate = $thepms->thedatetime;
			$unixdate=strtotime($totaldate);
		
			if ($thepms->subject)
				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->body;
			else
				$pmessage=$thepms->body;

			$pmessage = uddeIMfixImport($pmessage);
	
			$toread = $thepms->readstate;

			$totrash=0;
			$totrashoutbox=0;
			if ($thepms->deletestate==1)
				$totrash=1;
			if ($thepms->deletestateoutbox==1)
				$totrashoutbox=1;

			$totrashdate="NULL";
			if ($totrash)
				$totrashdate=uddetime($config->timezone);

			$totrashdateoutbox="NULL";
			if ($totrashoutbox)
				$totrashdateoutbox=uddetime($config->timezone);

			if($fromid && $toid && $pmessage) {
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrash, totrashdate, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrash.", ".$totrashdate.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
				$database->setQuery( $sql );
				$database->execute();
			}
		}

	} elseif ($mypmstype==14) {   // import Messaging 1.x

		$sql = "SELECT date AS thedatetime, subject, message AS body, idFrom AS fromid, idTo AS toid, "
				."seen AS readstate FROM `#__messaging`".$limit;
		$database->setQuery($sql);
		$allpms=$database->loadObjectList();
		foreach($allpms as $thepms) {
			$fromid = $thepms->fromid;
			$toid   = $thepms->toid;

			// convert into unix timestamp
			$totaldate = $thepms->thedatetime;
			$unixdate=strtotime($totaldate);
		
			if ($thepms->subject)
				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->body;
			else
				$pmessage=$thepms->body;

			$pmessage = uddeIMfixImport($pmessage);
	
			$toread = $thepms->readstate;

			$totrash=0;
			$totrashoutbox=0;
			$totrashdate="NULL";
			$totrashdateoutbox="NULL";

			if($fromid && $toid && $pmessage) {
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrash, totrashdate, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrash.", ".$totrashdate.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
				$database->setQuery( $sql );
				$database->execute();
			}
		}

	} elseif ($mypmstype==15) {    // import CD Pure Messenger 1.x

		$sql = "SELECT from_created AS thedatetime, message AS body, from_id AS fromid, to_id AS toid, "
				."to_read AS readstate, from_deleted, to_deleted FROM `#__cdpuremessenger`".$limit;
		$database->setQuery($sql);
		$allpms=$database->loadObjectList();
		foreach($allpms as $thepms) {
			$fromid = $thepms->fromid;
			$toid   = $thepms->toid;

			// convert into unix timestamp
			$totaldate = $thepms->thedatetime;
			$unixdate=strtotime($totaldate);
		
			$pmessage=$thepms->body;
			$pmessage = uddeIMfixImport($pmessage);
	
			$toread = $thepms->readstate;

			$totrash=0;
			$totrashoutbox=0;
			if ($thepms->to_deleted==1)
				$totrash=1;
			if ($thepms->from_deleted==1)
				$totrashoutbox=1;

			$totrashdate="NULL";
			if ($totrash)
				$totrashdate=uddetime($config->timezone);

			$totrashdateoutbox="NULL";
			if ($totrashoutbox)
				$totrashdateoutbox=uddetime($config->timezone);

			if($fromid && $toid && $pmessage) {
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrash, totrashdate, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrash.", ".$totrashdate.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
				$database->setQuery( $sql );
				$database->execute();
			}
		}
	}

/*********************************************************************************/
// Persist only the import completion flag, not the normalized runtime configuration.
	require_once $pathtoadmin.'/DatabaseConfigMaintenance.php';
	(new DatabaseConfigMaintenance($database, new DatabaseConfigReader($database, $config)))->markImportCompleted();
	$config->pmsimportdone=1;

	echo "<p>&nbsp;</p><p><span style='color: red;'>";
	if ($count>0) {
		echo _UDDEADM_PARTIALIMPORTDONE;
	} else {
		echo _UDDEADM_IMPORTDONE;
	}
	echo "</span></p><p>&nbsp;</p>";
	echo "<p><a href=".uddeIMredirectIndex()."?option=com_uddeim>"._UDDEADM_CONTINUE."</a></p>";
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
		$redirecturl = uddeIMredirectIndex()."?option=com_uddeim";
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
						echo "<a href='".uddeIMredirectIndex()."?option=com_uddeim'>"._UDDEADM_ARCHIVETOTRASH_LEAVE_LINK."</a><br />"._UDDEADM_ARCHIVETOTRASH_LEAVE_EXP;
						echo "</p>";
						?>
				</td>
			</tr>
	  </table>
<?php			
	}
}

function uddeIMmaintenanceCheckTrash($option, $task, $act, $config) {
	$database = uddeIMgetDatabase();
	$jobtodo=0;
	if ($act=="check") {
		echo _UDDEADM_MAINTENANCE_MC1;
		echo "<br />";
		echo _UDDEADM_MAINTENANCE_MC2;
		echo _UDDEADM_MAINTENANCE_MC3;
		echo _UDDEADM_MAINTENANCE_MC4;
		echo _UDDEADM_MAINTENANCE_MC5;
		echo _UDDEADM_MAINTENANCE_MC6;
		echo "<br />";
	}
	if ($act=="trash") {
		echo _UDDEADM_MAINTENANCE_MT1;
		echo "<br />";
	}


	$query = "SELECT min(id) FROM `#__users` WHERE id>0";
	$database->setQuery($query);
	$mmin = (int)$database->loadResult();
	$query = "SELECT min(fromid) FROM `#__uddeim` WHERE fromid>0";	// don't select public users
	$database->setQuery($query);
	$mmin1 = (int)$database->loadResult();
	$query = "SELECT min(toid) FROM `#__uddeim` WHERE toid>0";		// don't select public users
	$database->setQuery($query);
	$mmin2 = (int)$database->loadResult();

	$query = "SELECT max(id) FROM `#__users` WHERE id>0";
	$database->setQuery($query);
	$mmax = (int)$database->loadResult();
	$query = "SELECT max(fromid) FROM `#__uddeim` WHERE fromid>0";
	$database->setQuery($query);
	$mmax1 = (int)$database->loadResult();
	$query = "SELECT max(toid) FROM `#__uddeim` WHERE toid>0";
	$database->setQuery($query);
	$mmax2 = (int)$database->loadResult();

	$mmin = min($mmin,$mmin1,$mmin2);
	$mmax = max($mmax,$mmax1,$mmax2);

	for ($i=$mmin;$i<=$mmax;$i++) {

		$query = "SELECT count(id) FROM `#__users` WHERE id=".(int)$i;
		$database->setQuery($query);
		$value = (int)$database->loadResult();

		if ($value==0) {
			// the user does not exist, so count if there are still messages from or to him in the database
			$query = 'SELECT COUNT(id) FROM `#__uddeim` WHERE fromid='.(int)$i;
			$database->setQuery($query);
			$mvon = (int)$database->loadResult();

			$query = 'SELECT COUNT(id) FROM `#__uddeim` WHERE toid='.(int)$i;
			$database->setQuery($query);
			$man = (int)$database->loadResult();

			$query = 'SELECT COUNT(id) FROM `#__uddeim_emn` WHERE userid='.(int)$i;
			$database->setQuery($query);
			$memn = (int)$database->loadResult();

			$query = 'SELECT COUNT(id) FROM `#__uddeim_blocks` WHERE blocker='.(int)$i;
			$database->setQuery($query);
			$mbl1 = (int)$database->loadResult();

			$query = 'SELECT COUNT(id) FROM `#__uddeim_blocks` WHERE blocked='.(int)$i;
			$database->setQuery($query);
			$mbl2 = (int)$database->loadResult();

			if ($mvon>0 || $man>0 || $mbl1>0 || $memn>0 || $mbl2>0)
				echo "<b>#$i "._UDDEADM_MAINTENANCE_NOTFOUND." $mvon/$man/$memn/$mbl1/$mbl2</b><br />";

			if ($act!="trash" && ($mvon>0 || $man>0 || $memn>0 || $mbl1>0 || $mbl2>0)) {
				$jobtodo=1;
			}
			if ($act=="trash" && ($mvon>0 || $man>0 || $memn>0 || $mbl1>0 || $mbl2>0)) {
				echo _UDDEADM_MAINTENANCE_MT2." #$i<br />";
				$query = "DELETE FROM `#__uddeim_emn` WHERE userid=".(int)$i;
				$database->setQuery($query);
				$database->execute();	

				echo _UDDEADM_MAINTENANCE_MT3." #$i<br />";
				$query = "DELETE FROM `#__uddeim_blocks` WHERE blocker=".(int)$i." OR blocked=".(int)$i;
				$database->setQuery($query);
				$database->execute();	

				$trashoffset=((float)$config->TrashLifespan)*86400;
				$deletetime=uddetime($config->timezone)-$trashoffset-1;	// "-1" to ensure that pruning will delete the message

// when this is removed, deleted users are shown as "User deleted" in the outbox
				echo _UDDEADM_MAINTENANCE_MT4." #$i<br />";		// Recdipient does not longer exist, so delete from all outboxes and from non-existing users inbox
				// This following statement is ok, when also messages from purged users are listed in the Outbox, unfortunately they are not, so these messages are also purged.
				//              $query = "UPDATE `#__uddeim` SET totrash=1, totrashdate=".$deletetime." WHERE toid=".(int)$i;
				$query = "UPDATE `#__uddeim` SET totrashoutbox=1, totrashdateoutbox=".$deletetime.", totrash=1, totrashdate=".$deletetime." WHERE toid=".(int)$i;
				$database->setQuery($query);
				$database->execute();	

// when this is removed, deleted users are shown as "User deleted" in the inbox
				echo _UDDEADM_MAINTENANCE_MT5." #$i<br />";
				// This following statement is ok, when also messages from purged users are listed in the Inbox, unfortunately they are not, so these messages are also purged.
				//              $query = "UPDATE `#__uddeim` SET totrashoutbox=1, totrashdateoutbox=".$deletetime." WHERE fromid=".(int)$i;
				$query = "UPDATE `#__uddeim` SET totrashoutbox=1, totrashdateoutbox=".$deletetime.", totrash=1, totrashdate=".$deletetime." WHERE fromid=".(int)$i;
				$database->setQuery($query);
				$database->execute();	
			}
		} else {		// user exists, so display some stats only
			$query = 'SELECT COUNT(id) FROM `#__uddeim` WHERE totrashoutbox=0 AND fromid='.(int)$i;
			$database->setQuery($query);
			$mvonoutbox = (int)$database->loadResult();

			$query = 'SELECT COUNT(id) FROM `#__uddeim` WHERE totrashoutbox=1 AND fromid='.(int)$i;
			$database->setQuery($query);
			$mvonoutboxtrashed = (int)$database->loadResult();

			$query = 'SELECT COUNT(id) FROM `#__uddeim` WHERE totrash=0 AND toid='.(int)$i;
			$database->setQuery($query);
			$maninbox = (int)$database->loadResult();

			$query = 'SELECT COUNT(id) FROM `#__uddeim` WHERE totrash=1 AND toid='.(int)$i;
			$database->setQuery($query);
			$maninboxtrashed = (int)$database->loadResult();

			$query = "SELECT username FROM `#__users` WHERE id=".(int)$i;
			$database->setQuery($query);
			$username = $database->loadResult();

			if ($act=="check") {
				echo "#$i ($username): [$maninbox|$maninboxtrashed|$mvonoutbox|$mvonoutboxtrashed]<br />";
			}
		}
	}
	
	// step 2: search other problems
	$query = 'SELECT COUNT(id) FROM `#__uddeim` WHERE totrash=0 AND totrashdate IS NOT NULL';
	$database->setQuery($query);
	$datein = (int)$database->loadResult();

	$query = 'SELECT COUNT(id) FROM `#__uddeim` WHERE totrashoutbox=0 AND totrashdateoutbox IS NOT NULL';
	$database->setQuery($query);
	$dateout = (int)$database->loadResult();

	if ($act=="check") {
		echo "<br />";
		echo _UDDEADM_MAINTENANCE_D1."$datein/$dateout<br />";
		if ($datein>0 || $dateout>0)
			$jobtodo=1;
	}
	if ($act=="trash" && ($datein>0 || $dateout>0)) {
		$query = 'UPDATE `#__uddeim` SET totrashdate=NULL WHERE totrash=0 AND totrashdate IS NOT NULL';
		$database->setQuery($query);
		$ret=$database->execute();
		$query = 'UPDATE `#__uddeim` SET totrashdateoutbox=NULL WHERE totrashoutbox=0 AND totrashdateoutbox IS NOT NULL';
		$database->setQuery($query);
		$ret=$database->execute();
		echo "<br />";
		echo _UDDEADM_MAINTENANCE_D2."<br />";
	}

	// step 3: search orphaned files
	$query = "SELECT count(id) FROM `#__uddeim_attachments` WHERE mid=-1";
	$database->setQuery($query);
	$count = (int)$database->loadResult();
	if ($act=="check") {
		echo "<br />";
		echo _UDDEADM_MAINTENANCE_F1."$count<br />";

		if ($count>0)
			$jobtodo=1;
	}
	if ($act=="trash" && ($count>0)) {
		echo "<br />";
		echo _UDDEADM_MAINTENANCE_F2;
		uddeIMpreSaveAttachmentsRemove($config);
	}

	// now pune messages
	if ($act=="trash") {
		// now prune all messages and files
		uddeIMdoPrune($config);
		uddeIMdoFilePrune($config);
		
	}

	if ($act=="trash" && uddeIMcheckJversion()<=1) {
			$database = uddeIMgetDatabase();
			$database->setQuery( "UPDATE `#__components` SET admin_menu_img = '../components/com_uddeim/templates/images/uddeim-favicon.png' WHERE admin_menu_link = 'option=com_uddeim'" );
			$database->execute();
	}

	if ($act=="trash" && uddeIMcheckJversion()>=2) {
		$database = uddeIMgetDatabase();
		$database->setQuery( "UPDATE `#__menu` SET img = '../components/com_uddeim/templates/images/uddeim-favicon.png' WHERE link = 'index.php?option=com_uddeim'" );
		$database->execute();
	}

	if ($act=="check") {
		echo "<br />";
		if ($jobtodo==1) {
			echo _UDDEADM_MAINTENANCE_JOBTODO;
		} else {
			echo _UDDEADM_MAINTENANCE_NOTHINGTODO;
		}
	}
	echo "<p><b><a href=".uddeIMredirectIndex()."?option=com_uddeim>"._UDDEADM_CONTINUE."</a></b></p>";
}

function uddeIMmaintenanceCheckFix($option, $task, $act, $config) {
	$jobtodo=0;

	// Joomla 1.5 installer fix, this ensures that Joomla 1.5 finds the correct XML file and the extension manager does not claim incompatibility
	$mod1 = 0;
	$mod2 = 0;
	$mod3 = 0;
	$mod4 = 0;
	$mod5 = 0;
	if ( defined( 'JPATH_ADMINISTRATOR' ) ) {
		$udd_moduleSubPath = uddeIMgetPath('absolute_path')."/modules/mod_uddeim_statistics/";
		if (file_exists($udd_moduleSubPath.'mod_uddeim_statistics.j15.xml'))
			if (file_exists($udd_moduleSubPath.'mod_uddeim_statistics.xml'))
				$mod1 = 1;
	}
	if ( defined( 'JPATH_ADMINISTRATOR' ) ) {
		$udd_moduleSubPath = uddeIMgetPath('absolute_path')."/modules/mod_uddeim_mailbox/";
		if (file_exists($udd_moduleSubPath.'mod_uddeim_mailbox.j15.xml'))
			if (file_exists($udd_moduleSubPath.'mod_uddeim_mailbox.xml'))
				$mod2 = 1;
	}
	if ( defined( 'JPATH_ADMINISTRATOR' ) ) {
		$udd_moduleSubPath = uddeIMgetPath('absolute_path')."/modules/mod_uddeim/";
		if (file_exists($udd_moduleSubPath.'mod_uddeim.j15.xml'))
			if (file_exists($udd_moduleSubPath.'mod_uddeim.xml'))
				$mod3 = 1;
	}
	if ( defined( 'JPATH_ADMINISTRATOR' ) ) {
		$udd_moduleSubPath = uddeIMgetPath('absolute_path')."/plugins/content/";
		if (file_exists($udd_moduleSubPath.'uddeim_pms_contentlink.j15.xml'))
			if (file_exists($udd_moduleSubPath.'uddeim_pms_contentlink.xml'))
				$mod4 = 1;
	}
	if ( defined( 'JPATH_ADMINISTRATOR' ) ) {
		$udd_moduleSubPath = uddeIMgetPath('absolute_path')."/plugins/search/";
		if (file_exists($udd_moduleSubPath.'uddeim.searchbot.j15.xml'))
			if (file_exists($udd_moduleSubPath.'uddeim.searchbot.xml'))
				$mod5 = 1;
	}
	if ($act=="check" && ($mod1 || $mod2 || $mod3 || $mod4 || $mod5) ) {
		echo "<br />";
		echo _UDDEADM_MAINTENANCE_XML1;
		echo _UDDEADM_MAINTENANCE_XML2;
		echo _UDDEADM_MAINTENANCE_XML3;
		echo _UDDEADM_MAINTENANCE_XML4;
		$jobtodo=1;
	}
	if ($act=="check" && !($mod1 || $mod2 || $mod3 || $mod4 || $mod5) ) {
		echo "<br />";
		echo _UDDEADM_MAINTENANCE_FXML2;
	}
	if ($act=="fix" && ($mod1 || $mod2 || $mod3 || $mod4 || $mod5) ) {
		echo "<br />";
		echo _UDDEADM_MAINTENANCE_FXML1;
	}
	if ($act=="fix" && !($mod1 || $mod2 || $mod3 || $mod4 || $mod5) ) {
		echo "<br />";
		echo _UDDEADM_MAINTENANCE_FXML2;
	}
	if ($mod1) echo "mod_uddeim_statistics<br />";
	if ($mod2) echo "mod_uddeim_mailbox<br />";
	if ($mod3) echo "mod_uddeim<br />";
	if ($mod4) echo "plug_uddeim_pms_contentlink<br />";
	if ($mod5) echo "plug_uddeim_pms_searchbot<br />";
	if ($act=="fix" && $mod1) {
		$udd_moduleSubPath = uddeIMgetPath('absolute_path')."/modules/mod_uddeim_statistics/";
		@chmod ($udd_moduleSubPath.'mod_uddeim_statistics.xml', 0766);
		@chmod ($udd_moduleSubPath.'mod_uddeim_statistics.j15.xml', 0766);
		$writeable1 = is_writable($udd_moduleSubPath.'mod_uddeim_statistics.xml');
		$writeable2 = is_writable($udd_moduleSubPath.'mod_uddeim_statistics.j15.xml');
		if ($writeable1 && $writeable2) {
			unlink($udd_moduleSubPath.'mod_uddeim_statistics.xml');
			rename($udd_moduleSubPath.'mod_uddeim_statistics.j15.xml',$udd_moduleSubPath.'mod_uddeim_statistics.xml');
		}
	}
	if ($act=="fix" && $mod2) {
		$udd_moduleSubPath = uddeIMgetPath('absolute_path')."/modules/mod_uddeim_mailbox/";
		@chmod ($udd_moduleSubPath.'mod_uddeim_mailbox.xml', 0766);
		@chmod ($udd_moduleSubPath.'mod_uddeim_mailbox.j15.xml', 0766);
		$writeable1 = is_writable($udd_moduleSubPath.'mod_uddeim_mailbox.xml');
		$writeable2 = is_writable($udd_moduleSubPath.'mod_uddeim_mailbox.j15.xml');
		if ($writeable1 && $writeable2) {
			unlink($udd_moduleSubPath.'mod_uddeim_mailbox.xml');
			rename($udd_moduleSubPath.'mod_uddeim_mailbox.j15.xml',$udd_moduleSubPath.'mod_uddeim_mailbox.xml');
		}
	}
	if ($act=="fix" && $mod3) {
		$udd_moduleSubPath = uddeIMgetPath('absolute_path')."/modules/mod_uddeim/";
		@chmod ($udd_moduleSubPath.'mod_uddeim.xml', 0766);
		@chmod ($udd_moduleSubPath.'mod_uddeim.j15.xml', 0766);
		$writeable1 = is_writable($udd_moduleSubPath.'mod_uddeim.xml');
		$writeable2 = is_writable($udd_moduleSubPath.'mod_uddeim.j15.xml');
		if ($writeable1 && $writeable2) {
			unlink($udd_moduleSubPath.'mod_uddeim.xml');
			rename($udd_moduleSubPath.'mod_uddeim.j15.xml',$udd_moduleSubPath.'mod_uddeim.xml');
		}
	}
	if ($act=="fix" && $mod4) {
		$udd_moduleSubPath = uddeIMgetPath('absolute_path')."/plugins/content/";
		@chmod ($udd_moduleSubPath.'uddeim_pms_contentlink.xml', 0766);
		@chmod ($udd_moduleSubPath.'uddeim_pms_contentlink.j15.xml', 0766);
		$writeable1 = is_writable($udd_moduleSubPath.'uddeim_pms_contentlink.xml');
		$writeable2 = is_writable($udd_moduleSubPath.'uddeim_pms_contentlink.j15.xml');
		if ($writeable1 && $writeable2) {
			unlink($udd_moduleSubPath.'uddeim_pms_contentlink.xml');
			rename($udd_moduleSubPath.'uddeim_pms_contentlink.j15.xml',$udd_moduleSubPath.'uddeim_pms_contentlink.xml');
		}
	}
	if ($act=="fix" && $mod5) {
		$udd_moduleSubPath = uddeIMgetPath('absolute_path')."/plugins/search/";
		@chmod ($udd_moduleSubPath.'uddeim.searchbot.xml', 0766);
		@chmod ($udd_moduleSubPath.'uddeim.searchbot.j15.xml', 0766);
		$writeable1 = is_writable($udd_moduleSubPath.'uddeim.searchbot.xml');
		$writeable2 = is_writable($udd_moduleSubPath.'uddeim.searchbot.j15.xml');
		if ($writeable1 && $writeable2) {
			unlink($udd_moduleSubPath.'uddeim.searchbot.xml');
			rename($udd_moduleSubPath.'uddeim.searchbot.j15.xml',$udd_moduleSubPath.'uddeim.searchbot.xml');
		}
	}

	if ($act=="check") {
		echo "<br />";
		if ($jobtodo==1) {
			echo _UDDEADM_MAINTENANCE_JOBTODO;
		} else {
			echo _UDDEADM_MAINTENANCE_NOTHINGTODO;
		}
	}
	echo "<p><b><a href=".uddeIMredirectIndex()."?option=com_uddeim>"._UDDEADM_CONTINUE."</a></b></p>";
}

function uddeIMmaintenancePrune($option, $task, $config) {
	uddeIMdoPrune($config);
	echo "<div style='text-align:left'>";
	echo "<p><b>"._UDDEADM_PRUNE_DONE."</b></p>";
	echo "<p><b><a href=".uddeIMredirectIndex()."?option=com_uddeim>"._UDDEADM_CONTINUE."</a></b></p></div>";
}

function uddeIMfileMaintenancePrune($option, $task, $config) {
	uddeIMdoFilePrune($config);
	echo "<div style='text-align:left'>";
	echo "<p><b>"._UDDEADM_FILEPRUNE_DONE."</b></p>";
	echo "<p><b><a href=".uddeIMredirectIndex()."?option=com_uddeim>"._UDDEADM_CONTINUE."</a></b></p></div>";
}

function uddeIMversioncheck($option, $task, $checkversion, $checkhotfix) {
    $current_version = explode('.', $checkversion);
    $current_major  = (int) $current_version[0];
    $current_minor  = (int) $current_version[1];
    $current_hotfix = (int) $checkhotfix;
	$live_site		= uddeIMgetPath("live_site");

	echo "<div style='text-align:left'>";
	echo "<p><b>"._UDDEADM_VERSIONCHECK."</b></p>";

	$premium = "1";
	
//included since version 5
/*	if (uddeIMcheckVersionPlugin('postbox'))
		$premium .= "1";
	else
		$premium .= "0";

	if (uddeIMcheckVersionPlugin('attachment'))
		$premium .= "1";
	else
		$premium .= "0";

	if (uddeIMcheckVersionPlugin('rss'))
		$premium .= "1";
	else
		$premium .= "0";

	if (uddeIMcheckVersionPlugin('pfrontend'))
		$premium .= "1";
	else
		$premium .= "0";

	if (uddeIMcheckVersionPlugin('spamcontrol'))
		$premium .= "1";
	else
		$premium .= "0";

	if (uddeIMcheckVersionPlugin('mcp'))
		$premium .= "1";
	else
		$premium .= "0";
*/
	
	$admin = uddeIMgetMailFrom();
	$parm = "?ver=".$current_major.".".$current_minor."&hotfix=".$current_hotfix."&premium=".$premium."&admin=".urlencode($admin)."&site=".urlencode($live_site);
	//$handle = @fopen("http://www.slabihoud.de/checkuddeimupdate.php".$parm, "rb");
	$handle = "";
	if ($handle) {
		$version_info = "";
		while (!feof($handle))
			$version_info .= @fread($handle, 8192);
		@fclose($handle);
        $version_info = explode("\n", $version_info);
		$latest_structure	= (int) $version_info[0];

		// This is for $latest_structure==1
        $latest_major		= (int) $version_info[1];
        $latest_minor 		= (int) $version_info[2];
        $latest_hotfix 		= (int) $version_info[3];
		$t1					= trim($version_info[4]);
		$l1					= trim($version_info[5]);
		$t2					= trim($version_info[6]);
		$l2					= trim($version_info[7]);
		$t3					= trim($version_info[8]);
		$l3					= trim($version_info[9]);
		$t4					= trim($version_info[10]);
		$l4					= trim($version_info[11]);
		$t5					= trim($version_info[12]);
		$l5					= trim($version_info[13]);
		$tfree				= trim($version_info[14]);
        $latest_info  		= trim($version_info[15]);
        $important  		= trim($version_info[16]);

        if (!$latest_info)	$latest_info = _UDDEADM_VERSIONCHECK_NONE;

		$cur_hotfixtext = "";
		if ($current_hotfix)
			$cur_hotfixtext = " "._UDDEADM_VERSIONCHECK_HOTFIX." ".$current_hotfix;
		$lat_hotfixtext = "";
		if ($latest_hotfix)
			$lat_hotfixtext = " "._UDDEADM_VERSIONCHECK_HOTFIX." ".$latest_hotfix;

		$latest  = 1000*$latest_major  + 10*$latest_minor  + $latest_hotfix;
		$current = 1000*$current_major + 10*$current_minor + $current_hotfix;
		if ($latest<=$current) {
			echo "<p style='color:green'>"._UDDEADM_VERSIONCHECK_USING." ".$checkversion.$cur_hotfixtext.".</p>";
			echo "<p style='color:green'>"._UDDEADM_VERSIONCHECK_LATEST."</p>";
			echo "<p>".$important."</p>";
		} else {
			echo "<p style='color:red'>"._UDDEADM_VERSIONCHECK_USING." ".$checkversion.$cur_hotfixtext.".</p>";
			echo "<p style='color:red'>"._UDDEADM_VERSIONCHECK_CURRENT." ".$latest_major.".".$latest_minor.$lat_hotfixtext.".</p>";
			echo "<p>"._UDDEADM_VERSIONCHECK_INFO."<br />".$latest_info."</p>";
			echo "<p>".$important."</p>";
		}
		
		if ($t1 || $t2 || $t3 || $t4 || $t5) {
			$bar = Array();
			for ($i=1; $i<=5; $i++) {
				$ttemp = "t{$i}";
				$ltemp = "l{$i}";
				if ($$ttemp) $bar[] = "<a href='".$$ltemp."' target='_new'>".$$ttemp."</a>";
			}
			echo "<p>"._UDDEADM_VERSIONCHECK_IMPORTANT."<br />";
			echo implode("&nbsp;|&nbsp;", $bar)."</p>";
		}
	} else {
   		echo "<b><span style='color: red;'>"._UDDEADM_VERSIONCHECK_ERROR."</span></b>";
    }
	echo "<p><b><a href=".uddeIMredirectIndex()."?option=com_uddeim>"._UDDEADM_CONTINUE."</a></b></p>";
	echo "</div>";
}

function uddeIMshowstatistics($option, $task, $config) {
	$database = uddeIMgetDatabase();
	echo "<div style='text-align:left'>";
	echo "<p><b>"._UDDEADM_STATISTICS."</b></p>";

	echo "<table border='0'>";
	$query="SELECT count(id) FROM `#__uddeim`";
	$database->setQuery($query);
	$result=(int)$database->loadResult();
	echo "<tr><td>"._UDDEADM_MAINTENANCE_COUNT."</td><td>".$result."</td></tr>";

	$query="SELECT count(id) FROM `#__uddeim` WHERE totrash=1";
	$database->setQuery($query);
	$result=(int)$database->loadResult();
	echo "<tr><td>"._UDDEADM_MAINTENANCE_COUNT_RECIPIENT."</td><td>".$result."</td></tr>";

	$query="SELECT count(id) FROM `#__uddeim` WHERE totrashoutbox=1";
	$database->setQuery($query);
	$result=(int)$database->loadResult();
	echo "<tr><td>"._UDDEADM_MAINTENANCE_COUNT_SENDER."</td><td>".$result."</td></tr>";
	
	$query="SELECT count(id) FROM `#__uddeim` WHERE totrash=1 AND totrashoutbox=1";
	$database->setQuery($query);
	$result=(int)$database->loadResult();
	echo "<tr><td>"._UDDEADM_MAINTENANCE_COUNT_TRASH."</td><td>".$result."</td></tr>";

	$query="SELECT max(id) FROM `#__uddeim`";
	$database->setQuery($query);
	$result=(int)$database->loadResult();
	$max = $result;
	echo "<tr><td>"._UDDEADM_MAINTENANCE_ALLDAYS."</td><td>".$result."</td></tr>";
	
	$rightnow=uddetime((int)$config->timezone);
	$timeframe=$rightnow-(86400*7);
	$query="SELECT min(datum) FROM `#__uddeim` WHERE datum>=".(int)$timeframe;
	$database->setQuery($query);
	$result=(int)$database->loadResult();
	if (!$result) {
		$result = 0;
	} else {
		$query="SELECT min(id) FROM `#__uddeim` WHERE datum=".(int)$result." LIMIT 1";
		$database->setQuery($query);
		$result=(int)$database->loadResult();
		$result = $max - $result + 1;
	}
	echo "<tr><td>"._UDDEADM_MAINTENANCE_7DAYS."</td><td>".$result."</td></tr>";

	$rightnow=uddetime((int)$config->timezone);
	$timeframe=$rightnow-(86400*30);
	$query="SELECT min(datum) FROM `#__uddeim` WHERE datum>=".(int)$timeframe;
	$database->setQuery($query);
	$result=(int)$database->loadResult();
	if (!$result) {
		$result = 0;
	} else {
		$query="SELECT min(id) FROM `#__uddeim` WHERE datum=".(int)$result." LIMIT 1";
		$database->setQuery($query);
		$result=(int)$database->loadResult();
		$result = $max - $result + 1;
	}
	echo "<tr><td>"._UDDEADM_MAINTENANCE_30DAYS."</td><td>".$result."</td></tr>";

	$rightnow=uddetime((int)$config->timezone);
	$timeframe=$rightnow-(86400*365);
	$query="SELECT min(datum) FROM `#__uddeim` WHERE datum>=".(int)$timeframe;
	$database->setQuery($query);
	$result=(int)$database->loadResult();
	if (!$result) {
		$result = 0;
	} else {
		$query="SELECT min(id) FROM `#__uddeim` WHERE datum=".(int)$result." LIMIT 1";
		$database->setQuery($query);
		$result=(int)$database->loadResult();
		$result = $max - $result + 1;
	}
	echo "<tr><td>"._UDDEADM_MAINTENANCE_365DAYS."</td><td>".$result."</td></tr>";

	if ($config->enableattachment) {
		$query="SELECT COUNT(id) FROM `#__uddeim_attachments`";
		$database->setQuery($query);
		$result=(int)$database->loadResult();
		echo "<tr><td>"._UDDEADM_MAINTENANCE_COUNTFILES."</td><td>".$result."</td></tr>";

		$query="SELECT COUNT(DISTINCT fileid) FROM `#__uddeim_attachments`";
		$database->setQuery($query);
		$result=(int)$database->loadResult();
		echo "<tr><td>"._UDDEADM_MAINTENANCE_COUNTFILESDISTINCT."</td><td>".$result."</td></tr>";
	}

	echo "</table>";

	echo "<br />";
	$rightnow=uddetime($config->timezone);
	$sincewhen=$rightnow-($config->longwaitingdays*86400);
	$next = (int)$config->longwaitingdays*86400;
	$sql = "SELECT min(a.id) AS mid, a.toid, b.name, a.datum, c.remindersent FROM `#__uddeim` AS a, `#__users` AS b, `#__uddeim_emn` AS c "
		 . "WHERE a.toid=b.id AND a.toid=c.userid AND "
		 . "a.toread=0 AND a.totrash=0 AND b.block=0 AND "
		 . "a.datum<".$sincewhen." AND a.datum>".$config->forgetmenotstart." AND "
		 . "c.remindersent+".$next."<".$rightnow." "
		 . "GROUP BY a.toid";
	$database->setQuery($sql);
	$castaways=$database->loadObjectList();
	$text = sprintf(_UDDEADM_MAINTENANCE_HEAD1, $config->longwaitingdays);
	echo $text."<br />";
	echo "<table border='1' cellpadding='1' cellspacing='0'>";
	echo "<tr><th>"._UDDEADM_MAINTENANCE_NO."</th><th>"._UDDEADM_MAINTENANCE_USERID."</th><th>"._UDDEADM_MAINTENANCE_TONAME."</th><th>"._UDDEADM_MAINTENANCE_MID."</th><th>"._UDDEADM_MAINTENANCE_WRITTEN."</th><th>"._UDDEADM_MAINTENANCE_TIMER."</th></tr>";
	$loopcounter=1;
	foreach($castaways as $castaway) {
		echo "<tr><td>".$loopcounter."</td><td>".$castaway->toid."</td><td>".$castaway->name."</td><td>".$castaway->mid."</td><td>".uddeDate($castaway->datum, $config, uddeIMgetUserTZ())."</td><td>".uddeDate($castaway->remindersent, $config, uddeIMgetUserTZ())." / ".uddeDate($castaway->remindersent+$next, $config, uddeIMgetUserTZ())."</td></tr>";
		$loopcounter++;
	}
	echo "</table>";

	echo "<br />";
	$rightnow=uddetime($config->timezone)+7*86400;
	$sincewhen=$rightnow-($config->longwaitingdays*86400);
	$next = (int)$config->longwaitingdays*86400;
	$sql = "SELECT min(a.id) AS mid, a.toid, b.name, a.datum, c.remindersent FROM `#__uddeim` AS a, `#__users` AS b, `#__uddeim_emn` AS c "
		 . "WHERE a.toid=b.id AND a.toid=c.userid AND "
		 . "a.toread=0 AND a.totrash=0 AND b.block=0 AND "
		 . "a.datum<".$sincewhen." AND a.datum>".$config->forgetmenotstart." AND "
		 . "c.remindersent+".$next."<".$rightnow." "
		 . "GROUP BY a.toid";
	$database->setQuery($sql);
	$castaways=$database->loadObjectList();
	$text = sprintf(_UDDEADM_MAINTENANCE_HEAD2, 7);

	echo $text."<br />";
	echo "<table border='1' cellpadding='1' cellspacing='0'>";
	echo "<tr><th>"._UDDEADM_MAINTENANCE_NO."</th><th>"._UDDEADM_MAINTENANCE_USERID."</th><th>"._UDDEADM_MAINTENANCE_TONAME."</th><th>"._UDDEADM_MAINTENANCE_MID."</th><th>"._UDDEADM_MAINTENANCE_WRITTEN."</th><th>"._UDDEADM_MAINTENANCE_TIMER."</th></tr>";
	$loopcounter=1;
	foreach($castaways as $castaway) {
		echo "<tr><td>".$loopcounter."</td><td>".$castaway->toid."</td><td>".$castaway->name."</td><td>".$castaway->mid."</td><td>".uddeDate($castaway->datum, $config, uddeIMgetUserTZ())."</td><td>".uddeDate($castaway->remindersent, $config, uddeIMgetUserTZ())." / ".uddeDate($castaway->remindersent+$next, $config, uddeIMgetUserTZ())."</td></tr>";
		$loopcounter++;
	}
	echo "</table>";

	echo "<p><b><a href=".uddeIMredirectIndex()."?option=com_uddeim>"._UDDEADM_CONTINUE."</a></b></p>";
	echo "</div>";
}

function uddeIMintval($n) {
    return int_val($n);
}

function uddeIMfixImport($pmessage) {
	$pmessage=str_replace("<p>", "", $pmessage);
	$pmessage=str_replace("</p>", "\n\n", $pmessage);
	$pmessage=str_replace(array("<br />", "<br/>", "<br>"), "\n", $pmessage);
	$pmessage=str_replace(array("<hr />", "<hr/>", "<hr>"), str_repeat("-", 20)."\n", $pmessage);
	$pmessage=str_replace("<b>", "[b]", $pmessage);
	$pmessage=str_replace("</b>", "[/b]", $pmessage);
	$pmessage=str_replace("&nbsp;", " ", $pmessage);
	// add slashes (but strip them first to avoid double slashes if they have already been added)
	$pmessage=stripslashes($pmessage);
	$pmessage=addslashes($pmessage);
	$pmessage=strip_tags($pmessage);
	$pmessage=preg_replace("%\n(\s*\n)+%", "\n\n", $pmessage);
	return $pmessage;
}
