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
use Joomla\CMS\Language\Text;

$uddeim_isadmin = 1;
if ( defined( 'JPATH_ADMINISTRATOR' ) ) {
	require_once(JPATH_SITE.'/components/com_uddeim/uddeimlib50.php');
	require_once(JPATH_SITE.'/administrator/components/com_uddeim/admin.uddeimlib50.php');
} else {
	global $mainframe;
	require_once($mainframe->getCfg('absolute_path').'/components/com_uddeim/uddeimlib50.php');
	require_once($mainframe->getCfg('absolute_path').'/administrator/components/com_uddeim/admin.uddeimlib50.php');
}

$pathtoadmin = uddeIMgetPath('admin');
$pathtouser  = uddeIMgetPath('user');
$pathtosite  = uddeIMgetPath('live_site');


require_once($pathtoadmin."/admin.shared.php");
require_once($pathtouser.'/includes.php');
require_once($pathtouser.'/includes.db.php');
require_once($pathtoadmin."/admin.includes.php");
require_once($pathtoadmin."/admin.usersettings.php");
require_once($pathtouser."/crypt.class.php");

global $configversion,$versionstring;

if ($plugin=uddeIMcheckPlugin('mcp'))
	require_once($plugin);
if ($plugin=uddeIMcheckPlugin('spamcontrol'))
	require_once($plugin);
if ($plugin=uddeIMcheckPlugin('postbox'))
	require_once($plugin);
if ($plugin=uddeIMcheckPlugin('attachment'))
	require_once($plugin);
if ($plugin=uddeIMcheckPlugin('rss'))
	require_once($plugin);
if ($plugin=uddeIMcheckPlugin('pfrontend'))
	include_once($plugin);


clearstatcache(TRUE,$pathtoadmin."/config.class.php");

require($pathtoadmin."/config.class.php");			// configuration file
$config = new uddeimconfigclass();
// The shared configuration class already loaded the database.
$storedContext = clone $config;
uddeIMcheckConfig($pathtouser, $pathtoadmin, $config);
require_once $pathtoadmin.'/ConfigContextPolicy.php';
$usedlanguage = uddeIMloadLanguage($pathtoadmin, $config);
$language = Factory::getApplication()->getLanguage();
$language->load('com_uddeim', JPATH_ADMINISTRATOR, 'en-GB', false, true);
$language->load('com_uddeim', JPATH_ADMINISTRATOR, $language->getTag(), true, false);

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

if (uddeIMcheckJversion()>=5) {
	// load the admin css file for Joomla 3.0+
	$css = "";
    //first check if template comes with its own admin.uddeim5.css
    if(file_exists($pathtouser.'/templates/'.$config->templatedir.'/css/admin.uddeim5.css')) {
		$css = $pathtosite.'/components/com_uddeim/templates/'.$config->templatedir.'/css/admin.uddeim5.css';
	}
    //then check the admin folder in templates
    elseif(file_exists($pathtouser.'/templates/admin/admin.uddeim5.css')) {
		$css = $pathtosite.'/components/com_uddeim/templates/admin/admin.uddeim5.css';
	}
    //if nothing found load css from the admin directory
    elseif(file_exists($pathtoadmin.'/admin.uddeim5.css')){
	    $css = $pathtosite.'/administrator/components/com_uddeim/admin.uddeim5.css';
	}
	if ($css)
		uddeIMaddCSS($css);
}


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

// Save configuration fields; omitted values remain unchanged.
if ($task === 'savesettings' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!\Joomla\CMS\Session\Session::checkToken('post') || !Factory::getApplication()->getIdentity()->authorise('core.admin', 'com_uddeim')) {
        Factory::getApplication()->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_SAVE_REFUSED'), 'warning');
        return;
    }
    Factory::getApplication()->setUserState('com_uddeim.edit.settings.data', null);
    require_once $pathtoadmin.'/DatabaseConfigWriter.php';
    try {
        $reader = new DatabaseConfigReader(uddeIMgetDatabase(), $config);
        $archiveDisabled = (new DatabaseConfigWriter(uddeIMgetDatabase(), $reader))->save($_POST, (string)Factory::getApplication()->get('secret'));
        if ($archiveDisabled) Factory::getApplication()->getSession()->set('com_uddeim.archive_decision', true);
        elseif (($_POST['config_allowarchive'] ?? null) === '1') Factory::getApplication()->getSession()->set('com_uddeim.archive_decision', false);
        Factory::getApplication()->enqueueMessage(_UDDEADM_SETTINGSSAVED, 'message');
    } catch (StaleConfigFormException $e) {
        Factory::getApplication()->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_SAVE_STALE'), 'warning');
    } catch (UnknownConfigFormFieldException $e) {
        Factory::getApplication()->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_SAVE_UNKNOWN_FIELD'), 'warning');
    } catch (ConfigFieldValidationException $e) {
        $app = Factory::getApplication();
        $labels = [
            'restrictcon' => _UDDEADM_RESTRICTCON_HEAD,
            'restrictrem' => _UDDEADM_RESTRICTREM_HEAD,
            'allowmultiplerecipients' => _UDDEADM_ALLOWMULTIPLERECIPIENTS_HEAD,
            'maxrecipients' => _UDDEADM_MAXRECIPIENTS_HEAD,
            'allowmultipleuser' => _UDDEADM_ALLOWMULTIPLEUSER_HEAD,
            'enablelists' => _UDDEADM_ENABLELISTS_HEAD,
            'maxonlists' => _UDDEADM_MAXONLISTS_HEAD,
            'replytext' => _UDDEADM_REPLYTEXT_HEAD,
            'replytruncate' => _UDDEADM_TRUNCATE_HEAD,
            'showtextcounter' => _UDDEADM_SHOWTEXTCOUNTER_HEAD,
            'trashoriginal' => _UDDEADM_TRASHORIGINAL_HEAD,
            'trashoriginalsent' => _UDDEADM_TRASHORIGINALSENT_HEAD,
            'allowcopytome' => _UDDEADM_COPYTOME_HEAD,
            'allowforwards' => _UDDEADM_ALLOWFORWARDS_HEAD,
            'addccline' => _UDDEADM_CC_HEAD,
            'allowbb' => _UDDEADM_ALLOWBB_HEAD,
            'realnames' => _UDDEADM_NAMESTEXT,
            'separator' => _UDDEADM_SEPARATOR_HEAD,
            'showmenuicons' => _UDDEADM_SHOWMENUICONS1_HEAD,
            'enablefilter' => _UDDEADM_FILTER_HEAD,
            'showmenucount' => _UDDEADM_SHOWMENUCOUNT_HEAD,
            'actionicons' => _UDDEADM_SHOWACTIONICONS_HEAD,
            'bottomlineicons' => _UDDEADM_SHOWBOTTOMICONS_HEAD,
            'showabout' => _UDDEADM_SHOWABOUT_HEAD,
            'showhelp' => _UDDEADM_SHOWHELP_HEAD,
            'allowflagged' => _UDDEADM_ALLOWFLAGGED_HEAD,
            'enablereply' => _UDDEADM_PMNAV_HEAD,
            'enablesort' => _UDDEADM_ENABLESORT_HEAD,
            'perpage' => _UDDEADM_PERPAGE_HEAD,
            'firstwordsinbox' => _UDDEADM_FIRSTWORDSINBOX_HEAD,
            'width' => _UDDEADM_WIDTH_HEAD,
            'useautocomplete' => _UDDEADM_USEAUTOCOMPLETE_HEAD,
            'searchinstring' => _UDDEADM_SEARCHINSTRING_HEAD,
            'modeshowallusers' => _UDDEADM_MODESHOWALLUSERS_HEAD,
            'restrictallusers' => _UDDEADM_RESTRALLUSERS_HEAD,
            'hideallusers' => _UDDEADM_HIDEALLUSERS_HEAD,
            'templatedir' => _UDDEADM_TEMPLATEDIR_HEAD,
            'cols' => Text::_('COM_UDDEIM_CONFIG_COLS'),
            'rows' => Text::_('COM_UDDEIM_CONFIG_ROWS'),
            'showonline' => _UDDEADM_SHOWONLINE_HEAD,
            'allowpopup' => _UDDEADM_POPUP_HEAD,
            'popupdefault' => _UDDEADM_POPUPDEFAULT_HEAD,
            'inboxlimit' => _UDDEADM_INBOXLIMIT_HEAD,
            'showinboxlimit' => _UDDEADM_SHOWINBOXLIMIT_HEAD,
            'allowemailnotify' => _UDDEADM_ALLOWEMAILNOTIFY_HEAD,
            'notifydefault' => _UDDEADM_NOTIFYDEFAULT_HEAD,
            'emailwithmessage' => _UDDEADM_EMAILWITHMESSAGE_HEAD,
            'ReadMessagesLifespan' => _UDDEADM_DELETEREADAFTER_HEAD,
            'ReadMessagesLifespanNote' => _UDDEADM_DELETEREADAFTERNOTE_HEAD,
            'UnreadMessagesLifespan' => _UDDEADM_DELETEUNREADAFTER_HEAD,
            'UnreadMessagesLifespanNote' => _UDDEADM_DELETEUNREADAFTERNOTE_HEAD,
            'SentMessagesLifespan' => _UDDEADM_DELETESENTAFTER_HEAD,
            'SentMessagesLifespanNote' => _UDDEADM_DELETESENTAFTERNOTE_HEAD,
            'TrashLifespan' => _UDDEADM_DELETETRASHAFTER_HEAD,
            'TrashLifespanNote' => _UDDEADM_DELETETRASHAFTERNOTE_HEAD,
            'autocompleter' => _UDDEADM_AUTOCOMPLETER_HEAD,
            'autocompletestart' => _UDDEADM_AUTOCOMPLETESTART_HEAD,
            'autoresponder' => _UDDEADM_AUTORESPONDER_HEAD,
            'autoforward' => _UDDEADM_AUTOFORWARD_HEAD,
            'emn_sendername' => _UDDEADM_EMN_SENDERNAME_HEAD,
            'encodeheader' => _UDDEADM_ENCODEHEADER_HEAD,
            'dontsefmsglink' => _UDDEADM_DONTSEFMSGLINK_HEAD,
            'waitdays' => _UDDEADM_WAITDAYS_HEAD,
            'datumsformat' => _UDDEADM_DATEFORMAT_HEAD,
            'ldatumsformat' => _UDDEADM_LDATEFORMAT_HEAD,
            'emn_sendermail' => _UDDEADM_EMN_SENDERMAIL_HEAD,
            'maxarchive' => _UDDEADM_MAXARCHIVE_HEAD,
            'sysm_username' => _UDDEADM_SYSM_USERNAME_HEAD,
            'connex_listbox' => _UDDEADM_CONLISTBOX,
            'avatarw' => Text::_('COM_UDDEIM_CONFIG_AVATAR_WIDTH'),
            'avatarh' => Text::_('COM_UDDEIM_CONFIG_AVATAR_HEIGHT'),
            'postboxfull' => _UDDEADM_POSTBOXFULL_HEAD,
            'postboxavatars' => _UDDEADM_POSTBOXAVATARS_HEAD,
            'showlistattachment' => _UDDEADM_SHOWLISTATTACHMENT_HEAD,
            'maxsizeattachment' => _UDDEADM_MAXSIZEATTACHMENT_HEAD,
            'rsslimit' => _UDDEADM_RSSLIMIT_HEAD,
            'showigoogle' => _UDDEADM_SHOWIGOOGLE_HEAD,
            'languagecharset' => _UDDEADM_LANGUAGECHARSET_HEAD,
            'stime' => _UDDEADM_STIME_HEAD,
            'gravatard' => _UDDEADM_GRAVATARD_HEAD,
            'gravatarr' => _UDDEADM_GRAVATARR_HEAD,
            'badwords' => _UDDEADM_BADWORDS_HEAD,
            'showgroups' => _UDDEADM_SHOWGROUPS_HEAD,
            'allowsysgm' => _UDDEADM_ALLOWTOALL2_HEAD,
            'blockalert' => _UDDEADM_BLOCKALERT_HEAD,
            'blocksystem' => _UDDEADM_BLOCKSYSTEM_HEAD,
            'checkbanned' => _UDDEADM_CBBANNED_HEAD,
            'timedelay' => _UDDEADM_TIMEDELAY_HEAD,
            'useitemid' => _UDDEADM_USEITEMID_HEAD,
            'timezone' => _UDDEADM_TIMEZONE_HEAD,
            'trashrestriction' => _UDDEADM_NOTRASHACCESS_HEAD,
            'pubemail' => _UDDEADM_PUBEMAIL_HEAD,
            'pubfrontenddefault' => _UDDEADM_PUBFRONTENDDEF_HEAD,
            'pubhideallusers' => _UDDEADM_PUBHIDEALLUSERS_HEAD,
            'pubmodeshowallusers' => _UDDEADM_PUBMODESHOWALLUSERS_HEAD,
            'pubrealnames' => _UDDEADM_PUBNAMESTEXT,
            'pubreplies' => _UDDEADM_PUBREPLYS_HEAD,
            'pubsearchinstring' => _UDDEADM_SEARCHINSTRING_HEAD,
            'pubuseautocomplete' => _UDDEADM_USEAUTOCOMPLETE_HEAD,
            'emailtrafficenabled' => _UDDEADM_STOPALLEMAIL_HEAD,
            'charset' => _UDDEADM_CHARSET_HEAD,
            'mailcharset' => _UDDEADM_MAILCHARSET_HEAD,
            'overwriteitemid' => _UDDEADM_OVERWRITEITEMID_HEAD,
            'adminignitiononly' => _UDDEADM_ADMINIGNITIONONLY_HEAD,
            'fileadminignitiononly' => _UDDEADM_FILEADMINIGNITIONONLY_HEAD,
            'allowurltext' => _UDDEADM_ALLOWURLTEXT_HEAD,
            'maxattachments' => _UDDEADM_MAXATTACHMENTS_HEAD,
            'maxlength' => _UDDEADM_MAXLENGTH_HEAD,
            'showtitle' => _UDDEADM_SHOWTITLE_HEAD,
            'longwaitingdays' => _UDDEADM_LONGWAITINGDAYS_HEAD,
            'showsettingslink' => _UDDEADM_SHOWSETTINGSLINK_HEAD,
            'allowemoji' => Text::_('COM_UDDEIM_EMOJI_ENABLE'),
        ];
        $feedback = [];
        foreach (UddeimValidationMessages::translate($e->errors, $app->getLanguage()) as $field => $message) {
            $feedback[$field] = ['label' => $labels[$field] ?? $field, 'message' => $message];
        }
        // Only reviewed, non-sensitive migrated fields; never persist arbitrary POST data.
        $draft = [];
        foreach (['cols', 'rows', 'showonline', 'allowpopup', 'popupdefault', 'inboxlimit', 'showinboxlimit', 'allowemailnotify', 'notifydefault', 'emailwithmessage', 'ReadMessagesLifespan', 'ReadMessagesLifespanNote', 'UnreadMessagesLifespan', 'UnreadMessagesLifespanNote', 'SentMessagesLifespan', 'SentMessagesLifespanNote', 'TrashLifespan', 'TrashLifespanNote', 'autocompleter', 'autocompletestart', 'autoresponder', 'autoforward', 'emn_sendername', 'encodeheader', 'dontsefmsglink', 'waitdays', 'datumsformat', 'ldatumsformat', 'emn_sendermail', 'maxarchive', 'sysm_username', 'connex_listbox', 'avatarw', 'avatarh', 'postboxfull', 'postboxavatars', 'showlistattachment', 'maxsizeattachment', 'rsslimit', 'showigoogle', 'languagecharset', 'stime', 'gravatard', 'gravatarr', 'restrictcon', 'hideallusers', 'restrictallusers', 'modeshowallusers', 'searchinstring', 'useautocomplete', 'width', 'firstwordsinbox', 'perpage', 'enablesort', 'enablereply', 'allowflagged', 'showhelp', 'showabout', 'bottomlineicons', 'actionicons', 'showmenucount', 'enablefilter', 'showmenuicons', 'restrictrem', 'allowmultiplerecipients', 'maxrecipients', 'allowmultipleuser', 'enablelists', 'maxonlists', 'replytext', 'separator', 'realnames', 'allowbb', 'addccline', 'allowforwards', 'allowcopytome', 'trashoriginalsent', 'trashoriginal', 'showtextcounter', 'replytruncate', 'maxlength', 'showtitle', 'showsettingslink', 'allowemoji', 'allowsmile', 'animated', 'animatedex', 'longwaitingdays'] as $key) {
            $value = $_POST['config_' . $key] ?? null;
            if (is_string($value) && strlen($value) <= 1000 && preg_match('//u', $value) && !preg_match('/[\x00-\x1f\x7f]/', $value)) {
                $draft[$key] = $value;
            }
        }
        $app->setUserState('com_uddeim.edit.settings.data', ['stamp' => $_POST['settings_stamp'], 'values' => $draft, 'feedback' => $feedback]);
    } catch (DomainException|JsonException $e) {
        Factory::getApplication()->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_SAVE_INVALID'), 'warning');
    }
    Factory::getApplication()->redirect(uddeIMredirectIndex().'?option=com_uddeim&task=settings');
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
// Cancel discards the submitted form and returns to the original administrator page.
$cancelNavigation = $task === 'cancel' && $act === '' && in_array($method, ['GET', 'POST'], true);
if (!(($task === 'settings' && $method === 'GET') || $readOnlyTask || ($maintenanceCheck && $method === 'GET') || $selectedWrite || $cancelNavigation || $personalEdit || $personalSave)) {
    Factory::getApplication()->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_ACTION_UNAVAILABLE'), 'warning');
    return;
}
require_once $pathtoadmin.'/DatabaseConfigWriter.php';
// The runtime normalizes some legacy values. Display stored values for editable
// text/number settings so a Save of an unrelated option does not normalize them.
if ($task === 'settings') {
    $storedFields = array_merge(array_keys(ConfigContextPolicy::choices()), ConfigContextPolicy::LIFECYCLE_FIELDS, [
        'ReadMessagesLifespan', 'UnreadMessagesLifespan', 'SentMessagesLifespan',
        'TrashLifespan', 'waitdays', 'firstwordsinbox', 'longwaitingdays', 'maxlength',
        'maxarchive', 'perpage', 'maxrecipients', 'maxonlists', 'timedelay',
        'rows', 'cols', 'width', 'maxsizeattachment', 'inboxlimit', 'maxattachments',
        'charset', 'mailcharset', 'sysm_username', 'groupsadmin', 'groupsspecial',
        'restrictcon', 'restrictrem', 'checkbanned', 'unblockCBconnections', 'rsslimit',
        'usecaptcha', 'captchatype', 'captchalen',
        'recaptchapub', 'recaptchaprv', 'cryptmode',
        'allowedextensions', 'unprotectdownloads', 'pubemail', 'csrfprotection', 'showigoogle',
    ]);
    foreach ($storedFields as $name) $config->$name = $storedContext->$name;
}
if ($task === 'settings' && $storedContext->allowarchive===0 && Factory::getApplication()->getSession()->get('com_uddeim.archive_decision')) {
    echo '<form method="post" action="'.htmlspecialchars(uddeIMredirectIndex(),ENT_QUOTES,'UTF-8').'" class="alert alert-warning"><p>'.Text::_('COM_UDDEIM_CONFIG_ARCHIVE_CHOICE').'</p><input type="hidden" name="option" value="com_uddeim"><input type="hidden" name="task" value="settings">'.\Joomla\CMS\HTML\HTMLHelper::_('form.token').'<button type="submit" name="archive_decision" value="leave" class="btn btn-secondary me-2">'.Text::_('COM_UDDEIM_CONFIG_ARCHIVE_LEAVE').'</button><button type="submit" name="archive_decision" value="inbox" class="btn btn-outline-primary">'.Text::_('COM_UDDEIM_CONFIG_ARCHIVE_INBOX').'</button></form>';
}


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

	case "settings":
		uddeIMshowSettings($option, $task, $usedlanguage, $pathtoadmin, $pathtouser, $versionstring, $config, $storedContext);
		break;

	case "cancel":
        Factory::getApplication()->setUserState('com_uddeim.edit.settings.data', null);
		$redirecturl = uddeIMredirectIndex();
		uddeIMmosRedirect($redirecturl);
	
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
		uddeIMshowSettings($option, $task, $usedlanguage, $pathtoadmin, $pathtouser, $versionstring, $config, $storedContext);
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

