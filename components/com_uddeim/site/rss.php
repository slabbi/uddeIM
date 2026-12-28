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
// version 5.3
// **************************************************************************
defined('_JEXEC') or die( 'Direct Access to this location is not allowed.' );

use Joomla\CMS\Factory;

// for the rss we have
// all libs
// the configuration file
// the language file
//
// Note: $my->id might be ZERO
//
// all REQUEST vars must be evaluated here for security reasons

function uddeIMcheckPluginRSS() {
	return 7;
}

function uddeIMrssFeedPlugin($versionstring, $userid, $config) {
	$database = uddeIMgetDatabase();
	$sitename = uddeIMgetSitename();
	$live_site = uddeIMgetPath('live_site');

	$input = Factory::getApplication()->getInput();
	$Itemid 	= uddeIMinputString($input, 'Itemid');
	if (!$Itemid || !isset($Itemid) || empty( $Itemid )) {
		$Itemid = uddeIMgetItemid($config);
	} else if ($config->overwriteitemid) {
		$Itemid = (int)$config->useitemid;
	}
	$item_id = (int)$Itemid;

	$username = stripslashes( strval( uddeIMinputString($input, 'user', '') ));
	$passwd   = stripslashes( strval( uddeIMinputString($input, 'pass', '') ));
	$showall  = (int) $input->getInt('showall', 0);
	$type  	  = (int) $input->getInt('type', 0);

	$row = uddeIMselectUserrecordFromUsername($username, $config);
	// The key comes first: without a valid key every request gets the same answer.
	if (!$row || $passwd === '' || !hash_equals(uddeIMrssToken($row->password), $passwd)) {
		uddeIMrssOutputHeader($versionstring);
		uddeIMrssOutputItem($type, "Code=3", _UDDEIM_RSS_WRONGPASSWORD, "");
		uddeIMrssOutputFooter();
		return;
	}

	$gid = uddeIMgetGID($row->id);	// $userid
	$access = clone $config;		// the access check needs the groups of the owner of the feed
	$access->usergid = $gid;
	if ($row->block || uddeIMcheckMailboxAccess((int)$row->id, $access) !== null) {
		uddeIMrssOutputHeader($versionstring);
		uddeIMrssOutputItem($type, "Code=5", _UDDEIM_RSS_USERBLOCKED, "");
		uddeIMrssOutputFooter();
		return;
	}
	if (!$config->enablerss || ($config->enablerss==2 && !uddeIMisAdmin($gid) && !uddeIMisAdmin2($gid, $config))) {
		uddeIMrssOutputHeader($versionstring);
		uddeIMrssOutputItem($type, "Code=2", _UDDEIM_RSS_NOTALLOWED, "");
		uddeIMrssOutputFooter();
		return;
	}

	uddeIMrssOutputHeader($versionstring);

	$filter = "";
	if (!$showall) {
		$filter = "AND a.toread=0 ";
	}

	$limit = "";
	if ($config->rsslimit)
		$limit = " LIMIT ".(int)$config->rsslimit;
		
	$userid = uddeIMgetIDfromUsername($username, $config, true);
	$sql = "SELECT a.*, b.".($config->realnames ? "name" : "username")." AS fromname FROM `#__uddeim` AS a LEFT JOIN `#__users` AS b ON a.fromid=b.id WHERE a.toid=".(int)$userid." AND a.totrash=0 AND a.archived=0 AND `a`.`delayed`=0".uddeIMnotExpired('a.')." ".$filter."ORDER BY a.datum DESC".$limit;

	$database->setQuery($sql);
	$rows = $database->loadObjectList();
	if (!$rows) {
		$pms_show = uddeIMsefRelToAbs("index.php?option=com_uddeim&Itemid=".$item_id);
		uddeIMrssOutputItem($type,($showall ? "Code=0" : "Code=1"),
								  ($showall ? _UDDEIM_RSS_NOMESSAGES : _UDDEIM_RSS_NONEWMESSAGES), 
								  "", $pms_show);
	} else {
		foreach ($rows as $row) {
			$fromname = uddeIMevaluateUsername($row->fromname, $row->fromid, $row->publicname);
			if($row->systemmessage)
				$fromname = $row->systemmessage;
			if ($row->cryptmode==2 || $row->cryptmode==4)
				$pms_show = uddeIMsefRelToAbs("index.php?option=com_uddeim&Itemid=".$item_id."&task=showpass&messageid=".$row->id);
			else
				$pms_show = uddeIMsefRelToAbs("index.php?option=com_uddeim&Itemid=".$item_id."&task=show&messageid=".$row->id);
			$cm = uddeIMgetMessage($row->message, "", $row->cryptmode, $row->crypthash, $config->cryptkey);
			$cm = stripslashes($cm);
			if($row->systemflag || $config->allowbb) {					
				$cm = uddeIMbbcode_strip($cm);
			}
			$cm = str_replace("&</br>", " ", $cm ?? '');

			$title = uddeIMrssText($fromname.": ".mb_substr($cm, 0, 30, 'UTF-8'));
			$pubdate = date("r",$row->datum-(int)($config->timezone*3600));
			$desc = uddeIMrssText(mb_substr($cm, 0, 500, 'UTF-8'));
			uddeIMrssOutputItem(0, "", $title, $desc, $pms_show, $pubdate, "uddeim-".$row->id);
		}
	}
	uddeIMrssOutputFooter();
}


