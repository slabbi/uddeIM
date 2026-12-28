<?php
// ********************************************************************************************
// @title         udde Instant Messages (uddeIM)
// @description   Instant Messages System for Joomla 5
// @author        Stephan Slabihoud
// @copyright     © 2007-2024 Stephan Slabihoud, © 2024 v5 joomod.de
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

use Joomla\CMS\Component\ComponentHelper;

// Show nothing when uddeIM is not installed or is disabled
if (!ComponentHelper::isEnabled('com_uddeim')) {
	return;
}

require_once(JPATH_SITE.'/components/com_uddeim/uddeimlib50.php');

$uddpathtoadmin = uddeIMgetPath('admin');
$uddpathtouser  = uddeIMgetPath('user');
$uddpathtosite  = uddeIMgetPath('live_site');
$udddatabase 	= uddeIMgetDatabase();

require_once($uddpathtoadmin."/admin.shared.php");		// before includes.php is included!
require_once($uddpathtouser.'/includes.php');
require_once($uddpathtouser.'/includes.db.php');
require_once($uddpathtouser.'/crypt.class.php');
require_once($uddpathtoadmin."/config.class.php");		// get the configuration file

$uddconfig = new uddeimconfigclass();

uddeIMloadLanguage($uddpathtoadmin, $uddconfig);

$uddshownew		= $params->get( 'uddshownew', 1 );
$uddshowinbox	= $params->get( 'uddshowinbox', 1 );
$uddshowoutbox	= $params->get( 'uddshowoutbox', 1 );
$uddshowtrashcan= $params->get( 'uddshowtrashcan', 1 );
$uddshowarchive	= $params->get( 'uddshowarchive', 1 );
$uddshowcontacts= $params->get( 'uddshowcontacts', 1 );
$uddshowsettings= $params->get( 'uddshowsettings', 1 );
$uddshowcompose	= $params->get( 'uddshowcompose', 1 );
$uddshowicons	= $params->get( 'uddshowicons', 0 );

$usepostbox = ($uddshowinbox == 2 && $plugin=uddeIMcheckPlugin('postbox') && $uddconfig->enablepostbox) ? 1 : 0;

uddeIMaddModuleStyle($uddconfig);

$udduserid    = uddeIMgetUserID();
$uddmygroupid = uddeIMgetGroupID();

// Not logged in, banned or locked: as in uddeIM itself
$uddnotice = uddeIMcheckMailboxAccess((int)$udduserid, $uddconfig);
if ($uddnotice !== null) {
	$uddhtml = uddeIMrenderModule('notice', ['text' => $uddnotice], $uddconfig);
	if ($uddhtml !== null) {
		echo $uddhtml;
		return;
	}

	echo "<div id='uddeim-module' class='uddmod'>";
	echo "<p class='uddeim-module-head' style='white-space: normal'>".$uddnotice."</p>";
	echo "</div>";
	return;
}

$uddmy_gid = uddeIMgetGID((int)$udduserid);	// ARRAY(!))

// first try to find a published link
$udditem_id = uddeIMgetItemid($uddconfig);

			//use fontawesome for new templates without usable gifs.
if ($uddshowicons == 3 || ($uddshowicons == 2 && substr($uddconfig->templatedir,0,3) == 'new')) {
$fa_inbox   = '<i class="fas fa-file-import"></i>&hairsp;&nbsp;';
$fa_outbox  = '<i class="fas fa-file-export"></i>&nbsp;';
$fa_postbox = '<i class="far fa-comments"></i>&nbsp;';
$fa_archive = '<i class="far fa-folder-open"></i>&hairsp;&nbsp;';
$fa_trash   = '<i class="far fa-trash-can"></i>&ensp;';
$fa_contact = '<i class="far fa-address-book"></i>&ensp;';
$fa_setting = '<i class="fas fa-user-gear"></i>&nbsp;';
$fa_compose = '<i class="fas fa-user-pen"></i>&nbsp;';
$fa_newmes  = '<i class="far fa-envelope"></i>&nbsp;';

} elseif ($uddshowicons) {
$iconpath = $uddpathtosite.'/components/com_uddeim/templates/'.($uddshowicons == 2 ? $uddconfig->templatedir : 'default').'/images';
$iconout = "<img src='".$iconpath."/menu_outbox.gif' style='vertical-align:top;' />";
$iconin = "<img src='".$iconpath."/menu_inbox.gif' style='vertical-align:top;' />";
}

$uddlink = static function (string $task) use ($udditem_id): string {
	return uddeIMsefRelToAbs("index.php?option=com_uddeim&task=".$task.($udditem_id ? "&Itemid=".$udditem_id : ""));
};
$uddcount = static function (string $where) use ($udddatabase): int {
	return (int)$udddatabase->setQuery("SELECT count(a.id) FROM `#__uddeim` AS a WHERE ".$where)->loadResult();
};

$uddisspecial = uddeIMisSpecial($uddmy_gid) || uddeIMisSpecial2($uddmy_gid, $uddconfig);
$uddisadmin   = uddeIMisAdmin($uddmy_gid) || uddeIMisAdmin2($uddmy_gid, $uddconfig);

$uddnew = $uddshownew ? uddeIMgetUnreadMessageCount($udduserid) : 0;
$uddin  = $uddshowinbox ? uddeIMgetInboxCount($udduserid, 0, 0, 0, null, uddeIMgetInboxKind()) : 0;
$uddsent = $uddshowoutbox || $usepostbox
	? $uddcount("a.totrashoutbox=0 AND ((a.systemmessage IS NULL) OR (a.systemmessage='')) AND a.fromid=".(int)$udduserid) : 0;