function uddeIMshowSettings($option, $task, $usedlanguage, $pathtoadmin, $pathtouser, $uddeimversion, $config, $storedContext) {
    $app = Factory::getApplication();
    $entry = $app->getUserState('com_uddeim.edit.settings.data', null);
    $app->setUserState('com_uddeim.edit.settings.data', null);
    $stamp = (new DatabaseConfigReader(uddeIMgetDatabase(), $storedContext))->formStamp($storedContext, (string)$app->get('secret'));
    $feedback = [];
    if ($entry !== null && hash_equals($stamp, $entry['stamp'])) {
        $app->getDocument()->addScriptOptions('uddeim.validationDraft', $entry['values']);
        $feedback = $entry['feedback'];
    }
    $app->getDocument()->addScriptOptions('uddeim.validationFeedback', $feedback);
    $wa = $app->getDocument()->getWebAssetManager();
    $wa->useScript('form.validate');
    $wa->useScript('showon');
    $wa->addInlineScript(<<<'JS'
(() => {
    const init = () => {
        const form = document.querySelector('form#adminForm');
        if (!form || !document.formvalidator) return;
        document.formvalidator.setHandler('uddeim-number', (value, field) => field.checkValidity());
        // Only conditional required controls owned by the shared renderer.
        const owned = new WeakSet();
        const sync = row => {
            if (!row.matches('tr[data-showon]')) return;
            row.querySelectorAll('input[required], select[required], textarea[required]').forEach(field => {
                if (row.classList.contains('hidden')) {
                    if (!field.disabled) {
                        owned.add(field);
                        field.setAttribute('disabled', 'disabled');
                    }
                } else if (owned.has(field)) {
                    field.removeAttribute('disabled');
                    owned.delete(field);
                }
            });
        };
        form.addEventListener('joomla:showon-hide', e => sync(e.target));
        form.addEventListener('joomla:showon-show', e => sync(e.target));
        form.querySelectorAll('tr[data-showon]').forEach(sync);
        const validator = document.formvalidator;
        validator.setHandler('uddeim-text', value => new TextEncoder().encode(value).length <= 1000 && !/[<>\u0000-\u001f\u007f]/u.test(value));
 const summary=document.createElement('section'); summary.id='uddeim-validation-summary'; summary.setAttribute('role','status'); summary.className='alert alert-danger py-2 mb-2'; summary.style.position='sticky'; summary.style.top='0'; summary.style.zIndex='5'; summary.hidden=true; form.prepend(summary);
 let attempted=false;
 const serverErrors=new Map(Object.entries(Joomla.getOptions('uddeim.validationFeedback', {})));
 const errors=()=>[...form.elements].filter(e=>e.name.startsWith('config_')&&!e.disabled&&e.getAttribute('aria-invalid')==='true');
 const refresh=()=>{
  const fields=errors(); summary.replaceChildren(); summary.hidden=!fields.length&&!serverErrors.size;
  document.querySelectorAll('[data-uddeim-errors]').forEach(t=>{delete t.dataset.uddeimErrors; t.querySelector('.uddeim-error-count')?.remove();});
  for(const field of fields){
   const label=form.querySelector('label[for="'+CSS.escape(field.id)+'"]');
   const panel=field.closest('[role=tabpanel]');
   const tab=panel&&[...document.querySelectorAll('[aria-controls]')].find(t=>t.getAttribute('aria-controls')===panel.id);
   if(tab)tab.dataset.uddeimErrors=String(Number(tab.dataset.uddeimErrors||0)+1);
   const link=document.createElement('button'); link.type='button'; link.className='btn btn-link'; const cleanLabel=label?.cloneNode(true);
   cleanLabel?.querySelectorAll('.form-control-feedback').forEach(e=>e.remove());
   const title=document.createElement('span'); title.className='fw-semibold'; title.textContent=cleanLabel?.textContent.trim()||field.name;
   const detail=document.createElement('span'); detail.className='ms-2'; detail.textContent=label?.querySelector('.form-control-feedback')?.textContent.trim()||'';
   link.className='btn btn-link d-block text-start py-0 px-1'; link.append(title,detail);
   link.addEventListener('click',()=>{if(tab)tab.click();field.focus()}); summary.append(link);
  }
  for(const [key, error] of serverErrors){
   const field=[...form.elements].find(e=>e.name==='config_'+key&&!e.disabled);
   const panel=field?.closest('[role=tabpanel]');
   const tab=panel&&[...document.querySelectorAll('[aria-controls]')].find(t=>t.getAttribute('aria-controls')===panel.id);
   if(tab)tab.dataset.uddeimErrors=String(Number(tab.dataset.uddeimErrors||0)+1);
   const link=document.createElement(field?'button':'div');
   if(field){link.type='button';link.className='btn btn-link d-block text-start py-0 px-1';link.addEventListener('click',()=>{if(tab)tab.click();field.focus()});}
   const title=document.createElement('span');title.className='fw-semibold';title.textContent=error.label;
   const detail=document.createElement('span');detail.className='ms-2';detail.textContent=error.message;
   link.append(title,detail);summary.append(link);
  }
  document.querySelectorAll('[data-uddeim-errors]').forEach(t=>{const badge=document.createElement('span');badge.className='badge bg-danger ms-1 uddeim-error-count';badge.textContent=t.dataset.uddeimErrors;t.append(badge);});
 };
 document.querySelector('#toolbar-save')?.addEventListener('click',()=>{attempted=true;serverErrors.clear();refresh()});
 form.addEventListener('joomla:showon-hide',()=>{if(attempted)refresh()});
 form.addEventListener('input',e=>{if(e.target.name?.startsWith('config_')){const removed=serverErrors.delete(e.target.name.slice(7));if(attempted&&!e.target.disabled)validator.validate(e.target);if(attempted||removed)refresh()}});

        // Restore only representable values into controls, never into the stored config.
        for (const [key, value] of Object.entries(Joomla.getOptions('uddeim.validationDraft', {}))) {
            const controls = [...form.elements].filter(e => e.name === 'config_' + key);
            const radio = controls.find(e => e.type === 'radio' && e.value === value);
            if (radio) { radio.checked = true; radio.dispatchEvent(new Event('change', {bubbles:true})); }
            else if (controls.length === 1) {
                const field = controls[0];
                if (field.type === 'text' || field.type === 'number' || (field.tagName === 'SELECT' && [...field.options].some(o => o.value === value))) {
                    field.value = value;
                    field.dispatchEvent(new Event('change', {bubbles:true}));
                }
            }
        }
        refresh();
        const toolbar = document.querySelector('#toolbar-save');
        if (toolbar) toolbar.addEventListener('click', () => {
            const field = form.querySelector('[aria-invalid="true"]');
            if (!field) return;
            const panel = field.closest('[role="tabpanel"]');
            if (panel && panel.id && !field.getClientRects().length) {
                const tab = [...document.querySelectorAll('[aria-controls]')].find(el => el.getAttribute('aria-controls') === panel.id);
                if (tab) tab.click();
            }
            field.focus({preventScroll:true});
            summary.scrollIntoView({block:'nearest'});
        });
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once: true});
    else init();
})();
JS, [], [], ['form.validate']);

	global $oldsetting_longwaitingemail,$configversion,$versionstring;

    $database = uddeIMgetDatabase();
    require_once __DIR__.'/UnicodeSchemaMigration.php';
    $unicodeCount = null;
    try { $unicodeCount = count(UddeimUnicodeSchemaMigration::inspect($database)); }
    catch (\Throwable $e) { /* Keep settings accessible; no database details. */ }
    $unicodeStatus = $unicodeCount === null ? 'COM_UDDEIM_UNICODE_REVIEW' : ($unicodeCount ? 'COM_UDDEIM_UNICODE_PENDING' : 'COM_UDDEIM_UNICODE_READY');

	// Check for Attachment plugin
	$plugin_attachment = 0;
	if (uddeIMcheckVersionPlugin('attachment'))
		$plugin_attachment = 1;

	// Check for RSS plugin
	$plugin_rss = 0;
	if (uddeIMcheckVersionPlugin('rss'))
		$plugin_rss = 1;

	// Check for Public Frontend plugin
	$plugin_public = 0;
	if (uddeIMcheckVersionPlugin('pfrontend'))
		$plugin_public = 1;

	// Check for Spamcontrol plugin
	$plugin_spamcontrol = 0;
	if (uddeIMcheckVersionPlugin('spamcontrol'))
		$plugin_spamcontrol = 1;

	// Check for Message Center plugin
	$plugin_mcp = 0;
	if (uddeIMcheckVersionPlugin('mcp'))
		$plugin_mcp = 1;

	// Check for Postbox plugin
	$plugin_postbox = 0;
	if (uddeIMcheckVersionPlugin('postbox'))
		$plugin_postbox = 1;

	$is_cbe2 = uddeIMcheckCBE2();
	$is_cbe  = uddeIMcheckCBE();
	$is_aup  = uddeIMcheckAUP();
    $is_cb   = uddeIMcheckCB();
    $is_fb   = uddeIMcheckFB();
    $is_ag   = uddeIMcheckAG();
	$is_ku	 = uddeIMcheckKU();
	$is_nb	 = uddeIMcheckNB();
	$is_js	 = uddeIMcheckJS();
	$is_cm	 = uddeIMcheckCM();
	
	if(!$config->emn_body_nomessage)
		$config->emn_body_nomessage=_UDDEIM_EMN_BODY_NOMESSAGE;
	
	if(!$config->emn_body_withmessage)
		$config->emn_body_withmessage=_UDDEIM_EMN_BODY_WITHMESSAGE;
	
	if(!$config->emn_forgetmenot)
		$config->emn_forgetmenot=_UDDEIM_EMN_FORGETMENOT;
	
	if(!$config->export_format)
		$config->export_format=_UDDEIM_EXPORT_FORMAT;
	
	$oldsetting_allowarchive = $config->allowarchive;
	$oldsetting_longwaitingemail = $config->longwaitingemail;

?>

  <form action="<?php echo uddeIMredirectIndex(); ?>" method="POST" name="adminForm" id="adminForm" class="form-validate">
  <input type="hidden" name="oldsetting_allowarchive" value="<?php echo $oldsetting_allowarchive; ?>" />
  <input type="hidden" name="oldsetting_longwaitingemail" value="<?php echo $oldsetting_longwaitingemail; ?>" />
  <input type="hidden" name="config_quotedivider" value="<?php echo $config->quotedivider; ?>" />
  <input type="hidden" name="config_forgetmenotstart" value="<?php echo $config->forgetmenotstart; ?>" />

  <div align="center">
  <table cellpadding="4" cellspacing="0" border="0" width="100%">
  <tr>
    <td class="sectionname" align="left">
      <h3><?php echo _UDDEADM_SETTINGS; ?></h3>
    </td>
    <td align="left" width="50%">
    <?php
        if (!$config->emailtrafficenabled) {
		echo "<span class='alert bg-warning' style='color: red; padding: 3px 8px'>"._UDDEADM_EMAILSTOPPED."</span>";
		}
    ?>
    </td>
    <td align="right" width="10%">
            <img align="middle" style="display: inline; border:1px solid lightgray;" src="<?php echo uddeIMgetPath('live_site')."/components/com_uddeim/templates/images/uddeim_logo.png"; ?>" width="150" height="75" />
    </td></tr>
    <tr>
    <td width="100%" colspan="3">
            <?php
        echo '<p>'.Text::_('COM_UDDEIM_CONFIG_STORAGE_DATABASE').'</p>';
        if ($unicodeCount > 0) {
            echo '<div class="border rounded p-3 mb-3 text-start" role="status">';
            echo '<p class="fw-bold mb-2">'.htmlspecialchars(Text::_('COM_UDDEIM_UNICODE_NOTICE'), ENT_QUOTES, 'UTF-8').'</p>';
            foreach (['COM_UDDEIM_UNICODE_PENDING', 'COM_UDDEIM_UNICODE_EFFECT', 'COM_UDDEIM_UNICODE_ONLINE'] as $unicodeText) {
                echo '<p class="mb-2">'.htmlspecialchars(Text::_($unicodeText), ENT_QUOTES, 'UTF-8').'</p>';
            }
            echo '<p class="small mb-2">'.htmlspecialchars(Text::sprintf('COM_UDDEIM_UNICODE_TABLES', $unicodeCount), ENT_QUOTES, 'UTF-8').'</p>';
            echo '<div class="d-flex justify-content-end"><a class="btn btn-primary text-decoration-none" href="'.htmlspecialchars(uddeIMredirectIndex().'?option=com_uddeim&task=unicodemaintenance', ENT_QUOTES, 'UTF-8').'">'.htmlspecialchars(Text::_('COM_UDDEIM_UNICODE_CONVERT'), ENT_QUOTES, 'UTF-8').'</a></div></div>';
        } elseif ($unicodeCount === null) {
            echo '<p class="alert alert-warning">'.htmlspecialchars(Text::_($unicodeStatus), ENT_QUOTES, 'UTF-8').'</p>';
        }

		$ret = uddeIMcheckForValidDB($option, $task, $uddeimversion, $config);
		if (!$ret)
			echo "<p><b><span style='color: red;'>"._UDDEADM_UPDATEYOURDB."</span></b></p>";

	?>
    </td></tr>
    <tr>
    <td>
    <?php
			$plugin_error = 0;
			if (uddeIMcheckPlugin('poxtbox'))
				if (!uddeIMcheckVersionPlugin('postbox'))
					$plugin_error = 1;
			if (uddeIMcheckPlugin('mcp'))
				if (!uddeIMcheckVersionPlugin('mcp'))
					$plugin_error = 1;
			if (uddeIMcheckPlugin('spamcontrol'))
				if (!uddeIMcheckVersionPlugin('spamcontrol'))
					$plugin_error = 1;
			if (uddeIMcheckPlugin('rss'))
				if (!uddeIMcheckVersionPlugin('rss'))
					$plugin_error = 1;
			if (uddeIMcheckPlugin('pfrontend'))
				if (!uddeIMcheckVersionPlugin('pfrontend'))
					$plugin_error = 1;
			if (uddeIMcheckPlugin('attachment'))
				if (!uddeIMcheckVersionPlugin('attachment'))
					$plugin_error = 1;

			if ($plugin_error) {
                echo "<span style='padding: 12px'>"._UDDEADM_VERSIONCHECK_INFO."</span>";
                echo "</td><td>";
                if (!uddeIMcheckVersionPlugin('postbox'))
					echo "<span style='color: red; padding: 3px'>"._UDDEADM_OOD_PB."</span><br />";
				if (!uddeIMcheckVersionPlugin('mcp'))
					echo "<span style='color: red; padding: 3px'>"._UDDEADM_OOD_MCP."</span><br />";
				if (!uddeIMcheckVersionPlugin('spamcontrol'))
					echo "<span style='color: red; padding: 3px'>"._UDDEADM_OOD_ASC."</span><br />";
				if (!uddeIMcheckVersionPlugin('rss'))
					echo "<span style='color: red; padding: 3px'>"._UDDEADM_OOD_RSS."</span><br />";
				if (!uddeIMcheckVersionPlugin('pfrontend'))
					echo "<span style='color: red; padding: 3px'>"._UDDEADM_OOD_PF."</span><br />";
				if (!uddeIMcheckVersionPlugin('attachment'))
					echo "<span style='color: red; padding: 3px'>"._UDDEADM_OOD_A."</span><br />";
            }
        ?>
	</td></tr>
    <tr>
    <td colspan="3">                                            
        <span class="alert alert-info" style="display:<?php echo (uddeIMgetItemidComponent('com_uddeim',$config) ? 'none' : 'block'); ?>"><?php echo _UDDEIM_MENUINFO; ?></span>
    </td></tr>
    <tr>
    <td colspan="3">
        <?php
            if ( $plugin_spamcontrol || $plugin_mcp )
				echo "<span style='padding: 12px'>"._UDDEADM_INFORMATION."</span>";

			if ($plugin_mcp) {
				$sql  = "SELECT count(id) FROM `#__uddeim` WHERE `delayed`!=0";
				$database->setQuery($sql);
				$temp = (int)$database->loadResult();
				echo "<a class='btn btn".($temp ? '-' : '-outline-')."info' href='".uddeIMredirectIndex()."?option=com_uddeim&task=mcp'>"._UDDEADM_MCP_STAT."&ensp;<b class='badge bg-danger'>&ensp;".$temp."&ensp;</b></a> ";
			}

			if ($plugin_spamcontrol) {
				$sql  = "SELECT count(a.id) FROM `#__uddeim_spam` AS a LEFT JOIN `#__uddeim` AS b ON a.mid = b.id";
				$database->setQuery($sql);
				$temp = (int)$database->loadResult();
				echo "<a class='btn btn".($temp ? '-' : '-outline-')."danger' style='margin:8px 0' href='".uddeIMredirectIndex()."?option=com_uddeim&task=spamcontrol'>"._UDDEADM_SPAMCONTROL_STAT."&ensp;<b class='badge bg-info'>&ensp;".$temp."&ensp;</b></a>";
			}
        ?>
    </td></tr>
    </table>
  </div><br />