/** Text for the XML of the feed, without characters that XML does not allow; a complete character code such as &#8364; stays. */
function uddeIMrssText($text) {
	$text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]|\xEF\xBF[\xBE\xBF]/', '', (string)$text);
	$text = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	return preg_replace_callback('/&amp;#([0-9]+);/', static function ($match) {
		$allowed = mb_chr((int)$match[1], 'UTF-8') !== false && !in_array((int)$match[1], array(0xFFFE, 0xFFFF), true)
			&& ((int)$match[1] >= 32 || in_array((int)$match[1], array(9, 10, 13), true));
		return $allowed ? '&#'.$match[1].';' : $match[0];
	}, $text);
}

function uddeIMrssOutputItem($type, $code, $title, $desc, $link=null, $pdate=null, $guid=null) {
	echo "<item>\n";
	if ($type) {
		if (!is_null($code))	echo "<title>".$code."</title>\n";
	} else {
		if (!is_null($title))	echo "<title>".$title."</title>\n";
	}
	if (!is_null($link))	echo "<link>".$link."</link>\n";
	if (!is_null($desc))	echo "<description>".$desc."</description>\n";
	if (!is_null($pdate))	echo "<pubDate>".$pdate."</pubDate>\n";
	if (!is_null($guid))	echo "<guid isPermaLink=\"false\">".$guid."</guid>\n";
	echo "</item>\n";
}

function uddeIMrssOutputHeader($versionstring) {
	$sitename = uddeIMgetSitename();
	$live_site = uddeIMgetPath('live_site');

	$encoding = "utf-8";
	header('Content-type: application/xml');
	echo "<?xml version=\"1.0\" encoding=\"".$encoding."\"?>\n";
	echo "<!-- ".$versionstring." -->\n";
	echo "<rss version=\"2.0\">\n";
	echo "<channel>\n";
	echo "<title>".stripslashes(htmlspecialchars($sitename ?? ''))."</title>\n";
	echo "<link>".$live_site."</link>\n";
	echo "<description>".uddeIMrssText(uddeIMgetMetaDesc())."</description>\n";
	echo "<language>".strtolower(uddeIMgetLocale())."</language>\n";
	echo "<lastBuildDate>".date("r")."</lastBuildDate>\n";
	echo "<image>\n";
	echo "<title>Powered by uddeIM</title>\n";
	echo "<url>".$live_site."/components/com_uddeim/templates/images/rss_logo.png</url>\n";
	echo "<link>".$live_site."</link>\n";
	echo "<width>128</width>\n";
	echo "</image>\n";
}

function uddeIMrssOutputFooter() {
	echo "</channel>\n";
	echo "</rss>\n";
}