// The links: task => label, number of messages (null without a number), icon for Font Awesome, icon of the uddeIM style
$uddlinks = [];

if ($usepostbox) {
	$uddlinks['postbox'] = [_UDDEIM_POSTBOX, null, $fa_postbox ?? '', ''];
} else {
	if ($uddshowinbox) {
		$uddlinks['inbox'] = [_UDDEIM_INBOX, $uddin, $fa_inbox ?? '', 'menu_inbox.gif'];
	}
	if ($uddshowoutbox) {
		$uddlinks['outbox'] = [_UDDEIM_OUTBOX, $uddsent, $fa_outbox ?? '', 'menu_outbox.gif'];
	}
}

// trashrestriction: 0 = every user, 1 = special users, 2 = administrators
if ($uddshowtrashcan && ($uddconfig->trashrestriction==0
	|| ($uddconfig->trashrestriction==1 && $uddisspecial) || ($uddconfig->trashrestriction==2 && $uddisadmin))) {
	$uddsince = uddetime((int)$uddconfig->timezone) - ((float)$uddconfig->TrashLifespan) * 86400;
	$uddlinks['trashcan'] = [_UDDEIM_TRASHCAN, $uddcount("totrashdate>=".$uddsince." AND toid=".(int)$udduserid." AND totrash=1")
		+ $uddcount("totrashdateoutbox>=".$uddsince." AND fromid=".(int)$udduserid." AND totrashoutbox=1 AND toid<>".(int)$udduserid
		." AND ((systemmessage IS NULL) OR (systemmessage=''))"), $fa_trash ?? '', 'menu_trashcan.gif'];
}

if ($uddshowarchive && $uddconfig->allowarchive) {
	$uddlinks['archive'] = [_UDDEIM_ARCHIVE, $uddcount("a.totrash=0 AND archived=1 AND a.toid=".(int)$udduserid), $fa_archive ?? '', 'menu_archive.gif'];
}

// enablelists: 1 = every user, 2 = special users, 3 = administrators
if ($uddshowcontacts && ($uddconfig->enablelists==1
	|| ($uddconfig->enablelists==2 && $uddisspecial) || ($uddconfig->enablelists==3 && $uddisadmin))) {
	$uddlinks['showlists'] = [_UDDEIM_LISTS, null, $fa_contact ?? '', 'menu_book.gif'];
}

if ($uddshowsettings) {
	$uddlinks['settings'] = [_UDDEIM_SETTINGS, null, $fa_setting ?? '', 'menu_settings.gif'];
}

if ($uddshowcompose) {
	$uddlinks['new'] = [_UDDEIM_COMPOSE, null, $fa_compose ?? '', 'menu_new.gif'];
}

// A uddeIM style can have its own HTML for this module, as "modern" does.
$uddhtml = uddeIMrenderModule('mailbox', [
	'links'     => array_map(static fn (array $link, string $task): object => (object) [
		'task' => $task, 'label' => $link[0], 'count' => $link[1], 'url' => $uddlink($task),
	], $uddlinks, array_keys($uddlinks)),
	'unread'    => $uddnew,
	'inboxUrl'  => $uddlink('inbox'),
	'received'  => $uddin,
	'sent'      => $uddsent,
	'section'   => uddeIMcurrentSection(),
	'showIcons' => (bool) $uddshowicons,
], $uddconfig);

if ($uddhtml !== null) {
	echo $uddhtml;
	return;
}

$uddout = "<div id='uddeim-module' class='uddmod'>";

if ($uddnew) {
	$uddout .= "<p class='uddeim-module-head'>";
	if ($uddshowicons)
		$uddout .= ($fa_newmes ?? '<img src="'.$iconpath.'/new_im.gif" alt="new" title="'.rtrim(strip_tags(_UDDEMODULE_NEWMESSAGES), ': ').'">').'&nbsp;';
	$uddout .= '<span>'.rtrim(_UDDEMODULE_NEWMESSAGES, ': ').': <b>'.$uddnew.'</b></span>';
	$uddout .= "</p>";
}

foreach ($uddlinks as $uddtask => [$uddlabel, $uddnumber, $uddfa, $uddgif]) {
	$uddicon = '';
	if ($uddshowicons && $uddfa) {
		$uddicon = $uddfa;
	} elseif ($uddshowicons && $uddtask == 'postbox') {
		$uddicon = "<img src='".$iconpath."/menu_postbox.gif' alt='".$uddlabel."' style='margin-left:-3px;' /> ";
	} elseif ($uddshowicons) {
		$uddicon = "<img src='".$iconpath."/".$uddgif."' alt='".$uddlabel."' />".(in_array($uddtask, ['inbox', 'outbox']) ? '' : ' ');
	}

	$uddout .= "<p class='uddeim-module-body'>".$uddicon;
	$uddout .= '<a href="'.$uddlink($uddtask).'" title="'.$uddlabel.'">'.$uddlabel.($uddnumber === null ? '' : ': '.$uddnumber);
	if ($uddtask == 'postbox') {
		$uddout .= "<span style='display: block;font-variant-position:super;text-align:center;margin-bottom:-8px;'>".($uddshowicons==1 ? $iconin : '&darr;')."&thinsp;".$uddin."&ensp;".($uddshowicons==1 ? $iconout : '&uarr;')."&thinsp;".$uddsent."</span>";
	}
	$uddout .= "</a></p>";
}

$uddout .= "</div>";

echo $uddout;