<?php	
	$adminstyle = ' style="border-top:1px solid lightgray; padding-top:1em"';

	if (uddeIMcheckJversion()>=15) {	// not J5 - was Joomla 3.0, bug (not) fixed in Joomla 3.1
		echo '<ul class="nav nav-tabs" id="submenu">';
		echo ' <li class="active"><a data-toggle="tab" href="#home">'._UDDEADM_MESSAGES.'</a></li>';
		echo ' <li><a data-toggle="tab" href="#display-tab">'._UDDEADM_DISPLAY.'</a></li>';
		echo ' <li><a data-toggle="tab" href="#delete-tab">'._UDDEADM_DELETIONS.'</a></li>';
		echo ' <li><a data-toggle="tab" href="#integration-tab">'._UDDEADM_INTEGRATION.'</a></li>';
		echo ' <li><a data-toggle="tab" href="#email-tab">'._UDDEADM_EMAIL.'</a></li>';
		echo ' <li><a data-toggle="tab" href="#block-tab">'._UDDEADM_BLOCK.'</a></li>';
		echo ' <li><a data-toggle="tab" href="#archive-tab">'._UDDEADM_ARCHIVE.'</a></li>';
		echo ' <li><a data-toggle="tab" href="#date-tab">'._UDDEADM_DATESETTINGS.'</a></li>';
		if ($plugin_public)
			echo ' <li><a data-toggle="tab" href="#public-tab">'._UDDEADM_PUBLIC.'</a></li>';
		echo ' <li><a data-toggle="tab" href="#system-tab">'._UDDEADM_SYSTEM.'</a></li>';
		if ($config->pmsimportdone<=1)
			echo ' <li><a data-toggle="tab" href="#import-tab">'._UDDEADM_IMPORT.'</a></li>';
		echo ' <li><a data-toggle="tab" href="#maintenance-tab">'._UDDEADM_MAINTENANCE.'</a></li>';
		echo ' <li><a data-toggle="tab" href="#about-tab">'._UDDEADM_ABOUT.'</a></li>';
		echo '</ul>';
	}

	// ==================MESSAGES======================================================================================

	$tabs = new mosTabs( 1 );
	$tabs->startPane( "uddeim" );
	$tabs->startTab(_UDDEADM_MESSAGES,"home");

