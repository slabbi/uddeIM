<?php
// ********************************************************************************************
// @title         udde Instant Messages (uddeIM)
// @description   Instant Messages System for Joomla 5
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
use Joomla\CMS\Input\Input;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\HTML\HTMLHelper;

require_once(JPATH_SITE.'/components/com_uddeim/uddeimlib50.php');

$pathtoadmin = uddeIMgetPath('admin');
$pathtouser  = uddeIMgetPath('user');
$pathtosite  = uddeIMgetPath('live_site');

require_once($pathtoadmin."/admin.shared.php");		// before includes.php is included!

require_once($pathtouser.'/bbparser.php');
require_once($pathtouser.'/includes.php');
require_once($pathtouser.'/includes.db.php');
require_once($pathtouser.'/crypt.class.php');
require_once($pathtouser.'/getpiclink.php');		// after includes.db.php and admin.shared.php
require_once($pathtouser.'/send.php');

require($pathtoadmin."/config.class.php");			// get the configuration file
global $versionstring;

$config = new uddeimconfigclass();

$userid = uddeIMgetUserID();
$usergid = uddeIMgetGID($userid);
$cbitemid = uddeIMinitGetPicLink($config);
$config->userid = $userid;
$config->usergid = $usergid;
$config->cbitemid = $cbitemid;


uddeIMcheckConfig($pathtouser, $pathtoadmin, $config);
uddeIMloadLanguage($pathtoadmin, $config);

// prepare temporary variables
$config->flags = 0;
$input = Factory::getApplication()->getInput();
$nouserlist = (int) $input->getInt('nouserlist', 0);		// suppress userlist (used for menu links only)
if ($nouserlist) $config->flags |= ($nouserlist & 0x07);			// 0x01 = suppress user list, 0x02 = suppress connection list, 0x03 = supress both (+0x04=disable TO field)

$task = uddeIMinputString($input, 'task', '');

if (!uddeIMloadPostbox($config)) {
	$config->enablepostbox = 0;
}

if (!uddeIMloadAttachments($config)) {
	$config->enableattachment = 0;
}

if ($plugin=uddeIMcheckPlugin('rss')) {
	if ($config->enablerss && $task=="rss") {
			include_once($plugin);
			if (uddeIMcheckVersionPlugin('rss'))
				uddeIMrssFeedPlugin($versionstring, $userid, $config);
			exit;
	}
} else {
	$config->enablerss = 0;
}

// check if public frontend is called
if ($plugin=uddeIMcheckPlugin('pfrontend')) {
	if ($config->pubfrontend && !$userid && $task != 'ajaxGetNewMessages') { //not if called by ajax
		include_once($plugin);
		if (uddeIMcheckVersionPlugin('pfrontend'))
			uddeIMpublicFrontendPlugin($versionstring, $pathtouser, $pathtosite, $config);
		return;		// exit the script here, so no more output is produced
	}
} else {
	$config->pubfrontend = 0;
}

$accessError = uddeIMcheckMailboxAccess($userid, $config);
if ($accessError !== null) {
	echo $accessError;
	return;
}

$item_id = uddeIMresolveMailboxItemid($input, $config);

// Tasks that change data need Joomla's form token (form field or link)
if (in_array($task, uddeIMtokenTasks(), true)) {
	uddeIMrequireFormToken($item_id);
}

$messageid	= (int) $input->getInt('messageid');
$cryptpass  = uddeIMinputString($input->post, 'cryptpass');

[$limit, $limitstart] = uddeIMgetMailboxPageLimits($input, $config);

$fileid			= (int) $input->getInt('fileid');

$listState = uddeIMgetMailboxListState($input, $config);
[
    'filter_user' => $filter_user,
    'filter_unread' => $filter_unread,
    'filter_flagged' => $filter_flagged,
    'sort_mode' => $sort_mode,
] = $listState;

// load template css file
if(!$config->templatedir) {
	$config->templatedir="default";
}

uddeIMinitMailboxIcons($task, $pathtosite, $config);

// browser switch
$used_browser = uddeIMinputString($input->server, 'HTTP_USER_AGENT');
$css_appendix="";
$css_alternative="";

/*I think we do not need these old browser checks anymore*/
/*if (stristr($used_browser, "Opera")) {
	$css_appendix="-opera";
} elseif (stristr($used_browser, "MSIE 4")) {
	$css_appendix="-ie4";
	$css_alternative="-ie";
} elseif (stristr($used_browser, "MSIE 6") || stristr($used_browser, "MSIE/6")) {
	$css_appendix="-ie6";
	$css_alternative="-ie";
} elseif (stristr($used_browser, "MSIE 7") || stristr($used_browser, "MSIE/7")) {
	$css_appendix="-ie7";
	$css_alternative="-ie";
} elseif (((stristr($used_browser, "MSIE 5") || stristr($used_browser, "MSIE/5"))) && stristr($used_browser, "Win")) {
	$css_appendix="-ie5win";
	$css_alternative="-ie";
} elseif (stristr($used_browser, "MSIE 5") && stristr($used_browser, "Mac")) {
	$css_appendix="-ie5mac";
	$css_alternative="-ie";
} elseif (stristr($used_browser, "Safari/100")) {
	$css_appendix="-safari100";
	$css_alternative="-safari";
} elseif (stristr($used_browser, "Safari/85")) {
	$css_appendix="-safari85";
	$css_alternative="-safari";
} elseif (stristr($used_browser, "Safari")) {
	$css_appendix="-safari";
} elseif (stristr($used_browser, "Konqueror/2")) {
	$css_appendix="-konq2";
	$css_alternative="-konq";
} elseif (stristr($used_browser, "Konqueror/3")) {
	$css_appendix="-konq3";
	$css_alternative="-konq";
} elseif (stristr($used_browser, "Konqueror")) {
	$css_appendix="-konq";
}*/

$renderedFrontend = uddeIMstartFrontendOutput($input, $config, $versionstring);

// fork according to task
switch ($task) {

	case "downloadOutbox":
	case "downloadInbox":
		if( $config->enableattachment )
			uddeIMdownloadAttachments($task, $userid, $item_id, $messageid, $fileid, $config);
		break;

// --------------------------------------------------

	case 'ajaxGetNewMessages':
		echo uddeIMgetUnreadMessageCount($userid);
		break;

	default:
		if( $config->enablepostbox ) {
			uddeIMemit("onPostbox", Array( "userid" => $userid ) );
			uddeIMshowPostbox($userid, $item_id, $limit, $limitstart, $cryptpass, $config, $filter_user, $filter_unread, $filter_flagged, $sort_mode);
			break;
		}
		require_once($pathtouser.'/inbox.php');
		uddeIMemit("onInbox", Array( "userid" => $userid ) );
		uddeIMshowInbox($userid, $item_id, $limit, $limitstart, $cryptpass, $config, $filter_user, $filter_unread, $filter_flagged, $sort_mode, $sort_mode);
		break;
}

if ($renderedFrontend) {
	uddeIMendFrontendOutput($versionstring);
}