?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim" id="adminForm">
			<?php
                require_once __DIR__ . '/ConfigForm.php';
                $labels = ['maxlength' => [_UDDEADM_MAXLENGTH_HEAD, _UDDEADM_MAXLENGTH_EXP], 'allowemoji' => [Text::_('COM_UDDEIM_EMOJI_ENABLE'), Text::_('COM_UDDEIM_EMOJI_ENABLE_DESC')]];
                $binarySmileys = true;
                foreach (['allowsmile', 'animated', 'animatedex'] as $key) {
                    $binarySmileys = $binarySmileys && in_array((string) $config->$key, ['0', '1'], true);
                }
                if ($binarySmileys) {
                    $labels += ['allowsmile' => [_UDDEADM_ALLOWSMILE_HEAD, _UDDEADM_ALLOWSMILE_EXP], 'animated' => [_UDDEADM_ANIMATED_HEAD, _UDDEADM_ANIMATED_EXP], 'animatedex' => [_UDDEADM_ANIMATEDEX_HEAD, _UDDEADM_ANIMATEDEX_EXP]];
                }
                $binaryReminder = in_array((string) $config->longwaitingemail, ['0', '1'], true);
                if ($binaryReminder) $labels['longwaitingdays'] = [_UDDEADM_LONGWAITINGDAYS_HEAD, _UDDEADM_LONGWAITINGDAYS_EXP];
                $labels['showtitle'] = [_UDDEADM_SHOWTITLE_HEAD, _UDDEADM_SHOWTITLE_EXP];
                $labels['showsettingslink'] = [_UDDEADM_SHOWSETTINGSLINK_HEAD, _UDDEADM_SHOWSETTINGSLINK_EXP];
                if (in_array((string) $config->replytext, ['0', '1'], true)) $labels['replytext'] = [_UDDEADM_REPLYTEXT_HEAD, _UDDEADM_REPLYTEXT_EXP];
                if (in_array((string) $config->replytruncate, ['0', '1'], true)) $labels['replytruncate'] = [_UDDEADM_TRUNCATE_HEAD, _UDDEADM_TRUNCATE_EXP];
                if (in_array((string) $config->showtextcounter, ['0', '1'], true)) $labels['showtextcounter'] = [_UDDEADM_SHOWTEXTCOUNTER_HEAD, _UDDEADM_SHOWTEXTCOUNTER_EXP];
                if (in_array((string) $config->trashoriginal, ['0', '1'], true)) $labels['trashoriginal'] = [_UDDEADM_TRASHORIGINAL_HEAD, _UDDEADM_TRASHORIGINAL_EXP];
                if (in_array((string) $config->trashoriginalsent, ['0', '1'], true)) $labels['trashoriginalsent'] = [_UDDEADM_TRASHORIGINALSENT_HEAD, _UDDEADM_TRASHORIGINALSENT_EXP];
                if (in_array((string) $config->allowcopytome, ['0', '1'], true)) $labels['allowcopytome'] = [_UDDEADM_COPYTOME_HEAD, _UDDEADM_COPYTOME_EXP];
                if (in_array((string) $config->allowforwards, ['0', '1'], true)) $labels['allowforwards'] = [_UDDEADM_ALLOWFORWARDS_HEAD, _UDDEADM_ALLOWFORWARDS_EXP];
                if (in_array((string) $config->addccline, ['0', '1'], true)) $labels['addccline'] = [_UDDEADM_CC_HEAD, _UDDEADM_CC_EXP];
                $labels['allowbb'] = [_UDDEADM_ALLOWBB_HEAD, _UDDEADM_ALLOWBB_EXP];
                $labels['realnames'] = [_UDDEADM_NAMESTEXT, _UDDEADM_NAMESDESC];
                $labels['separator'] = [_UDDEADM_SEPARATOR_HEAD, _UDDEADM_SEPARATOR_EXP];
                $nativeRecipients = in_array((string) $config->allowmultiplerecipients, ['0', '1'], true)
                    && in_array((string) $config->allowmultipleuser, ['0', '1'], true)
                    && preg_match('/^(0|[1-9][0-9]*)$/D', (string) $config->maxrecipients)
                    && preg_match('/^[1-9][0-9]*$/D', (string) $config->maxonlists);
                if ($nativeRecipients) {
                    $labels['allowmultiplerecipients'] = [_UDDEADM_ALLOWMULTIPLERECIPIENTS_HEAD, _UDDEADM_ALLOWMULTIPLERECIPIENTS_EXP];
                    $labels['maxrecipients'] = [_UDDEADM_MAXRECIPIENTS_HEAD, _UDDEADM_MAXRECIPIENTS_EXP];
                    $labels['allowmultipleuser'] = [_UDDEADM_ALLOWMULTIPLEUSER_HEAD, _UDDEADM_ALLOWMULTIPLEUSER_EXP];
                    $labels['enablelists'] = [_UDDEADM_ENABLELISTS_HEAD, _UDDEADM_ENABLELISTS_EXP];
                    $labels['maxonlists'] = [_UDDEADM_MAXONLISTS_HEAD, _UDDEADM_MAXONLISTS_EXP];
                }
                $nativeRestrictions = ($is_js || $is_cb || $is_cbe)
                    && in_array((string) $config->restrictcon, ['0', '1', '2', '3'], true)
                    && in_array((string) $config->restrictrem, ['0', '1'], true);
                if ($nativeRestrictions) {
                    $labels['restrictcon'] = [_UDDEADM_RESTRICTCON_HEAD, _UDDEADM_RESTRICTCON_EXP];
                    $labels['restrictrem'] = [_UDDEADM_RESTRICTREM_HEAD, _UDDEADM_RESTRICTREM_EXP];
                }
                $labels['showmenuicons'] = [_UDDEADM_SHOWMENUICONS1_HEAD, _UDDEADM_SHOWMENUICONS1_EXP];
                $labels['enablefilter'] = [_UDDEADM_FILTER_HEAD, _UDDEADM_FILTER_EXP];
                if (in_array((string) $config->showmenucount, ['0', '1'], true)) $labels['showmenucount'] = [_UDDEADM_SHOWMENUCOUNT_HEAD, _UDDEADM_SHOWMENUCOUNT_EXP];
                if (in_array((string) $config->actionicons, ['0', '1'], true)) $labels['actionicons'] = [_UDDEADM_SHOWACTIONICONS_HEAD, _UDDEADM_SHOWACTIONICONS_EXP];
                if (in_array((string) $config->bottomlineicons, ['0', '1'], true)) $labels['bottomlineicons'] = [_UDDEADM_SHOWBOTTOMICONS_HEAD, _UDDEADM_SHOWBOTTOMICONS_EXP];
                if (in_array((string) $config->showabout, ['0', '1'], true)) $labels['showabout'] = [_UDDEADM_SHOWABOUT_HEAD, _UDDEADM_SHOWABOUT_EXP];
                if (in_array((string) $config->showhelp, ['0', '1'], true)) $labels['showhelp'] = [_UDDEADM_SHOWHELP_HEAD, _UDDEADM_SHOWHELP_EXP];
                if (in_array((string) $config->allowflagged, ['0', '1'], true)) $labels['allowflagged'] = [_UDDEADM_ALLOWFLAGGED_HEAD, _UDDEADM_ALLOWFLAGGED_EXP];
                if (in_array((string) $config->enablereply, ['0', '1'], true)) $labels['enablereply'] = [_UDDEADM_PMNAV_HEAD, _UDDEADM_PMNAV_EXP];
                if (in_array((string) $config->enablesort, ['0', '1'], true)) $labels['enablesort'] = [_UDDEADM_ENABLESORT_HEAD, _UDDEADM_ENABLESORT_EXP];
                if (preg_match('/^(0|[1-9][0-9]*)$/D', (string) $config->perpage) && $config->perpage >= 0) $labels['perpage'] = [_UDDEADM_PERPAGE_HEAD, _UDDEADM_PERPAGE_EXP];
                if (preg_match('/^(0|[1-9][0-9]*)$/D', (string) $config->firstwordsinbox) && $config->firstwordsinbox >= 8 && $config->firstwordsinbox <= 1024) $labels['firstwordsinbox'] = [_UDDEADM_FIRSTWORDSINBOX_HEAD, _UDDEADM_FIRSTWORDSINBOX_EXP];
                if (preg_match('/^(0|[1-9][0-9]*)$/D', (string) $config->width) && $config->width >= 0) $labels['width'] = [_UDDEADM_WIDTH_HEAD, _UDDEADM_WIDTH_EXP];
                if (in_array((string) $config->useautocomplete, ['0', '1'], true) && in_array((string) $config->searchinstring, ['0', '1'], true)) {
                    $labels['useautocomplete'] = [_UDDEADM_USEAUTOCOMPLETE_HEAD, _UDDEADM_USEAUTOCOMPLETE_EXP];
                    $labels['searchinstring'] = [_UDDEADM_SEARCHINSTRING_HEAD, _UDDEADM_SEARCHINSTRING_EXP];
                }
                $labels['modeshowallusers'] = [_UDDEADM_MODESHOWALLUSERS_HEAD, _UDDEADM_MODESHOWALLUSERS_EXP];
                $labels['restrictallusers'] = [_UDDEADM_RESTRALLUSERS_HEAD, _UDDEADM_RESTRALLUSERS_EXP];
                $labels['hideallusers'] = [_UDDEADM_HIDEALLUSERS_HEAD, _UDDEADM_HIDEALLUSERS_EXP];
                $labels['templatedir'] = [_UDDEADM_TEMPLATEDIR_HEAD, _UDDEADM_TEMPLATEDIR_EXP];
                $templateNames = DatabaseConfigWriter::policy()['templatedir']['values'];
                if (preg_match('/^(0|[1-9][0-9]*)$/D', (string) $config->cols) && $config->cols >= 10 && preg_match('/^(0|[1-9][0-9]*)$/D', (string) $config->rows) && $config->rows >= 1) {
                    $labels['cols'] = [Text::_('COM_UDDEIM_CONFIG_COLS'), ''];
                    $labels['rows'] = [Text::_('COM_UDDEIM_CONFIG_ROWS'), ''];
                }
                if (in_array((string) $config->showonline, ['0', '1'], true)) $labels['showonline'] = [_UDDEADM_SHOWONLINE_HEAD, _UDDEADM_SHOWONLINE_EXP];
                if (in_array((string) $config->allowpopup, ['0', '1'], true)) $labels['allowpopup'] = [_UDDEADM_POPUP_HEAD, _UDDEADM_POPUP_EXP];
                if (in_array((string) $config->popupdefault, ['0', '1'], true)) $labels['popupdefault'] = [_UDDEADM_POPUPDEFAULT_HEAD, _UDDEADM_POPUPDEFAULT_EXP];
                if (in_array((string) $config->inboxlimit, ['0', '1'], true)) $labels['inboxlimit'] = [_UDDEADM_INBOXLIMIT_HEAD, _UDDEADM_INBOXLIMIT_EXP];
                if (in_array((string) $config->showinboxlimit, ['0', '1'], true)) $labels['showinboxlimit'] = [_UDDEADM_SHOWINBOXLIMIT_HEAD, _UDDEADM_SHOWINBOXLIMIT_EXP];
                $labels['allowemailnotify'] = [_UDDEADM_ALLOWEMAILNOTIFY_HEAD, _UDDEADM_ALLOWEMAILNOTIFY_EXP];
                $labels['notifydefault'] = [_UDDEADM_NOTIFYDEFAULT_HEAD, _UDDEADM_NOTIFYDEFAULT_EXP];
                $labels['emailwithmessage'] = [_UDDEADM_EMAILWITHMESSAGE_HEAD, _UDDEADM_EMAILWITHMESSAGE_EXP];
                if (preg_match('/^(0|[1-9][0-9]*)$/D', (string) $config->ReadMessagesLifespan) && $config->ReadMessagesLifespan >= 1 && $config->ReadMessagesLifespan <= 60000) $labels['ReadMessagesLifespan'] = [_UDDEADM_DELETEREADAFTER_HEAD, _UDDEADM_DELETEREADAFTER_EXP];
                if (in_array((string) $config->ReadMessagesLifespanNote, ['0', '1'], true)) $labels['ReadMessagesLifespanNote'] = [_UDDEADM_DELETEREADAFTERNOTE_HEAD, _UDDEADM_DELETEREADAFTERNOTE_EXP];
                if (preg_match('/^(0|[1-9][0-9]*)$/D', (string) $config->UnreadMessagesLifespan) && $config->UnreadMessagesLifespan >= 1 && $config->UnreadMessagesLifespan <= 60000) $labels['UnreadMessagesLifespan'] = [_UDDEADM_DELETEUNREADAFTER_HEAD, _UDDEADM_DELETEUNREADAFTER_EXP];
                if (in_array((string) $config->UnreadMessagesLifespanNote, ['0', '1'], true)) $labels['UnreadMessagesLifespanNote'] = [_UDDEADM_DELETEUNREADAFTERNOTE_HEAD, _UDDEADM_DELETEUNREADAFTERNOTE_EXP];
                if (preg_match('/^(0|[1-9][0-9]*)$/D', (string) $config->SentMessagesLifespan) && $config->SentMessagesLifespan >= 1 && $config->SentMessagesLifespan <= 60000) $labels['SentMessagesLifespan'] = [_UDDEADM_DELETESENTAFTER_HEAD, _UDDEADM_DELETESENTAFTER_EXP];
                if (in_array((string) $config->SentMessagesLifespanNote, ['0', '1'], true)) $labels['SentMessagesLifespanNote'] = [_UDDEADM_DELETESENTAFTERNOTE_HEAD, _UDDEADM_DELETESENTAFTERNOTE_EXP];
                if (preg_match('/^(0|[1-9][0-9]*)(?:\.[0-9]{1,6})?$/D', (string) $config->TrashLifespan) && $config->TrashLifespan >= 0.01 && $config->TrashLifespan <= 60000) $labels['TrashLifespan'] = [_UDDEADM_DELETETRASHAFTER_HEAD, _UDDEADM_DELETETRASHAFTER_EXP];
                if (in_array((string) $config->TrashLifespanNote, ['0', '1'], true)) $labels['TrashLifespanNote'] = [_UDDEADM_DELETETRASHAFTERNOTE_HEAD, _UDDEADM_DELETETRASHAFTERNOTE_EXP];
                $labels['autocompleter'] = [_UDDEADM_AUTOCOMPLETER_HEAD, _UDDEADM_AUTOCOMPLETER_EXP];
                $labels['autocompletestart'] = [_UDDEADM_AUTOCOMPLETESTART_HEAD, _UDDEADM_AUTOCOMPLETESTART_EXP];
                $labels['autoresponder'] = [_UDDEADM_AUTORESPONDER_HEAD, _UDDEADM_AUTORESPONDER_EXP];
                $labels['autoforward'] = [_UDDEADM_AUTOFORWARD_HEAD, _UDDEADM_AUTOFORWARD_EXP];
                $labels['emn_sendername'] = [_UDDEADM_EMN_SENDERNAME_HEAD, _UDDEADM_EMN_SENDERNAME_EXP];
                if (in_array((string) $config->encodeheader, ['0', '1'], true)) $labels['encodeheader'] = [_UDDEADM_ENCODEHEADER_HEAD, _UDDEADM_ENCODEHEADER_EXP];
                if (in_array((string) $config->dontsefmsglink, ['0', '1'], true)) $labels['dontsefmsglink'] = [_UDDEADM_DONTSEFMSGLINK_HEAD, _UDDEADM_DONTSEFMSGLINK_EXP];
                if (preg_match('/^(0|[1-9][0-9]*)(?:\.[0-9]{1,6})?$/D', (string) $config->waitdays) && $config->waitdays >= 0 && $config->waitdays <= 360) $labels['waitdays'] = [_UDDEADM_WAITDAYS_HEAD, _UDDEADM_WAITDAYS_EXP];
                $labels['datumsformat'] = [_UDDEADM_DATEFORMAT_HEAD, _UDDEADM_DATEFORMAT_EXP];
                $labels['ldatumsformat'] = [_UDDEADM_LDATEFORMAT_HEAD, _UDDEADM_LDATEFORMAT_EXP];
                $temp = _UDDEADM_EMN_SENDERMAIL_EXP;
				if ($config->mailsystem==1) {	// mosMail
					if (preg_match("/[\w\.\-]+@\w+[\w\.\-]*?\.\w+/", $config->emn_sendermail )==false) {
						$temp .= _UDDEADM_EMN_SENDERMAIL_WARNING;
					}
				}
                $labels['emn_sendermail'] = [_UDDEADM_EMN_SENDERMAIL_HEAD, $temp];
                if (preg_match('/^(0|[1-9][0-9]*)$/D', (string) $config->maxarchive) && $config->maxarchive >= 10) $labels['maxarchive'] = [_UDDEADM_MAXARCHIVE_HEAD, _UDDEADM_MAXARCHIVE_EXP];
                $labels['sysm_username'] = [_UDDEADM_SYSM_USERNAME_HEAD, _UDDEADM_SYSM_USERNAME_EXP];
                $labels['connex_listbox'] = [_UDDEADM_CONLISTBOX, _UDDEADM_CONLISTBOXDESC];
                if (preg_match('/^(0|[1-9][0-9]*)$/D', (string) $config->avatarw) && $config->avatarw >= 0 && preg_match('/^(0|[1-9][0-9]*)$/D', (string) $config->avatarh) && $config->avatarh >= 0) {
                    $labels['avatarw'] = [Text::_('COM_UDDEIM_CONFIG_AVATAR_WIDTH'), ''];
                    $labels['avatarh'] = [Text::_('COM_UDDEIM_CONFIG_AVATAR_HEIGHT'), ''];
                }
                $labels['postboxfull'] = [_UDDEADM_POSTBOXFULL_HEAD, _UDDEADM_POSTBOXFULL_EXP];
                if (in_array((string) $config->postboxavatars, ['0', '1'], true)) $labels['postboxavatars'] = [_UDDEADM_POSTBOXAVATARS_HEAD, _UDDEADM_POSTBOXAVATARS_EXP];
                if (in_array((string) $config->showlistattachment, ['0', '1'], true)) $labels['showlistattachment'] = [_UDDEADM_SHOWLISTATTACHMENT_HEAD, _UDDEADM_SHOWLISTATTACHMENT_EXP];
                if (preg_match('/^(0|[1-9][0-9]*)$/D', (string) $config->maxsizeattachment) && $config->maxsizeattachment >= 0) $labels['maxsizeattachment'] = [_UDDEADM_MAXSIZEATTACHMENT_HEAD, _UDDEADM_MAXSIZEATTACHMENT_EXP];
                if (preg_match('/^(0|[1-9][0-9]*)$/D', (string) $config->rsslimit) && $config->rsslimit >= 0) $labels['rsslimit'] = [_UDDEADM_RSSLIMIT_HEAD, _UDDEADM_RSSLIMIT_EXP];
                if (in_array((string) $config->showigoogle, ['0', '1'], true)) $labels['showigoogle'] = [_UDDEADM_SHOWIGOOGLE_HEAD, _UDDEADM_SHOWIGOOGLE_EXP];
                $labels['languagecharset'] = [_UDDEADM_LANGUAGECHARSET_HEAD, _UDDEADM_LANGUAGECHARSET_EXP];
                if (in_array((string) $config->stime, ['0', '1'], true)) $labels['stime'] = [_UDDEADM_STIME_HEAD, _UDDEADM_STIME_EXP];
                $labels['gravatard'] = [_UDDEADM_GRAVATARD_HEAD, _UDDEADM_GRAVATARD_EXP];
                $labels['gravatarr'] = [_UDDEADM_GRAVATARR_HEAD, _UDDEADM_GRAVATARR_EXP];
                $labels['badwords'] = [_UDDEADM_BADWORDS_HEAD, _UDDEADM_BADWORDS_EXP];
                if (in_array((string) $config->showgroups, ['0', '1'], true)) $labels['showgroups'] = [_UDDEADM_SHOWGROUPS_HEAD, _UDDEADM_SHOWGROUPS_EXP];
                $labels['allowsysgm'] = [_UDDEADM_ALLOWTOALL2_HEAD, _UDDEADM_ALLOWTOALL2_EXP];
                if (in_array((string) $config->blockalert, ['0', '1'], true)) $labels['blockalert'] = [_UDDEADM_BLOCKALERT_HEAD, _UDDEADM_BLOCKALERT_EXP];
                if (in_array((string) $config->blocksystem, ['0', '1'], true)) $labels['blocksystem'] = [_UDDEADM_BLOCKSYSTEM_HEAD, _UDDEADM_BLOCKSYSTEM_EXP];
                if (in_array((string) $config->checkbanned, ['0', '1'], true)) $labels['checkbanned'] = [_UDDEADM_CBBANNED_HEAD, _UDDEADM_CBBANNED_EXP];
                if (preg_match('/^(0|[1-9][0-9]*)$/D', (string) $config->timedelay) && $config->timedelay >= 0) $labels['timedelay'] = [_UDDEADM_TIMEDELAY_HEAD, _UDDEADM_TIMEDELAY_EXP];
                if (preg_match('/^(0|[1-9][0-9]*)$/D', (string) $config->useitemid) && $config->useitemid >= 0) $labels['useitemid'] = [_UDDEADM_USEITEMID_HEAD, _UDDEADM_USEITEMID_EXP];
                if (preg_match('/^-?(0|[1-9][0-9]*)(?:\.[0-9]{1,6})?$/D', (string) $config->timezone)) $labels['timezone'] = [_UDDEADM_TIMEZONE_HEAD, _UDDEADM_TIMEZONE_EXP];
                $labels['trashrestriction'] = [_UDDEADM_NOTRASHACCESS_HEAD, _UDDEADM_NOTRASHACCESS_EXP];
                if (in_array((string) $config->pubemail, ['0', '1'], true)) $labels['pubemail'] = [_UDDEADM_PUBEMAIL_HEAD, _UDDEADM_PUBEMAIL_EXP];
                $labels['pubfrontenddefault'] = [_UDDEADM_PUBFRONTENDDEF_HEAD, _UDDEADM_PUBFRONTENDDEF_EXP];
                $labels['pubhideallusers'] = [_UDDEADM_PUBHIDEALLUSERS_HEAD, _UDDEADM_PUBHIDEALLUSERS_EXP];
                $labels['pubmodeshowallusers'] = [_UDDEADM_PUBMODESHOWALLUSERS_HEAD, _UDDEADM_PUBMODESHOWALLUSERS_EXP];
                $labels['pubrealnames'] = [_UDDEADM_PUBNAMESTEXT, _UDDEADM_PUBNAMESDESC];
                if (in_array((string) $config->pubreplies, ['0', '1'], true)) $labels['pubreplies'] = [_UDDEADM_PUBREPLYS_HEAD, _UDDEADM_PUBREPLYS_EXP];
                if (in_array((string) $config->pubsearchinstring, ['0', '1'], true)) $labels['pubsearchinstring'] = [_UDDEADM_SEARCHINSTRING_HEAD, _UDDEADM_SEARCHINSTRING_EXP];
                if (in_array((string) $config->pubuseautocomplete, ['0', '1'], true)) $labels['pubuseautocomplete'] = [_UDDEADM_USEAUTOCOMPLETE_HEAD, _UDDEADM_USEAUTOCOMPLETE_EXP];
                $labels['emailtrafficenabled'] = [_UDDEADM_STOPALLEMAIL_HEAD, _UDDEADM_STOPALLEMAIL_EXP];
                $labels['charset'] = [_UDDEADM_CHARSET_HEAD, _UDDEADM_CHARSET_EXP];
                $labels['mailcharset'] = [_UDDEADM_MAILCHARSET_HEAD, _UDDEADM_MAILCHARSET_EXP];
                if (in_array((string) $config->overwriteitemid, ['0', '1'], true)) $labels['overwriteitemid'] = [_UDDEADM_OVERWRITEITEMID_HEAD, _UDDEADM_OVERWRITEITEMID_EXP];
                $labels['adminignitiononly'] = [_UDDEADM_ADMINIGNITIONONLY_HEAD, _UDDEADM_ADMINIGNITIONONLY_EXP];
                $labels['fileadminignitiononly'] = [_UDDEADM_FILEADMINIGNITIONONLY_HEAD, _UDDEADM_FILEADMINIGNITIONONLY_EXP];
                if (in_array((string) $config->allowurltext, ['0', '1'], true)) $labels['allowurltext'] = [_UDDEADM_ALLOWURLTEXT_HEAD, _UDDEADM_ALLOWURLTEXT_EXP];
                if (in_array((string) $config->maxattachments, ['1', '2', '3'], true)) $labels['maxattachments'] = [_UDDEADM_MAXATTACHMENTS_HEAD, _UDDEADM_MAXATTACHMENTS_EXP.uddeIMnoPremium(!$plugin_attachment)];
                $labels['usecaptcha'] = [_UDDEADM_USECAPTCHA_HEAD, _UDDEADM_USECAPTCHA_EXP];
                $labels['captchatype'] = [_UDDEADM_CAPTCHATYPE_HEAD, _UDDEADM_CAPTCHATYPE_EXP];
                if (preg_match('/^[1-8]$/D', (string) $config->captchalen)) $labels['captchalen'] = [_UDDEADM_CAPTCHALEN_HEAD, _UDDEADM_CAPTCHALEN_EXP];
                $labels['hideusers'] = [_UDDEADM_HIDEUSERS_HEAD, _UDDEADM_HIDEUSERS_EXP];
                $labels['pubhideusers'] = [_UDDEADM_PUBHIDEUSERS_HEAD, _UDDEADM_PUBHIDEUSERS_EXP];
                $labels['allowedextensions'] = [_UDDEADM_ALLOWEDEXTENSIONS_HEAD, _UDDEADM_ALLOWEDEXTENSIONS_EXP];
                if (in_array((string) $config->unblockCBconnections, ['0', '1'], true)) $labels['unblockCBconnections'] = [_UDDEADM_UNBLOCKCB_HEAD, _UDDEADM_UNBLOCKCB_EXP];
                if (in_array((string) $config->unprotectdownloads, ['0', '1'], true)) $labels['unprotectdownloads'] = [_UDDEADM_UNPROTECTATTACHMENT_HEAD, _UDDEADM_UNPROTECTATTACHMENT_EXP];
                if (in_array((string) $config->csrfprotection, ['0', '1'], true)) $labels['csrfprotection'] = [_UDDEADM_CSRFPROTECTION_HEAD, _UDDEADM_CSRFPROTECTION_EXP];
                $labels['recaptchapub'] = [_UDDEADM_RECAPTCHAPUB_HEAD, _UDDEADM_RECAPTCHAPUB_EXP];
                $labels['recaptchaprv'] = [_UDDEADM_RECAPTCHAPRV_HEAD, _UDDEADM_RECAPTCHAPRV_EXP];
                $labels['cryptmode'] = [_UDDEADM_USEENCRYPTION, _UDDEADM_USEENCRYPTIONDESC];
                $labels['mailsystem'] = [_UDDEADM_MAILSYSTEM_HEAD, _UDDEADM_MAILSYSTEM_EXP];
                $labels['groupsadmin'] = [_UDDEADM_GROUPSADMIN_HEAD, _UDDEADM_GROUPSADMIN_EXP];
                $labels['groupsspecial'] = [_UDDEADM_GROUPSSPECIAL_HEAD, _UDDEADM_GROUPSSPECIAL_EXP];
                if (in_array((string) $config->allowarchive, ['0', '1'], true)) $labels['allowarchive'] = [_UDDEADM_ALLOWARCHIVE_HEAD, _UDDEADM_ALLOWARCHIVE_EXP];
                if (in_array((string) $config->enabledownload, ['0', '1'], true)) $labels['enabledownload'] = [_UDDEADM_ENABLEDOWNLOAD_HEAD, _UDDEADM_ENABLEDOWNLOAD_EXP];
                if (in_array((string) $config->longwaitingemail, ['0', '1'], true)) $labels['longwaitingemail'] = [_UDDEADM_LONGWAITINGEMAIL_HEAD, _UDDEADM_LONGWAITINGEMAIL_EXP];
                $labels['CBgallery'] = [_UDDEADM_CBGALLERY_HEAD, _UDDEADM_CBGALLERY_EXP];
                $labels['connexallowmultipleuser'] = [_UDDEADM_CBALLOWMULTIPLEUSER_HEAD, _UDDEADM_CBALLOWMULTIPLEUSER_EXP];
                $labels['getpiclink'] = [_UDDEADM_THUMBLISTS_HEAD, _UDDEADM_THUMBLISTS_EXP];
                $labels['gravatar'] = [_UDDEADM_GRAVATAR_HEAD, _UDDEADM_GRAVATAR_EXP];
                $labels['showconnex'] = [_UDDEADM_SHOWCONNEX_HEAD, _UDDEADM_SHOWCONNEX_EXP];
                $labels['enableattachment'] = [_UDDEADM_ENABLEATTACHMENT_HEAD, _UDDEADM_ENABLEATTACHMENT_EXP.uddeIMnoPremium(!$plugin_attachment)];
                $labels['enablepostbox'] = [_UDDEADM_POSTBOX_HEAD, _UDDEADM_POSTBOX_EXP.uddeIMnoPremium(!$plugin_postbox)];
                $labels['reportspam'] = [_UDDEADM_REPORTSPAM_HEAD, _UDDEADM_REPORTSPAM_EXP.uddeIMnoPremium(!$plugin_spamcontrol)];
                $labels['modnewusers'] = [_UDDEADM_MODNEWUSERS_HEAD, _UDDEADM_MODNEWUSERS_EXP.uddeIMnoPremium(!$plugin_mcp)];
                $labels['modpubusers'] = [_UDDEADM_MODPUBUSERS_HEAD, _UDDEADM_MODNEWUSERS_EXP];
                $labels['pubfrontend'] = [_UDDEADM_PUBFRONTEND_HEAD, _UDDEADM_PUBFRONTEND_EXP];
                $labels['enablerss'] = [_UDDEADM_ENABLERSS_HEAD, _UDDEADM_ENABLERSS_EXP.uddeIMnoPremium(!$plugin_rss)];
                $settingsForm = UddeimConfigForm::create($config, $labels, ['cryptmode' => ['4'=>_UDDEADM_CRYPT4, '3'=>_UDDEADM_CRYPT3, '2'=>_UDDEADM_CRYPT2, '1'=>_UDDEADM_CRYPT1, '0'=>_UDDEADM_CRYPT0], 'mailsystem' => ['1'=>_UDDEADM_MAILSYSTEM_MOSMAIL, '0'=>_UDDEADM_MAILSYSTEM_PHPMAIL, '4'=>'php mail - force \r\n [header]'], 'captchatype' => ['0'=>_UDDEADM_CAPTCHA_INTERNAL, '1'=>_UDDEADM_CAPTCHA_NUM, '2'=>_UDDEADM_CAPTCHA_RECAPTCHA2], 'usecaptcha' => ['4'=>_UDDEADM_CAPTCHAF4, '3'=>_UDDEADM_CAPTCHAF3, '2'=>_UDDEADM_CAPTCHAF2, '1'=>_UDDEADM_CAPTCHAF1, '0'=>_UDDEADM_CAPTCHAF0], 'fileadminignitiononly' => ['1' => _UDDEADM_FILEADMINIGNITIONONLY_YES, '0' => _UDDEADM_FILEADMINIGNITIONONLY_NO, '2' => _UDDEADM_FILEADMINIGNITIONONLY_MANUALLY], 'adminignitiononly' => ['1' => _UDDEADM_ADMINIGNITIONONLY_YES, '0' => _UDDEADM_ADMINIGNITIONONLY_NO, '2' => _UDDEADM_ADMINIGNITIONONLY_MANUALLY], 'emailtrafficenabled' => ['0' => _UDDEADM_YES, '1' => _UDDEADM_NO], 'pubrealnames' => ['1' => _UDDEADM_REALNAMES, '0' => _UDDEADM_USERNAMES], 'pubmodeshowallusers' => ['2' => _UDDEADM_MODESHOWALLUSERS_2, '1' => _UDDEADM_MODESHOWALLUSERS_1, '0' => _UDDEADM_MODESHOWALLUSERS_0], 'pubhideallusers' => ['3' => _UDDEADM_HIDEALLUSERS_3, '2' => _UDDEADM_HIDEALLUSERS_2, '1' => _UDDEADM_HIDEALLUSERS_1, '0' => _UDDEADM_HIDEALLUSERS_0], 'pubfrontenddefault' => ['1' => _UDDEADM_PUBDEF1, '0' => _UDDEADM_PUBDEF0], 'trashrestriction' => ['0' => _UDDEADM_NOTRASHACCESS_0, '1' => _UDDEADM_NOTRASHACCESS_1, '2' => _UDDEADM_NOTRASHACCESS_2], 'allowsysgm' => ['2' => _UDDEADM_ALLOWTOALL2_2, '1' => _UDDEADM_ALLOWTOALL2_1, '0' => _UDDEADM_ALLOWTOALL2_0], 'gravatarr' => ['g' => _UDDEADM_GRG, 'pg' => _UDDEADM_GRPG, 'r' => _UDDEADM_GRR, 'x' => _UDDEADM_GRX], 'gravatard' => ['404' => _UDDEADM_GR404, 'mm' => _UDDEADM_GRMM, 'identicon' => _UDDEADM_GRIDENTICON, 'monsterid' => _UDDEADM_GRMONSTERID, 'wavatar' => _UDDEADM_GRWAVATAR, 'retro' => _UDDEADM_GRRETRO, '' => _UDDEADM_GRDEFAULT], 'languagecharset' => ['1' => _UDDEADM_LANGUAGECHARSET_UTF8, '0' => _UDDEADM_LANGUAGECHARSET_DEFAULT], 'postboxfull' => ['2' => _UDDEADM_POSTBOXFULL_2, '1' => _UDDEADM_POSTBOXFULL_1, '0' => _UDDEADM_POSTBOXFULL_0], 'connex_listbox' => [1 => _UDDEADM_LISTBOX, 0 => _UDDEADM_TABLE], 'ldatumsformat' => ['j M, H:i' => '5 Aug, 22:40', 'j. M H:i' => '5. Aug 22:40', 'j. M, H:i' => '5. Aug, 22:40', 'j F, H:i' => '5 August, 22:40', 'j. F H:i' => '5. August 22:40', 'j. F, H:i' => '5. August, 22:40', 'd.M. Y, H:i' => '05.Aug. 2007, 22:40', 'j F Y, H:i' => '5 August 2007, 22:40', 'j. F Y H:i' => '5. August 2007 22:40', 'j. F Y, H:i' => '5. August 2007, 22:40', 'M j, H:i' => 'Aug 5, 22:40', 'M j, h:i a' => 'Aug 5, 10:40 pm', 'F j, Y - H:i' => 'August 5, 2007 - 22:40', 'F j, Y - h:i a' => 'August 5, 2007 - 10:40 pm', 'Y-m-d H:i' => '2007-08-05 22:40', 'm/d/y h:i a' => '08/05/07 10:40 pm', 'D, j M - H:i' => 'Tue, 5 Aug - 22:40', 'D, j. M - H:i' => 'Tue, 5. Aug - 22:40', 'D, M j - H:i' => 'Tue, Aug 5 - 22:40', 'D, M j - h:i a' => 'Tue, Aug 5 - 10:40 pm', 'l, j. F - H:i' => 'Tuesday, 5. August - 22:40', 'l, j. F - h:i a' => 'Tuesday, 5. August - 10:40 pm', 'l, j. F Y - H:i' => 'Tuesday, 5. August 2007 - 22:40', 'l, F j - H:i' => 'Tuesday, August 5 - 22:40', 'l, F j - h:i a' => 'Tuesday, August 5 - 10:40 pm', 'l, F j, Y - H:i' => 'Tuesday, August 5, 2005 - 22:40', 'l, \d\e\n j F Y, H:i' => 'Tuesday, den 5 August 2007, 22:40', 'l, \d\e\n j. F Y, H:i' => 'Tuesday, den 5. August 2007, 22:40'], 'datumsformat' => ['j. n. H:i' => '5. 8. 22:40', 'd.m. H:i' => '05.08. 22:40', 'j.m.y H:i' => '5.08.07 22:40', 'd.m.y H:i' => '05.08.07 22:40', 'd.m.Y, H:i' => '05.08.2007, 22:40', 'j M, H:i' => '5 Aug, 22:40', 'j. M H:i' => '5. Aug 22:40', 'j. M, H:i' => '5. Aug, 22:40', 'j M y, H:i' => '5 Aug 07, 22:40', 'j. M y H:i' => '5. Aug 07 22:40', 'j. M y, H:i' => '5. Aug 07, 22:40', 'M j, H:i' => 'Aug 5, 22:40', 'M j, h:i a' => 'Aug 5, 10:40 pm', 'Y-m-d H:i' => '2007-08-05 22:40', 'm/d/y h:i a' => '08/05/07 10:40 pm'], 'autoforward' => [2 => _UDDEADM_ADMINSONLY, 3 => _UDDEADM_AUTOFORWARD_SPECIAL, 1 => _UDDEADM_YES, 0 => _UDDEADM_NO], 'autoresponder' => [2 => _UDDEADM_ADMINSONLY, 1 => _UDDEADM_YES, 0 => _UDDEADM_NO], 'autocompletestart' => [1 => 1, 2 => 2, 3 => 3], 'autocompleter' => [1 => _UDDEADM_AUTOCOMPLETER_1, 2 => _UDDEADM_AUTOCOMPLETER_2], 'emailwithmessage' => [2 => _UDDEADM_ADDEMAIL_ADMIN, 1 => _UDDEADM_YES, 0 => _UDDEADM_NO], 'notifydefault' => [2 => _UDDEADM_NOTIFYDEF_2, 1 => _UDDEADM_NOTIFYDEF_1, 0 => _UDDEADM_NOTIFYDEF_0], 'allowemailnotify' => [2 => _UDDEADM_ADMINSONLY, 1 => _UDDEADM_YES, 0 => _UDDEADM_NO], 'templatedir' => array_combine($templateNames, $templateNames), 'hideallusers' => [0 => _UDDEADM_HIDEALLUSERS_0, 1 => _UDDEADM_HIDEALLUSERS_1, 2 => _UDDEADM_HIDEALLUSERS_2, 3 => _UDDEADM_HIDEALLUSERS_3], 'restrictallusers' => [0 => _UDDEADM_RESTRALLUSERS_0, 1 => _UDDEADM_RESTRALLUSERS_1, 2 => _UDDEADM_RESTRALLUSERS_2], 'modeshowallusers' => [0 => _UDDEADM_MODESHOWALLUSERS_0, 1 => _UDDEADM_MODESHOWALLUSERS_1, 2 => _UDDEADM_MODESHOWALLUSERS_2], 'enablefilter' => [0 => _UDDEADM_FILTER_P0, 1 => _UDDEADM_FILTER_P1, 2 => _UDDEADM_FILTER_P2, 3 => _UDDEADM_FILTER_P3], 'showmenuicons' => [1 => _UDDEIM_MENUICONS_P1, 2 => _UDDEIM_MENUICONS_P2, 3 => _UDDEIM_MENUICONS_P3, 0 => _UDDEIM_MENUICONS_P0], 'restrictcon' => [3 => _UDDEADM_RESTRICTCON3, 2 => _UDDEADM_RESTRICTCON2, 1 => _UDDEADM_RESTRICTCON1, 0 => _UDDEADM_RESTRICTCON0], 'enablelists' => [3 => _UDDEADM_ENABLELISTS_3, 2 => _UDDEADM_ENABLELISTS_2, 1 => _UDDEADM_ENABLELISTS_1, 0 => _UDDEADM_ENABLELISTS_0], 'separator' => [1 => _UDDEADM_SEPARATOR_P1, 0 => _UDDEADM_SEPARATOR_P0], 'realnames' => [1 => _UDDEADM_REALNAMES, 0 => _UDDEADM_USERNAMES], 'allowbb' => [2 => _UDDEADM_YES, 1 => _UDDEADM_FONTFORMATONLY, 0 => _UDDEADM_NO], 'showsettingslink' => [2 => _UDDEADM_SHOWSETTINGS_ATBOTTOM, 1 => _UDDEADM_YES, 0 => _UDDEADM_NO]]);
                ?>
                <?php echo UddeimConfigForm::renderRow($settingsForm, 'maxlength', _UDDEIM_CHARS); ?>
			<?php if (isset($labels['replytext'])): echo UddeimConfigForm::renderRow($settingsForm, 'replytext'); else: ?><?php uddeIMadmYesNo($config->replytext, 'config_replytext', false, _UDDEADM_REPLYTEXT_HEAD, _UDDEADM_REPLYTEXT_EXP); ?><?php endif; ?>
			<?php if (isset($labels['replytruncate'])): echo UddeimConfigForm::renderRow($settingsForm, 'replytruncate'); else: ?><?php uddeIMadmYesNo($config->replytruncate, 'config_replytruncate', !$config->maxlength, _UDDEADM_TRUNCATE_HEAD, _UDDEADM_TRUNCATE_EXP); ?><?php endif; ?>
			<?php if (isset($labels['showtextcounter'])): echo UddeimConfigForm::renderRow($settingsForm, 'showtextcounter'); else: ?><?php uddeIMadmYesNo($config->showtextcounter, 'config_showtextcounter', !$config->maxlength, _UDDEADM_SHOWTEXTCOUNTER_HEAD, _UDDEADM_SHOWTEXTCOUNTER_EXP); ?><?php endif; ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'allowbb'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'realnames'); ?>
			<?php if ($binarySmileys): echo UddeimConfigForm::renderRow($settingsForm, 'allowsmile'); else: ?><?php uddeIMadmYesNo($config->allowsmile, 'config_allowsmile', false, _UDDEADM_ALLOWSMILE_HEAD, _UDDEADM_ALLOWSMILE_EXP, $adminstyle); ?><?php endif; ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'allowemoji'); ?>
			<?php if ($binarySmileys): echo UddeimConfigForm::renderRow($settingsForm, 'animated'); else: ?><?php uddeIMadmYesNo($config->animated, 'config_animated', !$config->allowsmile, _UDDEADM_ANIMATED_HEAD, _UDDEADM_ANIMATED_EXP); ?><?php endif; ?>
			<?php if ($binarySmileys): echo UddeimConfigForm::renderRow($settingsForm, 'animatedex'); else: ?><?php uddeIMadmYesNo($config->animatedex, 'config_animatedex', !$config->allowsmile || !$config->animated, _UDDEADM_ANIMATEDEX_HEAD, _UDDEADM_ANIMATEDEX_EXP); ?><?php endif; ?>

			<?php if (isset($labels['trashoriginal'])): echo UddeimConfigForm::renderRow($settingsForm, 'trashoriginal'); else: ?><?php uddeIMadmYesNo($config->trashoriginal, 'config_trashoriginal', false, _UDDEADM_TRASHORIGINAL_HEAD, _UDDEADM_TRASHORIGINAL_EXP, $adminstyle); ?><?php endif; ?>
			<?php if (isset($labels['trashoriginalsent'])): echo UddeimConfigForm::renderRow($settingsForm, 'trashoriginalsent'); else: ?><?php uddeIMadmYesNo($config->trashoriginalsent, 'config_trashoriginalsent', false, _UDDEADM_TRASHORIGINALSENT_HEAD, _UDDEADM_TRASHORIGINALSENT_EXP); ?><?php endif; ?>
			<?php if (isset($labels['allowcopytome'])): echo UddeimConfigForm::renderRow($settingsForm, 'allowcopytome'); else: ?><?php uddeIMadmYesNo($config->allowcopytome, 'config_allowcopytome', false, _UDDEADM_COPYTOME_HEAD, _UDDEADM_COPYTOME_EXP); ?><?php endif; ?>
			<?php if (isset($labels['allowforwards'])): echo UddeimConfigForm::renderRow($settingsForm, 'allowforwards'); else: ?><?php uddeIMadmYesNo($config->allowforwards, 'config_allowforwards', false, _UDDEADM_ALLOWFORWARDS_HEAD, _UDDEADM_ALLOWFORWARDS_EXP); ?><?php endif; ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'reportspam', '', !$plugin_spamcontrol); ?>
			<?php if (isset($labels['badwords'])): echo UddeimConfigForm::renderRow($settingsForm, 'badwords', '', false); else: ?><?php uddeIMadmText($config->badwords, 40, 'config_badwords', false, _UDDEADM_BADWORDS_HEAD, _UDDEADM_BADWORDS_EXP); ?><?php endif; ?>

			<?php if ($nativeRecipients): echo UddeimConfigForm::renderRow($settingsForm, 'allowmultiplerecipients'); else: ?><?php uddeIMadmYesNo($config->allowmultiplerecipients, 'config_allowmultiplerecipients', false, _UDDEADM_ALLOWMULTIPLERECIPIENTS_HEAD, _UDDEADM_ALLOWMULTIPLERECIPIENTS_EXP, $adminstyle); ?><?php endif; ?>
			<?php if ($nativeRecipients): echo UddeimConfigForm::renderRow($settingsForm, 'maxrecipients'); else: ?><?php uddeIMadmText($config->maxrecipients, 4, 'config_maxrecipients', !$config->allowmultiplerecipients, _UDDEADM_MAXRECIPIENTS_HEAD, _UDDEADM_MAXRECIPIENTS_EXP); ?><?php endif; ?>
			<?php if (isset($labels['addccline'])): echo UddeimConfigForm::renderRow($settingsForm, 'addccline'); else: ?><?php uddeIMadmYesNo($config->addccline, 'config_addccline', false, _UDDEADM_CC_HEAD, _UDDEADM_CC_EXP); ?><?php endif; ?>
			<?php if ($nativeRecipients): echo UddeimConfigForm::renderRow($settingsForm, 'allowmultipleuser'); else: ?><?php uddeIMadmYesNo($config->allowmultipleuser, 'config_allowmultipleuser', !$config->allowmultiplerecipients, _UDDEADM_ALLOWMULTIPLEUSER_HEAD, _UDDEADM_ALLOWMULTIPLEUSER_EXP); ?><?php endif; ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'connexallowmultipleuser', '', (!$is_cb && !$is_cbe2) || !$config->allowmultiplerecipients); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'separator'); ?>

			<?php if ($nativeRecipients): echo UddeimConfigForm::renderRow($settingsForm, 'enablelists'); else: ?><?php uddeIMadmSelect($config->enablelists, 'config_enablelists', Array('3'=>_UDDEADM_ENABLELISTS_3, '2'=>_UDDEADM_ENABLELISTS_2, '1'=>_UDDEADM_ENABLELISTS_1, '0'=>_UDDEADM_ENABLELISTS_0), !$config->allowmultiplerecipients, _UDDEADM_ENABLELISTS_HEAD, _UDDEADM_ENABLELISTS_EXP, $adminstyle); ?><?php endif; ?>
			<?php if ($nativeRecipients): echo UddeimConfigForm::renderRow($settingsForm, 'maxonlists'); else: ?><?php uddeIMadmText($config->maxonlists, 4, 'config_maxonlists', !$config->enablelists || !$config->allowmultiplerecipients, _UDDEADM_MAXONLISTS_HEAD, _UDDEADM_MAXONLISTS_EXP); ?><?php endif; ?>
			<?php if ($nativeRestrictions): echo UddeimConfigForm::renderRow($settingsForm, 'restrictcon'); else: ?><?php uddeIMadmSelect($config->restrictcon, 'config_restrictcon', Array('3'=>_UDDEADM_RESTRICTCON3, '2'=>_UDDEADM_RESTRICTCON2, '1'=>_UDDEADM_RESTRICTCON1, '0'=>_UDDEADM_RESTRICTCON0), (!$is_js && !$is_cb && !$is_cbe), _UDDEADM_RESTRICTCON_HEAD, _UDDEADM_RESTRICTCON_EXP); ?><?php endif; ?>
			<?php if ($nativeRestrictions): echo UddeimConfigForm::renderRow($settingsForm, 'restrictrem'); else: ?><?php uddeIMadmYesNo($config->restrictrem, 'config_restrictrem', !$config->restrictcon, _UDDEADM_RESTRICTREM_HEAD, _UDDEADM_RESTRICTREM_EXP); ?><?php endif; ?>
		
		        <?php echo UddeimConfigForm::renderRow($settingsForm, 'cryptmode'); ?>
			<?php uddeIMadmCryptkey($storedContext->cryptkey); ?>
		</table>
<?php
	$tabs->endTab(_UDDEADM_MESSAGES,"home");			


	// ==============DISPLAY===========================================================================================


	$tabs->startTab(_UDDEADM_DISPLAY,"display-tab");
?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim" id="adminForm">
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'showtitle'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'templatedir'); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'showmenuicons'); ?>
			<?php if (isset($labels['showmenucount'])): echo UddeimConfigForm::renderRow($settingsForm, 'showmenucount'); else: ?><?php uddeIMadmYesNo($config->showmenucount, 'config_showmenucount', false, _UDDEADM_SHOWMENUCOUNT_HEAD, _UDDEADM_SHOWMENUCOUNT_EXP); ?><?php endif; ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'showsettingslink'); ?>

			<?php if (isset($labels['actionicons'])): echo UddeimConfigForm::renderRow($settingsForm, 'actionicons'); else: ?><?php uddeIMadmYesNo($config->actionicons, 'config_actionicons', false, _UDDEADM_SHOWACTIONICONS_HEAD, _UDDEADM_SHOWACTIONICONS_EXP, $adminstyle); ?><?php endif; ?>
			<?php if (isset($labels['bottomlineicons'])): echo UddeimConfigForm::renderRow($settingsForm, 'bottomlineicons'); else: ?><?php uddeIMadmYesNo($config->bottomlineicons, 'config_bottomlineicons', false, _UDDEADM_SHOWBOTTOMICONS_HEAD, _UDDEADM_SHOWBOTTOMICONS_EXP); ?><?php endif; ?>
			<?php if (isset($labels['showabout'])): echo UddeimConfigForm::renderRow($settingsForm, 'showabout'); else: ?><?php uddeIMadmYesNo($config->showabout, 'config_showabout', false, _UDDEADM_SHOWABOUT_HEAD, _UDDEADM_SHOWABOUT_EXP); ?><?php endif; ?>
			<?php if (isset($labels['showhelp'])): echo UddeimConfigForm::renderRow($settingsForm, 'showhelp'); else: ?><?php uddeIMadmYesNo($config->showhelp, 'config_showhelp', false, _UDDEADM_SHOWHELP_HEAD, _UDDEADM_SHOWHELP_EXP); ?><?php endif; ?>

			<?php if (isset($labels['allowflagged'])): echo UddeimConfigForm::renderRow($settingsForm, 'allowflagged'); else: ?><?php uddeIMadmYesNo($config->allowflagged, 'config_allowflagged', false, _UDDEADM_ALLOWFLAGGED_HEAD, _UDDEADM_ALLOWFLAGGED_EXP, $adminstyle); ?><?php endif; ?>
			<?php if (isset($labels['enablereply'])): echo UddeimConfigForm::renderRow($settingsForm, 'enablereply'); else: ?><?php uddeIMadmYesNo($config->enablereply, 'config_enablereply', false, _UDDEADM_PMNAV_HEAD, _UDDEADM_PMNAV_EXP); ?><?php endif; ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'enablefilter'); ?>
			<?php if (isset($labels['enablesort'])): echo UddeimConfigForm::renderRow($settingsForm, 'enablesort'); else: ?><?php uddeIMadmYesNo($config->enablesort, 'config_enablesort', false, _UDDEADM_ENABLESORT_HEAD, _UDDEADM_ENABLESORT_EXP); ?><?php endif; ?>

			<?php if (isset($labels['perpage'])): echo UddeimConfigForm::renderRow($settingsForm, 'perpage'); else: ?><?php uddeIMadmText($config->perpage, 4, 'config_perpage', false, _UDDEADM_PERPAGE_HEAD, _UDDEADM_PERPAGE_EXP, "", $adminstyle); ?><?php endif; ?>
			<?php if (isset($labels['firstwordsinbox'])): echo UddeimConfigForm::renderRow($settingsForm, 'firstwordsinbox'); else: ?><?php uddeIMadmText($config->firstwordsinbox, 4, 'config_firstwordsinbox', false, _UDDEADM_FIRSTWORDSINBOX_HEAD, _UDDEADM_FIRSTWORDSINBOX_EXP); ?><?php endif; ?>
			<?php if (isset($labels['cols'], $labels['rows'])): ?>
            <tr align="center" valign="middle">
                <td align="left" valign="top"><strong><?php echo _UDDEADM_COLSROWS_HEAD; ?></strong></td>
                <td align="left" valign="top"><div class="d-flex flex-wrap gap-2">
                    <?php foreach (['cols', 'rows'] as $dimension): $field = $settingsForm->getField('config_' . $dimension); ?>
                    <div><?php echo $field->label . $field->input; ?></div>
                    <?php endforeach; ?>
                </div></td>
                <td align="left" valign="top" width="40%"><?php echo _UDDEADM_COLSROWS_EXP; ?></td>
            </tr>
            <?php else: ?>
			<tr align="center" valign="middle">
				<td align="left" valign="top">
					<strong><?php echo _UDDEADM_COLSROWS_HEAD; ?></strong>
				</td>
				<td align="left" valign="top">
					<input type="text" name="config_cols" class="form-control" size="3" value="<?php echo uddeIMquotecode($config->cols); ?>" /> /
					<input type="text" name="config_rows" class="form-control" size="3" value="<?php echo uddeIMquotecode($config->rows); ?>" />
				</td>
				<td align="left" valign="top" width="40%">
					<?php echo _UDDEADM_COLSROWS_EXP; ?>
				</td>
			</tr>
            <?php endif; ?>
			<?php if (isset($labels['width'])): echo UddeimConfigForm::renderRow($settingsForm, 'width', 'px'); else: ?><?php uddeIMadmText($config->width, 4, 'config_width', false, _UDDEADM_WIDTH_HEAD, _UDDEADM_WIDTH_EXP,'px'); ?><?php endif; ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'modeshowallusers'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'restrictallusers'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'hideallusers'); ?>
			<?php if (isset($labels['hideusers'])): echo UddeimConfigForm::renderRow($settingsForm, 'hideusers', '', false); else: ?><?php uddeIMadmText($config->hideusers, 20, 'config_hideusers', false, _UDDEADM_HIDEUSERS_HEAD, _UDDEADM_HIDEUSERS_EXP); ?><?php endif; ?>
			
			<?php if (isset($labels['useautocomplete'])): echo UddeimConfigForm::renderRow($settingsForm, 'useautocomplete'); else: ?><?php uddeIMadmYesNo($config->useautocomplete, 'config_useautocomplete', false, _UDDEADM_USEAUTOCOMPLETE_HEAD, _UDDEADM_USEAUTOCOMPLETE_EXP, $adminstyle); ?><?php endif; ?>
			<?php if (isset($labels['searchinstring'])): echo UddeimConfigForm::renderRow($settingsForm, 'searchinstring'); else: ?><?php uddeIMadmYesNo($config->searchinstring, 'config_searchinstring', !$config->useautocomplete, _UDDEADM_SEARCHINSTRING_HEAD, _UDDEADM_SEARCHINSTRING_EXP); ?><?php endif; ?>
		</table>
<?php
	$tabs->endTab(_UDDEADM_DISPLAY,"display-tab");


	// ====================DELETIONS MESSAGES======================================================================


	$tabs->startTab(_UDDEADM_DELETIONS,"delete-tab");
?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim" id="adminForm">
			<?php if (isset($labels['ReadMessagesLifespanNote'])): echo UddeimConfigForm::renderRow($settingsForm, 'ReadMessagesLifespanNote'); else: ?><?php uddeIMadmYesNo($config->ReadMessagesLifespanNote, 'config_ReadMessagesLifespanNote', false, _UDDEADM_DELETEREADAFTERNOTE_HEAD, _UDDEADM_DELETEREADAFTERNOTE_EXP); ?><?php endif; ?>
			<?php if (isset($labels['ReadMessagesLifespan'])): echo UddeimConfigForm::renderRow($settingsForm, 'ReadMessagesLifespan', _UDDEADM_DAYS); else: ?><?php uddeIMadmText($config->ReadMessagesLifespan, 4, 'config_ReadMessagesLifespan', false, _UDDEADM_DELETEREADAFTER_HEAD, _UDDEADM_DELETEREADAFTER_EXP, _UDDEADM_DAYS); ?><?php endif; ?>

			<?php if (isset($labels['UnreadMessagesLifespanNote'])): echo UddeimConfigForm::renderRow($settingsForm, 'UnreadMessagesLifespanNote'); else: ?><?php uddeIMadmYesNo($config->UnreadMessagesLifespanNote, 'config_UnreadMessagesLifespanNote', false, _UDDEADM_DELETEUNREADAFTERNOTE_HEAD, _UDDEADM_DELETEUNREADAFTERNOTE_EXP, $adminstyle); ?><?php endif; ?>
			<?php if (isset($labels['UnreadMessagesLifespan'])): echo UddeimConfigForm::renderRow($settingsForm, 'UnreadMessagesLifespan', _UDDEADM_DAYS); else: ?><?php uddeIMadmText($config->UnreadMessagesLifespan, 4, 'config_UnreadMessagesLifespan', false, _UDDEADM_DELETEUNREADAFTER_HEAD, _UDDEADM_DELETEUNREADAFTER_EXP, _UDDEADM_DAYS); ?><?php endif; ?>

			<?php if (isset($labels['SentMessagesLifespanNote'])): echo UddeimConfigForm::renderRow($settingsForm, 'SentMessagesLifespanNote'); else: ?><?php uddeIMadmYesNo($config->SentMessagesLifespanNote, 'config_SentMessagesLifespanNote', false, _UDDEADM_DELETESENTAFTERNOTE_HEAD, _UDDEADM_DELETESENTAFTERNOTE_EXP, $adminstyle); ?><?php endif; ?>
			<?php if (isset($labels['SentMessagesLifespan'])): echo UddeimConfigForm::renderRow($settingsForm, 'SentMessagesLifespan', _UDDEADM_DAYS); else: ?><?php uddeIMadmText($config->SentMessagesLifespan, 4, 'config_SentMessagesLifespan', false, _UDDEADM_DELETESENTAFTER_HEAD, _UDDEADM_DELETESENTAFTER_EXP, _UDDEADM_DAYS); ?><?php endif; ?>

			<?php if (isset($labels['TrashLifespanNote'])): echo UddeimConfigForm::renderRow($settingsForm, 'TrashLifespanNote'); else: ?><?php uddeIMadmYesNo($config->TrashLifespanNote, 'config_TrashLifespanNote', false, _UDDEADM_DELETETRASHAFTERNOTE_HEAD, _UDDEADM_DELETETRASHAFTERNOTE_EXP, $adminstyle); ?><?php endif; ?>
			<?php if (isset($labels['TrashLifespan'])): echo UddeimConfigForm::renderRow($settingsForm, 'TrashLifespan', _UDDEADM_DAYS); else: ?><?php uddeIMadmText($config->TrashLifespan, 4, 'config_TrashLifespan', false, _UDDEADM_DELETETRASHAFTER_HEAD, _UDDEADM_DELETETRASHAFTER_EXP, _UDDEADM_DAYS); ?><?php endif; ?>
			<?php if (isset($labels['trashrestriction'])): echo UddeimConfigForm::renderRow($settingsForm, 'trashrestriction', '', false); else: ?><?php uddeIMadmSelect($config->trashrestriction, 'config_trashrestriction', Array('0'=>_UDDEADM_NOTRASHACCESS_0, '1'=>_UDDEADM_NOTRASHACCESS_1, '2'=>_UDDEADM_NOTRASHACCESS_2), false, _UDDEADM_NOTRASHACCESS_HEAD, _UDDEADM_NOTRASHACCESS_EXP); ?><?php endif; ?>
		</table>
<?php
	$tabs->endTab(_UDDEADM_DELETIONS,"delete-tab");			


	// ====================INTEGRATION================================================================================


	$tabs->startTab(_UDDEADM_INTEGRATION,"integration-tab");
?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim" id="adminForm">	
			<?php if (isset($labels['showonline'])): echo UddeimConfigForm::renderRow($settingsForm, 'showonline'); else: ?><?php uddeIMadmYesNo($config->showonline, 'config_showonline', false, _UDDEADM_SHOWONLINE_HEAD, _UDDEADM_SHOWONLINE_EXP); ?><?php endif; ?>
			<?php if (isset($labels['allowpopup'])): echo UddeimConfigForm::renderRow($settingsForm, 'allowpopup'); else: ?><?php uddeIMadmYesNo($config->allowpopup, 'config_allowpopup', false, _UDDEADM_POPUP_HEAD, _UDDEADM_POPUP_EXP); ?><?php endif; ?>
			<?php if (isset($labels['popupdefault'])): echo UddeimConfigForm::renderRow($settingsForm, 'popupdefault'); else: ?><?php uddeIMadmYesNo($config->popupdefault, 'config_popupdefault', false, _UDDEADM_POPUPDEFAULT_HEAD, _UDDEADM_POPUPDEFAULT_EXP); ?><?php endif; ?>

			<tr align="center" valign="middle">
				<td align="left" valign="top"<?php echo $adminstyle; ?>>
					<strong><?php echo _UDDEADM_SHOWLINK_HEAD; ?></strong>
				</td>
				<td align="left" valign="top"<?php echo $adminstyle; ?>>
					<?php
					if ($is_cb)		$cbl[] = mosHTML::makeOption( '13', _UDDEADM_CB2 );
					if ($is_ku)		$cbl[] = mosHTML::makeOption( '16', _UDDEADM_KUNENA6 );
				  //if ($is_ku)		$cbl[] = mosHTML::makeOption( '15', _UDDEADM_KUNENA5 );
                  //if ($is_ku)		$cbl[] = mosHTML::makeOption( '5', _UDDEADM_KUNENA );
					if ($is_cm)		$cbl[] = mosHTML::makeOption( '8', _UDDEADM_JOOCM );
					if ($is_aup)	$cbl[] = mosHTML::makeOption( '7', _UDDEADM_AUP );
					if ($is_js)		$cbl[] = mosHTML::makeOption( '6', _UDDEADM_JOMSOCIAL );
					if ($is_cbe2)	$cbl[] = mosHTML::makeOption( '4', _UDDEADM_CBE );
					if ($is_ag)		$cbl[] = mosHTML::makeOption( '3', _UDDEADM_AGORA );
					$cbl[] = mosHTML::makeOption( '0', _UDDEADM_DISABLED );
                    if (!in_array($config->showcblink, ConfigContextPolicy::choices()['showcblink'], true)) $cbl[] = mosHTML::makeOption((string)$config->showcblink, Text::_('COM_UDDEIM_CONFIG_STORED_UNAVAILABLE'));
					$list_cbl = mosHTML::selectList( $cbl, 'config_showcblink', 'class="form-select" size="1"', 'value', 'text', $config->showcblink );
					echo $list_cbl;
					?>
				</td>
				<td align="left" valign="top" width="40%"<?php echo $adminstyle; ?>>
					<?php echo _UDDEADM_SHOWLINK_EXP; ?>
				</td>
			</tr>		
			<tr align="center" valign="middle">
				<td align="left" valign="top">
					<strong><?php echo _UDDEADM_SHOWMENULINK_HEAD; ?></strong>
				</td>
				<td align="left" valign="top">
					<?php
					if ($is_ku)		$sml[] = mosHTML::makeOption( '16', _UDDEADM_KUNENA6 );
                  //if ($is_ku)		$sml[] = mosHTML::makeOption( '15', _UDDEADM_KUNENA5 );
				  //if ($is_ku)		$sml[] = mosHTML::makeOption( '5', _UDDEADM_KUNENA );
					$sml[] = mosHTML::makeOption( '0', _UDDEADM_DISABLED );
                    if (!in_array($config->showmenulink, ConfigContextPolicy::choices()['showmenulink'], true)) $sml[] = mosHTML::makeOption((string)$config->showmenulink, Text::_('COM_UDDEIM_CONFIG_STORED_UNAVAILABLE'));
					$list_sml = mosHTML::selectList( $sml, 'config_showmenulink', 'class="form-select" size="1"', 'value', 'text', $config->showmenulink );
					echo $list_sml;
					?>
				</td>
				<td align="left" valign="top" width="40%">
					<?php echo _UDDEADM_SHOWMENULINK_EXP; ?>
				</td>
			</tr>		
			<tr align="center" valign="middle">
				<td align="left" valign="top">
					<strong><?php echo _UDDEADM_SHOWPIC_HEAD; ?></strong>
				</td>
				<td align="left" valign="top">
					<?php
					if ($is_cb)		$cbp[] = mosHTML::makeOption( '13', _UDDEADM_CB2 );
					if ($is_ku)		$cbp[] = mosHTML::makeOption( '16', _UDDEADM_KUNENA6 );
				  //if ($is_ku)		$cbp[] = mosHTML::makeOption( '15', _UDDEADM_KUNENA5 );
                  //if ($is_ku)		$cbp[] = mosHTML::makeOption( '5', _UDDEADM_KUNENA );
					if ($is_cm)		$cbp[] = mosHTML::makeOption( '8', _UDDEADM_JOOCM );
					if ($is_aup)	$cbp[] = mosHTML::makeOption( '7', _UDDEADM_AUP );
					if ($is_js)		$cbp[] = mosHTML::makeOption( '6', _UDDEADM_JOMSOCIAL );
					if ($is_cbe2)	$cbp[] = mosHTML::makeOption( '4', _UDDEADM_CBE );
					if ($is_ag)		$cbp[] = mosHTML::makeOption( '3', _UDDEADM_AGORA );
					$cbp[] = mosHTML::makeOption( '0', _UDDEADM_DISABLED );
                    if (!in_array($config->showcbpic, ConfigContextPolicy::choices()['showcbpic'], true)) $cbp[] = mosHTML::makeOption((string)$config->showcbpic, Text::_('COM_UDDEIM_CONFIG_STORED_UNAVAILABLE'));
					$list_cbp = mosHTML::selectList( $cbp, 'config_showcbpic', 'class="form-select" size="1"', 'value', 'text', $config->showcbpic );
					echo $list_cbp;
					?>
				</td>
				<td align="left" valign="top" width="40%">
					<?php echo _UDDEADM_SHOWPIC_EXP; ?>
				</td>
			</tr>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'getpiclink', '', (!$is_cb && !$is_cbe2 && !$is_fb && !$is_ag && !$is_ku && !$is_cm && !$is_nb && !$is_js && !$is_aup)); ?>
			<?php if (isset($labels['avatarw'], $labels['avatarh'])): ?>
            <tr align="center" valign="middle">
                <td align="left" valign="top"><strong><?php echo _UDDEADM_AVATARWH_HEAD; ?></strong></td>
                <td align="left" valign="top"><div class="d-flex flex-wrap gap-2">
                    <?php foreach (['avatarw', 'avatarh'] as $dimension): $field = $settingsForm->getField('config_' . $dimension); ?>
                    <div><?php echo $field->label . $field->input; ?></div>
                    <?php endforeach; ?>
                </div></td>
                <td align="left" valign="top" width="40%"><?php echo _UDDEADM_AVATARWH_EXP; ?></td>
            </tr>
            <?php else: ?>
			<tr align="center" valign="middle">
				<td align="left" valign="top">
					<strong><?php echo _UDDEADM_AVATARWH_HEAD; ?></strong>
				</td>
				<td align="left" valign="top">
					<input type="text" name="config_avatarw" class="form-control" size="3" value="<?php echo uddeIMquotecode($config->avatarw); ?>" /> /
					<input type="text" name="config_avatarh" class="form-control" size="3" value="<?php echo uddeIMquotecode($config->avatarh); ?>" />
				</td>
				<td align="left" valign="top" width="40%">
					<?php echo _UDDEADM_AVATARWH_EXP; ?>
				</td>
			</tr>
            <?php endif; ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'showconnex', '', (!$is_js && !$is_cb && !$is_cbe2)); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'connex_listbox'); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'CBgallery', '', (!$is_cb && !$is_cbe2), true); ?>
			<?php if (isset($labels['checkbanned'])): echo UddeimConfigForm::renderRow($settingsForm, 'checkbanned', '', (!$is_cb && !$is_cbe2)); else: ?><?php uddeIMadmYesNo($config->checkbanned, 'config_checkbanned', (!$is_cb && !$is_cbe2), _UDDEADM_CBBANNED_HEAD, _UDDEADM_CBBANNED_EXP); ?><?php endif; ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'gravatar', '', (!$is_cb && !$is_cbe && !$is_cbe2 && !$is_fb && !$is_ag && !$is_ku && !$is_nb && !$is_cm), true); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'gravatard', '', !$config->gravatar || $is_nb); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'gravatarr', '', !$config->gravatar || $is_nb); ?>
		</table>
<?php
	$tabs->endTab(_UDDEADM_INTEGRATION,"integration-tab");			


	// ======================EMAIL=====================================================================================


	$tabs->startTab(_UDDEADM_EMAIL,"email-tab");
?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim" id="adminForm">		
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'allowemailnotify'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'notifydefault'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'emailwithmessage'); ?>

			<?php if (in_array((string) $config->longwaitingemail, ['0', '1'], true)) echo UddeimConfigForm::renderRow($settingsForm, 'longwaitingemail', '', false); else uddeIMadmYesNo($config->longwaitingemail, 'config_longwaitingemail', false, _UDDEADM_LONGWAITINGEMAIL_HEAD, _UDDEADM_LONGWAITINGEMAIL_EXP, $adminstyle); ?>
			<?php if ($binaryReminder): echo UddeimConfigForm::renderRow($settingsForm, 'longwaitingdays', _UDDEADM_DAYS); else: ?><?php uddeIMadmText($config->longwaitingdays, 4, 'config_longwaitingdays', !$config->longwaitingemail, _UDDEADM_LONGWAITINGDAYS_HEAD, _UDDEADM_LONGWAITINGDAYS_EXP, _UDDEADM_DAYS); ?><?php endif; ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'emn_sendername'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'emn_sendermail'); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'autoresponder'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'autoforward'); ?>

			<?php if (isset($labels['dontsefmsglink'])): echo UddeimConfigForm::renderRow($settingsForm, 'dontsefmsglink'); else: ?><?php uddeIMadmYesNo($config->dontsefmsglink, 'config_dontsefmsglink', false, _UDDEADM_DONTSEFMSGLINK_HEAD, _UDDEADM_DONTSEFMSGLINK_EXP, $adminstyle); ?><?php endif; ?>

			<?php if (isset($labels['emailtrafficenabled'])): echo UddeimConfigForm::renderRow($settingsForm, 'emailtrafficenabled', '', false); else: ?><?php uddeIMadmSelect($config->emailtrafficenabled, 'config_emailtrafficenabled', Array('0'=>_UDDEADM_YES, '1'=>_UDDEADM_NO), false, _UDDEADM_STOPALLEMAIL_HEAD, _UDDEADM_STOPALLEMAIL_EXP, $adminstyle); ?><?php endif; ?>

		</table>
<?php
	$tabs->endTab(_UDDEADM_EMAIL,"email-tab");				


	// ======================BLOCK======================================================================================


	$tabs->startTab(_UDDEADM_BLOCK,"block-tab");
?>		
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim" id="adminForm">
			<?php if (isset($labels['blocksystem'])): echo UddeimConfigForm::renderRow($settingsForm, 'blocksystem', '', false); else: ?><?php uddeIMadmYesNo($config->blocksystem, 'config_blocksystem', false, _UDDEADM_BLOCKSYSTEM_HEAD, _UDDEADM_BLOCKSYSTEM_EXP); ?><?php endif; ?>
			<?php if (isset($labels['blockalert'])): echo UddeimConfigForm::renderRow($settingsForm, 'blockalert', '', !$config->blocksystem); else: ?><?php uddeIMadmYesNo($config->blockalert, 'config_blockalert', !$config->blocksystem, _UDDEADM_BLOCKALERT_HEAD, _UDDEADM_BLOCKALERT_EXP); ?><?php endif; ?>
<?php
			if (true) echo '<input type="hidden" name="config_blockgroups_present" value="1" />';
			$xxx = explode(",", $config->blockgroups);
			if ($xxx==FALSE)
				$xxx = Array();
?>
			<tr align="center" valign="middle">
				<td align="left" valign="top"<?php echo $adminstyle; ?>>
					<strong><?php echo _UDDEADM_BLOCKGROUPS_HEAD; ?></strong>
				</td>
				<td align="left" valign="top"<?php echo $adminstyle; ?>>
<?php
					echo '<table border="0" cellpadding="0" cellspacing="0"><tr>';
					if (uddeIMcheckJversion()>=2) {
						$query = "SELECT id, title AS name FROM `#__usergroups` ORDER BY id";
					} elseif (uddeIMcheckJversion()>=1) {
						$query = "SELECT id, name FROM `#__core_acl_aro_groups` WHERE id NOT IN ( 17, 28, 29, 30 ) ORDER BY id";
					} else {
						$query = "SELECT group_id AS id, name FROM `#__core_acl_aro_groups` WHERE group_id NOT IN ( 17, 28, 29, 30 ) ORDER BY group_id";
					}

					$database->setQuery( $query );
					$usergroups = $database->loadObjectList();
					$numofcol = 1;
					$count = 0;
					foreach($usergroups as $usergroup) {
						$checked = '';
						if (in_array($usergroup->id,$xxx))
							$checked = 'checked="checked"';
						$count++;
						echo '<td><input style="float:none;" type="checkbox" name="config_blockgroups['.$count.']" '.$checked.' value="'.$usergroup->id.'" id="cb'.$count.'" class="form-check-input" /><label style="margin-left:4px;display:inline;float:none;" for="cb'.$count.'">'.$usergroup->name.'</label></td>';
						if (!($count % $numofcol))
							echo '</tr><tr>';
					}
					$addcol = $numofcol - ($count % $numofcol);
					if ($addcol < $numofcol)
						for ($i=0; $i<$addcol; $i++)
							echo '<td>&nbsp;</td>';
					echo '</tr></table>';
?>
				</td>
				<td align="left" valign="top" width="40%"<?php echo $adminstyle; ?>>
					<?php echo _UDDEADM_BLOCKGROUPS_EXP; ?>
				</td>
			</tr>										
			<?php if (isset($labels['unblockCBconnections'])): echo UddeimConfigForm::renderRow($settingsForm, 'unblockCBconnections'); else: ?><?php uddeIMadmYesNo($config->unblockCBconnections, 'config_unblockCBconnections', false, _UDDEADM_UNBLOCKCB_HEAD, _UDDEADM_UNBLOCKCB_EXP); ?><?php endif; ?>
<?php
			if ($plugin_public) echo '<input type="hidden" name="config_pubblockgroups_present" value="1" />';
			$xxx = explode(",", $config->pubblockgroups);
			if ($xxx==FALSE)
				$xxx = Array();
?>
			<tr align="center" valign="middle">
				<td align="left" valign="top">
					<?php echo uddeIMprintCond(!$config->pubfrontend || !$plugin_public, _UDDEADM_PUBBLOCKGROUPS_HEAD, "gray", true); ?>
				</td>
				<td align="left" valign="top">
<?php
					echo '<table border="0" cellpadding="0" cellspacing="0"><tr>';
					if (uddeIMcheckJversion()>=2)
						$query = "SELECT id, title AS name FROM `#__usergroups` ORDER BY id";
					else if (uddeIMcheckJversion()>=1)
						$query = "SELECT id, name FROM `#__core_acl_aro_groups` WHERE id NOT IN ( 17, 28, 29, 30 ) ORDER BY id";
					else
						$query = "SELECT group_id AS id, name FROM `#__core_acl_aro_groups` WHERE group_id NOT IN ( 17, 28, 29, 30 ) ORDER BY group_id";
					$database->setQuery( $query );
					$usergroups = $database->loadObjectList();
					$numofcol = 1;
					$count = 0;
					foreach($usergroups as $usergroup) {
						$checked = '';
						if (in_array($usergroup->id,$xxx))
							$checked = 'checked="checked"';
						$count++;
						echo '<td><input style="float:none;" type="checkbox" name="config_pubblockgroups['.$count.']" '.$checked.' value="'.$usergroup->id.'" id="pcb'.$count.'" class="form-check-input" /><label style="margin-left:4px;display:inline;float:none;" for="pcb'.$count.'">'.$usergroup->name.'</label></td>';
						if (!($count % $numofcol))
							echo '</tr><tr>';
					}
					$addcol = $numofcol - ($count % $numofcol);
					if ($addcol < $numofcol)
						for ($i=0; $i<$addcol; $i++)
							echo '<td>&nbsp;</td>';
					echo '</tr></table>';
?>
				</td>
				<td align="left" valign="top" width="40%">
					<?php echo uddeIMprintCond(!$config->pubfrontend || !$plugin_public, _UDDEADM_PUBBLOCKGROUPS_EXP.uddeIMnoPremium(!$plugin_public), "gray"); ?>
				</td>
			</tr>										
		</table>
<?php			
	$tabs->endTab(_UDDEADM_BLOCK,"block-tab");


	// ======================ARCHIVE=====================================================================================


	$tabs->startTab(_UDDEADM_ARCHIVE,"archive-tab");

?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim" id="adminForm">
			<?php if (in_array((string) $config->allowarchive, ['0', '1'], true)) echo UddeimConfigForm::renderRow($settingsForm, 'allowarchive', '', false); else uddeIMadmYesNo($config->allowarchive, 'config_allowarchive', false, _UDDEADM_ALLOWARCHIVE_HEAD, _UDDEADM_ALLOWARCHIVE_EXP); ?>
			<?php if (isset($labels['maxarchive'])): echo UddeimConfigForm::renderRow($settingsForm, 'maxarchive'); else: ?><?php uddeIMadmText($config->maxarchive, 4, 'config_maxarchive', false, _UDDEADM_MAXARCHIVE_HEAD, _UDDEADM_MAXARCHIVE_EXP); ?><?php endif; ?>
			<?php if (isset($labels['inboxlimit'])): echo UddeimConfigForm::renderRow($settingsForm, 'inboxlimit'); else: ?><?php uddeIMadmYesNo($config->inboxlimit, 'config_inboxlimit', false, _UDDEADM_INBOXLIMIT_HEAD, _UDDEADM_INBOXLIMIT_EXP); ?><?php endif; ?>
			<?php if (isset($labels['showinboxlimit'])): echo UddeimConfigForm::renderRow($settingsForm, 'showinboxlimit'); else: ?><?php uddeIMadmYesNo($config->showinboxlimit, 'config_showinboxlimit', false, _UDDEADM_SHOWINBOXLIMIT_HEAD, _UDDEADM_SHOWINBOXLIMIT_EXP); ?><?php endif; ?>
			<?php if (in_array((string) $config->enabledownload, ['0', '1'], true)) echo UddeimConfigForm::renderRow($settingsForm, 'enabledownload', '', !$config->allowarchive); else uddeIMadmYesNo($config->enabledownload, 'config_enabledownload', !$config->allowarchive, _UDDEADM_ENABLEDOWNLOAD_HEAD, _UDDEADM_ENABLEDOWNLOAD_EXP); ?>
		</table>
<?php	
	$tabs->endTab(_UDDEADM_ARCHIVE, "archive-tab");	


	// =====================DATE=======================================================================================


	$tabs->startTab(_UDDEADM_DATESETTINGS,"date-tab");
?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim" id="adminForm">
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'datumsformat'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'ldatumsformat'); ?>

			<?php 
                if (isset($labels['timezone'])) { echo UddeimConfigForm::renderRow($settingsForm, 'timezone', _UDDEADM_HOURS, false); } else { uddeIMadmText($config->timezone, 3, 'config_timezone', false, _UDDEADM_TIMEZONE_HEAD, _UDDEADM_TIMEZONE_EXP, _UDDEADM_HOURS, $adminstyle); }
                if (isset($labels['stime'])) { echo UddeimConfigForm::renderRow($settingsForm, 'stime', '', false); } else { uddeIMadmYesNo($config->stime, 'config_stime', false, _UDDEADM_STIME_HEAD, _UDDEADM_STIME_EXP); }
			?>
		</table>														
<?php
	$tabs->endTab(_UDDEADM_DATESETTINGS, "date-tab");


	// ======================PUBLIC=====================================================================================


	if ($plugin_public) {
		$tabs->startTab(_UDDEADM_PUBLIC,"public-tab");
?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim" id="adminForm">
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'pubfrontend', '', false); ?>
			<?php if (isset($labels['pubfrontenddefault'])): echo UddeimConfigForm::renderRow($settingsForm, 'pubfrontenddefault', '', !$config->pubfrontend); else: ?><?php uddeIMadmSelect($config->pubfrontenddefault, 'config_pubfrontenddefault', Array('1'=>_UDDEADM_PUBDEF1, '0'=>_UDDEADM_PUBDEF0), !$config->pubfrontend, _UDDEADM_PUBFRONTENDDEF_HEAD, _UDDEADM_PUBFRONTENDDEF_EXP); ?><?php endif; ?>
			<?php if (isset($labels['pubmodeshowallusers'])): echo UddeimConfigForm::renderRow($settingsForm, 'pubmodeshowallusers', '', !$config->pubfrontend); else: ?><?php uddeIMadmSelect($config->pubmodeshowallusers, 'config_pubmodeshowallusers', Array('2'=>_UDDEADM_MODESHOWALLUSERS_2, '1'=>_UDDEADM_MODESHOWALLUSERS_1, '0'=>_UDDEADM_MODESHOWALLUSERS_0), !$config->pubfrontend, _UDDEADM_PUBMODESHOWALLUSERS_HEAD, _UDDEADM_PUBMODESHOWALLUSERS_EXP); ?><?php endif; ?>
			<?php if (isset($labels['pubrealnames'])): echo UddeimConfigForm::renderRow($settingsForm, 'pubrealnames', '', !$config->pubfrontend); else: ?><?php uddeIMadmSelect($config->pubrealnames, 'config_pubrealnames', Array('1'=>_UDDEADM_REALNAMES, '0'=>_UDDEADM_USERNAMES), !$config->pubfrontend, _UDDEADM_PUBNAMESTEXT, _UDDEADM_PUBNAMESDESC); ?><?php endif; ?>
			<?php if (isset($labels['pubhideallusers'])): echo UddeimConfigForm::renderRow($settingsForm, 'pubhideallusers', '', !$config->pubfrontend); else: ?><?php uddeIMadmSelect($config->pubhideallusers, 'config_pubhideallusers', Array('3'=>_UDDEADM_HIDEALLUSERS_3, '2'=>_UDDEADM_HIDEALLUSERS_2, '1'=>_UDDEADM_HIDEALLUSERS_1, '0'=>_UDDEADM_HIDEALLUSERS_0), !$config->pubfrontend, _UDDEADM_PUBHIDEALLUSERS_HEAD, _UDDEADM_PUBHIDEALLUSERS_EXP); ?><?php endif; ?>
			<?php if (isset($labels['pubhideusers'])): echo UddeimConfigForm::renderRow($settingsForm, 'pubhideusers', 'ID', !$config->pubfrontend); else: ?><?php uddeIMadmText($config->pubhideusers, 10, 'config_pubhideusers', !$config->pubfrontend, _UDDEADM_PUBHIDEUSERS_HEAD, _UDDEADM_PUBHIDEUSERS_EXP, 'ID'); ?><?php endif; ?>
			<?php if (isset($labels['pubemail'])): echo UddeimConfigForm::renderRow($settingsForm, 'pubemail', '', !$config->pubemail); else: ?><?php uddeIMadmYesNo($config->pubemail, 'config_pubemail', !$config->pubemail, _UDDEADM_PUBEMAIL_HEAD, _UDDEADM_PUBEMAIL_EXP); ?><?php endif; ?>
			<?php if (isset($labels['pubreplies'])): echo UddeimConfigForm::renderRow($settingsForm, 'pubreplies', '', !$config->pubfrontend); else: ?><?php uddeIMadmYesNo($config->pubreplies, 'config_pubreplies', !$config->pubfrontend, _UDDEADM_PUBREPLYS_HEAD, _UDDEADM_PUBREPLYS_EXP); ?><?php endif; ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'modpubusers', '', !$config->pubfrontend); ?>

			<?php if (isset($labels['pubuseautocomplete'])): echo UddeimConfigForm::renderRow($settingsForm, 'pubuseautocomplete', '', !$config->pubfrontend); else: ?><?php uddeIMadmYesNo($config->pubuseautocomplete, 'config_pubuseautocomplete', !$config->pubfrontend, _UDDEADM_USEAUTOCOMPLETE_HEAD, _UDDEADM_USEAUTOCOMPLETE_EXP, $adminstyle); ?><?php endif; ?>
			<?php if (isset($labels['pubsearchinstring'])): echo UddeimConfigForm::renderRow($settingsForm, 'pubsearchinstring', '', !$config->pubuseautocomplete); else: ?><?php uddeIMadmYesNo($config->pubsearchinstring, 'config_pubsearchinstring', !$config->pubuseautocomplete, _UDDEADM_SEARCHINSTRING_HEAD, _UDDEADM_SEARCHINSTRING_EXP); ?><?php endif; ?>
		</table>
<?php	
		$tabs->endTab(_UDDEADM_PUBLIC, "public-tab");
	}


	// =======================SYSTEM==================================================================================


	$tabs->startTab(_UDDEADM_SYSTEM,"system-tab");
?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim" id="adminForm">
			<?php 
				$temp  = _UDDEADM_ADMINIGNITIONONLY_EXP."<br />";
				$temp .= "<a href=".uddeIMredirectIndex()."?option=com_uddeim&task=maintenanceprune>"._UDDEADM_MAINTENANCE_PRUNE."</a>";
				$settingsForm->setFieldAttribute('config_adminignitiononly', 'description', $temp);
                echo UddeimConfigForm::renderRow($settingsForm, 'adminignitiononly', '', false);
			?>

			<?php if (isset($labels['allowsysgm'])): echo UddeimConfigForm::renderRow($settingsForm, 'allowsysgm', '', false); else: ?><?php uddeIMadmSelect($config->allowsysgm, 'config_allowsysgm', Array('2'=>_UDDEADM_ALLOWTOALL2_2, '1'=>_UDDEADM_ALLOWTOALL2_1, '0'=>_UDDEADM_ALLOWTOALL2_0), false, _UDDEADM_ALLOWTOALL2_HEAD, _UDDEADM_ALLOWTOALL2_EXP); ?><?php endif; ?>
			<?php if (isset($labels['showgroups'])): echo UddeimConfigForm::renderRow($settingsForm, 'showgroups', '', !$config->allowsysgm); else: ?><?php uddeIMadmYesNo($config->showgroups, 'config_showgroups', !$config->allowsysgm, _UDDEADM_SHOWGROUPS_HEAD, _UDDEADM_SHOWGROUPS_EXP); ?><?php endif; ?>
            <?php echo UddeimConfigForm::renderRow($settingsForm, 'groupsadmin'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'groupsspecial'); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'mailsystem'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'sysm_username'); ?>

            <?php if (isset($labels['allowurltext'])): echo UddeimConfigForm::renderRow($settingsForm, 'allowurltext'); else: ?><?php uddeIMadmYesNo($config->allowurltext, 'config_allowurltext', false, _UDDEADM_ALLOWURLTEXT_HEAD, _UDDEADM_ALLOWURLTEXT_EXP); ?><?php endif; ?>

            <?php if (isset($labels['usecaptcha'])): echo UddeimConfigForm::renderRow($settingsForm, 'usecaptcha', '', false); else: ?><?php uddeIMadmSelect($config->usecaptcha, 'config_usecaptcha', Array('4'=>_UDDEADM_CAPTCHAF4, '3'=>_UDDEADM_CAPTCHAF3, '2'=>_UDDEADM_CAPTCHAF2, '1'=>_UDDEADM_CAPTCHAF1, '0'=>_UDDEADM_CAPTCHAF0), false, _UDDEADM_USECAPTCHA_HEAD, _UDDEADM_USECAPTCHA_EXP, $adminstyle); ?><?php endif; ?>
			<?php if (isset($labels['captchalen'])): echo UddeimConfigForm::renderRow($settingsForm, 'captchalen', '', !$config->usecaptcha); else: ?><?php uddeIMadmText($config->captchalen, 4, 'config_captchalen', !$config->usecaptcha, _UDDEADM_CAPTCHALEN_HEAD, _UDDEADM_CAPTCHALEN_EXP); ?><?php endif; ?>
			<?php if (isset($labels['captchatype'])): echo UddeimConfigForm::renderRow($settingsForm, 'captchatype', '', !$config->usecaptcha); else: ?><?php uddeIMadmSelect($config->captchatype, 'config_captchatype', Array('0'=>_UDDEADM_CAPTCHA_INTERNAL, '1'=>_UDDEADM_CAPTCHA_NUM, '2'=>_UDDEADM_CAPTCHA_RECAPTCHA2), !$config->usecaptcha, _UDDEADM_CAPTCHATYPE_HEAD, _UDDEADM_CAPTCHATYPE_EXP); ?><?php endif; ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'recaptchapub', '', !$config->usecaptcha); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'recaptchaprv', '', !$config->usecaptcha); ?>
			<?php if (isset($labels['csrfprotection'])): echo UddeimConfigForm::renderRow($settingsForm, 'csrfprotection'); else: ?><?php uddeIMadmYesNo($config->csrfprotection, 'config_csrfprotection', false, _UDDEADM_CSRFPROTECTION_HEAD, _UDDEADM_CSRFPROTECTION_EXP); ?><?php endif; ?>

			<?php if (isset($labels['timedelay'])): echo UddeimConfigForm::renderRow($settingsForm, 'timedelay', _UDDEADM_SECONDS, false); else: ?><?php uddeIMadmText($config->timedelay, 4, 'config_timedelay', false, _UDDEADM_TIMEDELAY_HEAD, _UDDEADM_TIMEDELAY_EXP, _UDDEADM_SECONDS, $adminstyle); ?><?php endif; ?>
			<?php if (isset($labels['waitdays'])): echo UddeimConfigForm::renderRow($settingsForm, 'waitdays', _UDDEADM_DAYS); else: ?><?php uddeIMadmText($config->waitdays, 4, 'config_waitdays', false, _UDDEADM_WAITDAYS_HEAD, _UDDEADM_WAITDAYS_EXP, _UDDEADM_DAYS); ?><?php endif; ?>

			<?php if (isset($labels['charset'])): echo UddeimConfigForm::renderRow($settingsForm, 'charset', '', false); else: ?><?php uddeIMadmText($config->charset, 10, 'config_charset', false, _UDDEADM_CHARSET_HEAD, _UDDEADM_CHARSET_EXP, '', $adminstyle); ?><?php endif; ?>
			<?php if (isset($labels['mailcharset'])): echo UddeimConfigForm::renderRow($settingsForm, 'mailcharset', '', false); else: ?><?php uddeIMadmText($config->mailcharset, 10, 'config_mailcharset', false, _UDDEADM_MAILCHARSET_HEAD, _UDDEADM_MAILCHARSET_EXP); ?><?php endif; ?>
			<?php if (isset($labels['encodeheader'])): echo UddeimConfigForm::renderRow($settingsForm, 'encodeheader'); else: ?><?php uddeIMadmYesNo($config->encodeheader, 'config_encodeheader', false, _UDDEADM_ENCODEHEADER_HEAD, _UDDEADM_ENCODEHEADER_EXP); ?><?php endif; ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'languagecharset', '', false); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'autocompleter'); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'autocompletestart'); ?>

			<?php
				$temp  = _UDDEADM_OVERWRITEITEMID_EXP." ";
				$found = uddeIMgetItemidComponent("com_uddeim", $config);
//
				$temp .= _UDDEADM_OVERWRITEITEMID_CURRENT.$found;
				if (isset($labels['overwriteitemid'])) {
                    $settingsForm->setFieldAttribute('config_overwriteitemid', 'description', $temp);
                    echo UddeimConfigForm::renderRow($settingsForm, 'overwriteitemid');
                } else { uddeIMadmYesNo($config->overwriteitemid, 'config_overwriteitemid', false, _UDDEADM_OVERWRITEITEMID_HEAD, $temp, $adminstyle); }
			?>
			<?php if (isset($labels['useitemid'])): echo UddeimConfigForm::renderRow($settingsForm, 'useitemid', 'ID uddeIM', !$config->overwriteitemid); else: ?><?php uddeIMadmText($config->useitemid, 3, 'config_useitemid', !$config->overwriteitemid, _UDDEADM_USEITEMID_HEAD, _UDDEADM_USEITEMID_EXP,'ID uddeIM'); ?><?php endif; ?>

			<?php
				echo UddeimConfigForm::renderRow($settingsForm, 'enablerss', '', false, true);
			?>
			<?php if (isset($labels['showigoogle'])): echo UddeimConfigForm::renderRow($settingsForm, 'showigoogle', '', !$config->enablerss); else: ?><?php uddeIMadmYesNo($config->showigoogle, 'config_showigoogle', !$config->enablerss, _UDDEADM_SHOWIGOOGLE_HEAD, _UDDEADM_SHOWIGOOGLE_EXP); ?><?php endif; ?>
			<?php if (isset($labels['rsslimit'])): echo UddeimConfigForm::renderRow($settingsForm, 'rsslimit', '', !$config->enablerss); else: ?><?php uddeIMadmText($config->rsslimit, 4, 'config_rsslimit', !$config->enablerss, _UDDEADM_RSSLIMIT_HEAD, _UDDEADM_RSSLIMIT_EXP); ?><?php endif; ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'enableattachment', '', false, true); ?>
			<?php if (isset($labels['unprotectdownloads'])): echo UddeimConfigForm::renderRow($settingsForm, 'unprotectdownloads'); else: ?><?php uddeIMadmYesNo($config->unprotectdownloads, 'config_unprotectdownloads', false, _UDDEADM_UNPROTECTATTACHMENT_HEAD, _UDDEADM_UNPROTECTATTACHMENT_EXP); ?><?php endif; ?>
			<?php if (isset($labels['showlistattachment'])): echo UddeimConfigForm::renderRow($settingsForm, 'showlistattachment', '', !$config->enableattachment); else: ?><?php uddeIMadmYesNo($config->showlistattachment, 'config_showlistattachment', !$config->enableattachment, _UDDEADM_SHOWLISTATTACHMENT_HEAD, _UDDEADM_SHOWLISTATTACHMENT_EXP); ?><?php endif; ?>
<?php
			if ($plugin_attachment) echo '<input type="hidden" name="config_attachmentgroups_present" value="1" />';
			$xxx = explode(",", $config->attachmentgroups);
			if ($xxx==FALSE)
				$xxx = Array();
?>
			<tr align="center" valign="middle">
				<td align="left" valign="top">
<?php				echo uddeIMprintCond(!$config->enableattachment, _UDDEADM_ATTACHMENTGROUPS_HEAD, "gray", true); ?>
				</td>
				<td align="left" valign="top">
<?php
					echo '<table border="0" cellpadding="0" cellspacing="0"><tr>';
					if (uddeIMcheckJversion()>=2)
						$query = "SELECT id, title AS name FROM `#__usergroups` ORDER BY id";
					else if (uddeIMcheckJversion()>=1)
						$query = "SELECT id, name FROM `#__core_acl_aro_groups` WHERE id NOT IN ( 17, 28, 29, 30 ) ORDER BY id";
					else
						$query = "SELECT group_id AS id, name FROM `#__core_acl_aro_groups` WHERE group_id NOT IN ( 17, 28, 29, 30 ) ORDER BY group_id";
					$database->setQuery( $query );
					$usergroups = $database->loadObjectList();
					$numofcol = 1;
					$count = 0;
					foreach($usergroups as $usergroup) {
						$checked = '';
						if (in_array($usergroup->id,$xxx))
							$checked = 'checked="checked"';
						$count++;
						echo '<td>';
						// if (!$config->enableattachment) echo "<span style='color: gray;'>";
						echo '<input style="float:none;" type="checkbox" name="config_attachmentgroups['.$count.']" '.$checked.' value="'.$usergroup->id.'" id="cb'.$count.'" class="form-check-input" /><label style="margin-left:4px;display:inline;float:none;" for="cb'.$count.'">'.$usergroup->name.'</label>';
						// if (!$config->enableattachment) echo "</span>";
						echo '</td>';
						if (!($count % $numofcol))
							echo '</tr><tr>';
					}
					$addcol = $numofcol - ($count % $numofcol);
					if ($addcol < $numofcol)
						for ($i=0; $i<$addcol; $i++)
							echo '<td>&nbsp;</td>';
					echo '</tr></table>';
?>
				</td>
				<td align="left" valign="top" width="40%">
<?php				echo uddeIMprintCond(!$config->enableattachment, _UDDEADM_ATTACHMENTGROUPS_EXP, "gray", false); ?>
				</td>
			</tr>										
			<?php if (isset($labels['maxsizeattachment'])): echo UddeimConfigForm::renderRow($settingsForm, 'maxsizeattachment', 'bytes', !$config->enableattachment); else: ?><?php uddeIMadmText($config->maxsizeattachment, 10, 'config_maxsizeattachment', !$config->enableattachment, _UDDEADM_MAXSIZEATTACHMENT_HEAD, _UDDEADM_MAXSIZEATTACHMENT_EXP,'bytes'); ?><?php endif; ?>
			<?php if (isset($labels['allowedextensions'])): echo UddeimConfigForm::renderRow($settingsForm, 'allowedextensions', '', !$config->enableattachment); else: ?><?php uddeIMadmText($config->allowedextensions, 40, 'config_allowedextensions', !$config->enableattachment, _UDDEADM_ALLOWEDEXTENSIONS_HEAD, _UDDEADM_ALLOWEDEXTENSIONS_EXP); ?><?php endif; ?>
			<?php 
				$amatt = Array();
				$amatt['3'] = "3";
				$amatt['2'] = "2";
				$amatt['1'] = "1";
				if (isset($labels['maxattachments'])) { echo UddeimConfigForm::renderRow($settingsForm, 'maxattachments', '', !$config->enableattachment); } else { uddeIMadmSelect($config->maxattachments, 'config_maxattachments', $amatt, !$config->enableattachment, _UDDEADM_MAXATTACHMENTS_HEAD, _UDDEADM_MAXATTACHMENTS_EXP.uddeIMnoPremium(!$plugin_attachment)); }
			?>
			<?php 
				$temp  = _UDDEADM_FILEADMINIGNITIONONLY_EXP."<br />";
				$temp .= "<a href=".uddeIMredirectIndex()."?option=com_uddeim&task=filemaintenanceprune>"._UDDEADM_FILEMAINTENANCE_PRUNE."</a>";
				$settingsForm->setFieldAttribute('config_fileadminignitiononly', 'description', $temp);
                echo UddeimConfigForm::renderRow($settingsForm, 'fileadminignitiononly', '', !$config->enableattachment);
			?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'modnewusers', '', !$plugin_mcp, true); ?>

			<?php echo UddeimConfigForm::renderRow($settingsForm, 'enablepostbox', '', !$plugin_postbox, true); ?>
			<?php echo UddeimConfigForm::renderRow($settingsForm, 'postboxfull', '', !$config->enablepostbox); ?>
			<?php if (isset($labels['postboxavatars'])): echo UddeimConfigForm::renderRow($settingsForm, 'postboxavatars', '', !$config->enablepostbox); else: ?><?php uddeIMadmYesNo($config->postboxavatars, 'config_postboxavatars', !$config->enablepostbox, _UDDEADM_POSTBOXAVATARS_HEAD, _UDDEADM_POSTBOXAVATARS_EXP); ?><?php endif; ?>
		</table>
<?php	
	$tabs->endTab(_UDDEADM_SYSTEM, "system-tab");	


	// ======================IMPORT=================================================================================


	if ($config->pmsimportdone<=1) {	// PMS found or already imported (=2 means suppress this tab, set when no PMS is found)
		$tabs->startTab(_UDDEADM_IMPORT,"import-tab");
?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim" id="adminForm">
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
<?php	
		$tabs->endTab(_UDDEADM_IMPORT, "import-tab");
	}

	
	// ======================MAINTENANCE==============================================================================


	$tabs->startTab(_UDDEADM_MAINTENANCE,"maintenance-tab");
?>
        <table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm uddeim" id="adminForm">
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
					<strong><?php echo _UDDEADM_VERSIONCHECK_HEAD; ?></strong>
				</td>
				<td align="left" valign="top">
					<?php
						echo "<a class='btn btn-sm btn-info' href=".uddeIMredirectIndex()."?option=com_uddeim&task=versioncheck>"._UDDEADM_VERSIONCHECK_CHECK."</a>";
					?>
				</td>
				<td align="left" valign="top" width="40%">
					<?php echo _UDDEADM_VERSIONCHECK_EXP; ?>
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
<?php
	$tabs->endTab(_UDDEADM_MAINTENANCE, "maintenance-tab");


	// =====================ABOUT======================================================================================
	

	$tabs->startTab(_UDDEADM_ABOUT,"about-tab");
?>
		<table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm" id="adminForm">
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

					<input type="hidden" name="config_version" value="<?php echo $config->version; ?>" />
				</td>
			</tr>
		</table>
<?php	
	$tabs->endTab(_UDDEADM_ABOUT, "about-tab");


	// ======================END=======================================================================================


	$tabs->endPane();
?>
	<input type="hidden" name="option" value="<?php echo $option; ?>" />
	<input type="hidden" name="task" value="<?php echo $task;?>" />
	<input type="hidden" name="boxchecked" value="0" />
	<input type="hidden" name="hidemainmenu" value="0" />
    <input type="hidden" name="settings_stamp" value="<?php echo (new DatabaseConfigReader($database, $storedContext))->formStamp($storedContext, (string)Factory::getApplication()->get('secret')); ?>" />
    <?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
    <script>document.querySelectorAll('#adminForm [name^="config_"]').forEach(function(field) { if (/^config_(blockgroups|pubblockgroups|attachmentgroups)(?:\[[0-9]+\]|_present)$/.test(field.name)) { const base=field.name.replace(/\[[0-9]+\]|_present$/,''); field.disabled=!document.querySelector('[name="'+base+'_present"]'); return; } if (!<?php echo json_encode(array_map(fn($name)=>'config_'.$name,array_merge(array_keys(DatabaseConfigWriter::policy()), array_keys(ConfigContextPolicy::choices()), ConfigContextPolicy::LIFECYCLE_FIELDS, DatabaseConfigWriter::GROUP_TEXT_FIELDS)), JSON_THROW_ON_ERROR); ?>.includes(field.name)) field.disabled = true; });</script>
</form>
	<br clear=all>
<?php	
}

function uddeIMnoPremium($value) {
	if ($value)
		return "<br /><a href='http://www.slabihoud.de/uddeim_premium.htm' target='_new'><span style='color:#800000'>"._UDDEADM_NOPREMIUM."</span></a>";
	return "";
}

function uddeIMprintCond($cond, $text, $color, $strong=false) {
	if ($cond)	 echo "<span style='color: ".$color.";'>";
	if ($strong) echo "<strong>";
	echo $text;
	if ($strong) echo "</strong>";
	if ($cond)	 echo "</span>";
}

function uddeIMadmYesNo($value, $postvar, $condition, $head, $exp, $style='') {
    $name=substr($postvar,7);
    $choices=ConfigContextPolicy::choices();
    if (isset($choices[$name]) && $choices[$name]===[0]) {
        $options=[0=>_UDDEADM_NO];
        if ((int)$value!==0) $options[(int)$value]=Text::_('COM_UDDEIM_CONFIG_STORED_UNAVAILABLE');
        uddeIMadmSelect($value,$postvar,$options,true,$head,$exp,$style); return;
    }

    // A legacy non-binary value must not be changed merely by saving another field.
    $rule = DatabaseConfigWriter::policy()[$name] ?? null;
    if ((in_array($name, ConfigContextPolicy::LIFECYCLE_FIELDS, true) || (isset($choices[$name]) && $choices[$name] === [0,1]) || (($rule['kind'] ?? null) === 'choice' && $rule['values'] === ['0', '1'])) && !in_array((string)$value, ['0', '1'], true)) {
        uddeIMadmSelect($value, $postvar, [0=>_UDDEADM_NO, 1=>_UDDEADM_YES], $condition, $head, $exp, $style);
        return;
    }

	$tm = new mosHTML();
	echo '<tr align="center" valign="middle">';
	echo '<td align="left" valign="top"'.$style.'>';
	echo uddeIMprintCond($condition, $head, "gray", true);
	echo '</td>';
	echo '<td align="left" valign="top"'.$style.'>';
	//$local = Array();
	//$local[] = $tm->makeOption( '1', _UDDEADM_YES );
	//$local[] = $tm->makeOption( '0', _UDDEADM_NO );
	//echo $tm->RadioList( $local, $postvar, 'class="inputbox" size="2"', $value );
	echo $tm->yesnoButton( $postvar, $value);  //include $condition to set disabled
	echo '</td>';
	echo '<td align="left" valign="top" width="40%"'.$style.'>';
	echo uddeIMprintCond($condition, $exp, "gray");
	echo '</td>';
	echo '</tr>';
}

function uddeIMadmSelect($value, $postvar, $options_arr, $condition, $head, $exp, $style='') {
	$tm = new mosHTML();
	echo '<tr align="center" valign="middle">';
	echo '<td align="left" valign="top"'.$style.'>';
	echo uddeIMprintCond($condition, $head, "gray", true);
	echo '</td>';
	echo '<td align="left" valign="top"'.$style.'>';
	$local = Array();
    if ((isset(DatabaseConfigWriter::policy()[substr($postvar,7)]) || isset(ConfigContextPolicy::choices()[substr($postvar,7)]) || in_array(substr($postvar,7), ConfigContextPolicy::LIFECYCLE_FIELDS, true)) && !array_key_exists($value,$options_arr)) $options_arr[$value]=Text::_('COM_UDDEIM_CONFIG_STORED_CHOICE');
	foreach ($options_arr as $key => $val)
		$local[] = $tm->makeOption( $key, $val );
	echo $tm->selectList( $local, $postvar, 'class="form-select" size="1"', 'value', 'text', $value );
	echo '</td>';
	echo '<td align="left" valign="top" width="40%"'.$style.'>';
	echo uddeIMprintCond($condition, $exp, "gray");
	echo '</td>';
	echo '</tr>';
}

function uddeIMadmCryptkey($value) {
    $escape = static fn($text) => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<tr align="center" valign="middle"><td align="left" valign="top"><label for="uddeim-cryptkey">'._UDDEADM_OBFUSCATING_HEAD.'</label></td><td align="left" valign="top">';
    echo '<div class="input-group"><input id="uddeim-cryptkey" type="password" name="config_cryptkey" class="form-control" size="30" autocomplete="off" disabled value="'.$escape($value).'">';
    echo '<button id="uddeim-cryptkey-edit" type="button" class="btn btn-outline-secondary" aria-controls="uddeim-cryptkey-warning" aria-expanded="false" title="'.$escape(Text::_('COM_UDDEIM_CONFIG_KEY_EDIT')).'" aria-label="'.$escape(Text::_('COM_UDDEIM_CONFIG_KEY_EDIT')).'"><span class="icon-edit" aria-hidden="true"></span></button></div>';
    echo '<div id="uddeim-cryptkey-warning" class="alert alert-warning mt-2" style="contain:inline-size;overflow-wrap:anywhere;" hidden><p>'.$escape(Text::_('COM_UDDEIM_CONFIG_KEY_WARNING')).'</p><label><input id="uddeim-cryptkey-confirm" type="checkbox" name="cryptkey_confirm" value="1" disabled> '.$escape(Text::_('COM_UDDEIM_CONFIG_KEY_CONFIRM')).'</label></div>';
    echo '</td><td align="left" valign="top" width="40%">'._UDDEADM_OBFUSCATING_EXP.'</td></tr>';
    echo <<<'HTML'
<script>
(function () {
    const field = document.getElementById('uddeim-cryptkey');
    const button = document.getElementById('uddeim-cryptkey-edit');
    const warning = document.getElementById('uddeim-cryptkey-warning');
    const confirm = document.getElementById('uddeim-cryptkey-confirm');
    function lock() { field.value = field.defaultValue; field.disabled = true; field.type = 'password'; confirm.checked = false; }
    button.addEventListener('click', function () {
        warning.hidden = !warning.hidden;
        button.setAttribute('aria-expanded', String(!warning.hidden));
        confirm.disabled = warning.hidden;
        if (warning.hidden) lock();
        else confirm.focus();
    });
    confirm.addEventListener('change', function () {
        if (!confirm.checked) { lock(); return; }
        field.disabled = false; field.type = 'text'; field.focus();
    });
})();
</script>
HTML;
}

function uddeIMadmText($value, $size, $postvar, $condition, $head, $exp, $postfixtext='', $style='') {
    $rules=DatabaseConfigWriter::policy();
    $field=substr($postvar,7);
    $display=isset($rules[$field]) || in_array($field, ['groupsadmin', 'groupsspecial'], true) ? (string)$value : uddeIMquotecode($value);
    if ($field==='sysm_username') $display=html_entity_decode($display, ENT_QUOTES, 'UTF-8');
    $display=htmlspecialchars($display, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	echo '<tr align="center" valign="middle">';
	echo '<td align="left" valign="top"'.$style.'>';
	echo uddeIMprintCond($condition, $head, "gray", true);
	echo '</td>';
	echo '<td align="left" valign="top"'.$style.'>';
	echo '<input type="text" name="'.$postvar.'" class="form-control" size="'.$size.'" value="'.$display.'" />'.($postfixtext ? '<span class="uddpostfix">'.$postfixtext.'</span>' : '');
	echo '</td>';
	echo '<td align="left" valign="top" width="40%"'.$style.'>';
	echo uddeIMprintCond($condition, $exp, "gray");
	echo '</td>';
	echo '</tr>';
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

	  <table width="100%" border="0" cellpadding="4" cellspacing="2" class="adminForm" id="adminForm">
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

function uddeIMcheckForValidDB($option, $task, $uddeimversion, $config) {
	$database = uddeIMgetDatabase();

	$sql = "SHOW FIELDS FROM `#__uddeim_userlists` LIKE 'global';";
	$database->setQuery($sql);
	$rows = $database->loadObjectList();
	if (!$rows)
		$rows = Array();
	$fields = Array();
	foreach ($rows as $row)
		$fields[]=$row->Field;
	if ( !in_array("global" , $fields) )
		return 0;	// it is 1.5 or below, since 1.6 has "global"

	$sql = "SHOW FIELDS FROM `#__uddeim_spam` LIKE 'mid';";
	$database->setQuery($sql);
	$rows = $database->loadObjectList();
	if (!$rows)
		$rows = Array();
	$fields = Array();
	foreach ($rows as $row)
		$fields[]=$row->Field;
	if ( !in_array("mid" , $fields) )
		return 0;	// it is 1.6 or below, since 1.7 has "mid"

	$sql = "SHOW FIELDS FROM `#__uddeim_emn` LIKE 'locked';";
	$database->setQuery($sql);
	$rows = $database->loadObjectList();
	if (!$rows)
		$rows = Array();
	$fields = Array();
	foreach ($rows as $row)
		$fields[]=$row->Field;
	if ( !in_array("locked" , $fields) )
		return 0;	// it is 1.6 or below, since 1.7 has "locked"

	$sql = "SHOW FIELDS FROM `#__uddeim_attachments` LIKE 'filename';";
	$database->setQuery($sql);
	$rows = $database->loadObjectList();
	if (!$rows)
		$rows = Array();
	$fields = Array();
	foreach ($rows as $row)
		$fields[]=$row->Field;
	if ( !in_array("filename" , $fields) )
		return 0;	// it is 1.7 or 1.8, since 1.9 has "attachments"

	$sql = "SHOW FIELDS FROM `#__uddeim` LIKE 'systemflag';";
	$database->setQuery($sql);
	$rows = $database->loadObjectList();
	if (!$rows)
		$rows = Array();
	$fields = Array();
	foreach ($rows as $row)
		$fields[]=$row->Field;
	if ( !in_array("systemflag" , $fields) )
		return 0;	// it is 1.9 or 2.0, since 2.1 has "systemflag"

	$sql = "SHOW FIELDS FROM `#__uddeim` LIKE 'delayed';";
	$database->setQuery($sql);
	$rows = $database->loadObjectList();
	if (!$rows)
		$rows = Array();
	$fields = Array();
	foreach ($rows as $row)
		$fields[]=$row->Field;
	if ( !in_array("delayed" , $fields) )
		return 0;	// it is 2.2, since 2.3 has "delayed"

	return 1;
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
