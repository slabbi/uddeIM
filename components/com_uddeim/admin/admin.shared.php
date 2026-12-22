<?php
// ********************************************************************************************
// @title         udde Instant Messages (uddeIM)
// @description   Instant Messages System for Joomla 5, admin shared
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

// The installer may already have loaded the packaged defaults during preflight.
if (!class_exists('UddeimConfigDefaults', false)) {
	require_once __DIR__ . '/ConfigDefaults.php';
}

// some global variables
global $versionstring, $checkversion, $checkhotfix, $configversion;
$checkversion	= "5.6.3";							// version as above for check for update - this is the version we have
$versionstring	= "uddeIM " . $checkversion;						// version string for about boxes
$checkhotfix	= "0";								// version as above for check for update - this is the version we have
$configversion	= UddeimConfigDefaults::CONFIG_VERSION;	// database-backed configuration version

function uddeIMgetVersionArray() {
	global $versionstring, $checkversion, $checkhotfix;
	$temp = Array();
	$temp["version"] = $checkversion;		// e.g. "2.1"
	$temp["hotfix"]  = $checkhotfix;		// e.g. "0"
	$temp["text"]  	 = $versionstring;		// e.g. "uddeIM 2.1/stable"
	return $temp;
}

function uddeIMregisterHook($event, $callback) {
	global $uddeIMhook;
	if (class_exists('uddeIMhookclass')) {			// Plugin has been loaded, so the class exists
		if (is_callable($callback)) {
			$uddeIMhook->registerCallback($event, $callback);
			return true;
		}
	}
	return false;
}
function uddeIMemit($event, $params) {
	global $uddeIMhook;
	if (class_exists('uddeIMhookclass'))			// Plugin has been loaded, so the class exists
		$uddeIMhook->emit($event, $params);
}

function uddeIMcheckJversion() {					// borrowed from Cummunity Builder, -1 = Mambo>=4.6, 0 = Mambo <=4.5/J1.0, 1 = J1.5
	// API version:
	// =0 = mambo 4.5.0-4.5.3+Joomla 1.0.x
	// =1 = Joomla! 1.5
	// =2 = Joomla! 1.6
	// =3 = Joomla! 1.7
	// =4 = Joomla! 2.5
	// =5 = Joomla! 3
	// =6 = Joomla! 3.1
	// =7 = Joomla! 3.2
	// =8 = Joomla! 3.3-3.8
	// >2 = newer ones: maybe compatible
	// <0 = -1: Mambo 4.6
	
	$version = uddeIMgetVersion();

    $shortVersion = $version->getShortVersion();
		if (!strncasecmp($shortVersion, "3.0", 3)) {
			$ver = 5;
		} elseif (!strncasecmp($shortVersion, "3.1", 3)) {
			$ver = 6;
		} elseif (!strncasecmp($shortVersion, "3.2", 3)) {
			$ver = 7;
		} elseif (!strncasecmp($shortVersion, "3.3", 3)) {
			$ver = 8;
		} elseif (!strncasecmp($shortVersion, "4.1", 3)) {
			$ver = 9;
		} else {
            $ver = 10;
        }
//	} else {
//		$ver = 0;
//	}
	return $ver;
}

// $groupsadmin
// $groupsspecial
function uddeIMisAdmin2($my_gid, $config) {
	$new = is_array($my_gid) ? array_intersect($my_gid, explode(",", $config->groupsadmin ?? '')) : 0;
	return !empty($new);
}

function uddeIMisSpecial2($my_gid, $config) {
	$new = is_array($my_gid) ? array_intersect($my_gid, explode(",", $config->groupsspecial ?? '')) : 0;
	return !empty($new);
}

function getAdditonalGroups(&$add_special, &$add_admin, $config) {
	// BUGBUG: should change this in something more stable
	$tadd_admin = trim($config->groupsadmin);
	if ($tadd_admin)
		$tadd_admin = "," . $tadd_admin;
	$tadd_special = trim($config->groupsspecial);
	if ($tadd_special)
		$tadd_special = "," . $tadd_special;
	$add_admin = $tadd_admin;
	$add_special = $tadd_special;
}		

function uddeIMshowValueNULL($value) {
	if (is_null($value))
		return "---";
	return ($value) ? _UDDEADM_USERSET_YES : _UDDEADM_USERSET_NO;
}

function uddeIMshowTick($value,$opacity=false) {
	$pathtosite  = uddeIMgetPath('live_site');
	$temp="";
	if ($opacity)
		$temp = "style='opacity: 0.30; -moz-opacity: 0.30; filter:alpha(opacity=30);' ";
	echo "<img ".$temp."src='".$pathtosite."/components/com_uddeim/templates/images/".($value ? "tick.png" : "publish_x.png")."' alt='".($value ? _UDDEADM_USERSET_YES : _UDDEADM_USERSET_NO)."' border='0' height='12' width='12' />";
}

function uddeIMcheckPlugin($plugin) {
	$pathtoadmin = uddeIMgetPath('admin');
	$pathtouser = uddeIMgetPath('user');
	switch($plugin) {
		case 'mcp':			$plugin = $pathtoadmin.'/admin.mcp.php';
							break;
		case 'spamcontrol':	$plugin = $pathtoadmin.'/admin.spamcontrol.php';
							break;
		case 'postbox':		$plugin = $pathtouser.'/postbox.php';
							break;
		case 'pfrontend':	$plugin = $pathtouser.'/pfrontend.php';
							break;
		case 'rss':			$plugin = $pathtouser.'/rss.php';
							break;
		case 'attachment':	$plugin = $pathtouser.'/attachment.php';
							break;
		default:			return null;
	}
	if (file_exists($plugin) && is_file($plugin))
		return $plugin;
	return null;
}

function uddeIMcheckVersionPlugin($plugin) {
	switch($plugin) {
		case 'mcp':			if (function_exists("uddeIMcheckPluginMCP"))
								if (uddeIMcheckPluginMCP()>=7)
									return true;
							break;
		case 'spamcontrol':	if (function_exists("uddeIMcheckPluginASC"))
								if (uddeIMcheckPluginASC()>=7)
									return true;
							break;
		case 'postbox':		if (function_exists("uddeIMcheckPluginPB"))
								if (uddeIMcheckPluginPB()>=7)
									return true;
							break;
		case 'pfrontend':	if (function_exists("uddeIMcheckPluginPF"))
								if (uddeIMcheckPluginPF()>=7)
									return true;
							break;
		case 'rss':			if (function_exists("uddeIMcheckPluginRSS"))
								if (uddeIMcheckPluginRSS()>=7)
									return true;
							break;
		case 'attachment':	if (function_exists("uddeIMcheckPluginA"))
								if (uddeIMcheckPluginA()>=7)
									return true;
							break;
		default:			return false;
	}
	return false;
}

function uddeIMcheckCB() {
	return uddeIMfileExists("/components/com_comprofiler/comprofiler.php");
}

function uddeIMcheckCBE() {
	return uddeIMfileExists("/administrator/components/com_comprofiler/enhanced_admin/enhanced_config.php");
}

function uddeIMcheckCBE2() {
	return uddeIMfileExists("/administrator/components/com_cbe/enhanced_admin/enhanced_config.php");
}

function uddeIMcheckFB() {
	return uddeIMfileExists("/components/com_fireboard/fireboard.php");
}

function uddeIMcheckAG() {
	return uddeIMfileExists("/components/com_agora/agora.php");
}

function uddeIMcheckKU() {
    $k1 = Joomla\CMS\Component\ComponentHelper::isEnabled ( 'com_kunena', true );
	$k2 = class_exists('Kunena\Forum\Libraries\Forum\KunenaForum') && Kunena\Forum\Libraries\Forum\KunenaForum::isCompatible('6.0') && Kunena\Forum\Libraries\Forum\KunenaForum::installed();
    return $k1 || $k2;
}

function uddeIMcheckNB() {
	return uddeIMfileExists("/components/com_ninjaboard/ninjaboard.php");
}

function uddeIMcheckJS() {
	return uddeIMfileExists("/components/com_community/community.php");
}

function uddeIMcheckCM() {
	return uddeIMfileExists("/components/com_joocm/joocm.php");
}

function uddeIMcheckAUP() {
	return uddeIMfileExists("/components/com_alphauserpoints/helper.php");
}

function uddeDate($ofwhat, $config, $timezone=0) {
	global $udde_smon, $udde_lmon, $udde_sweekday, $udde_lweekday;

	$ofwhat += (3600 * $timezone);
	
	$mosConfig_lang = uddeIMgetLang();
	if ($mosConfig_lang=="farsi" && $config->stime) {
		if (function_exists('udde_pdate')) {
			$wert = udde_pdate($config->datumsformat, $ofwhat, 1);
			return $wert;
		}
	}

	$monat			= trim(date('m', $ofwhat));		// month "05"
	$monat 			= doubleval($monat);			// month 5
	$wochentag 		= trim(date('w', $ofwhat));		// weekday 0-6 (Su-Sa)
	$ori_lweekday	= date('l', $ofwhat);			// Monday-Sunday
	$ori_lmonth		= date('F', $ofwhat);			// January-December
	$ori_sweekday	= date('D', $ofwhat);			// Mon-Sun
	$ori_smonth		= date('M', $ofwhat);			// Jan-Dec

	$wert			= date($config->datumsformat, $ofwhat);	// use template for date format

	if (strstr($config->datumsformat, "l")) {
		$wert=str_replace($ori_lweekday, $udde_lweekday[$wochentag], $wert);
	}
	if (strstr($config->datumsformat, "F")) {
		$wert=str_replace($ori_lmonth, $udde_lmon[$monat], $wert);
	}
	if (strstr($config->datumsformat, "D")) {
		$wert=str_replace($ori_sweekday, $udde_sweekday[$wochentag], $wert);
	}
	if (strstr($config->datumsformat, "M")) {
		$wert=str_replace($ori_smonth, $udde_smon[$monat], $wert);
	}
	return $wert;
}

function uddeLdate($ofwhat, $config, $timezone=0) {
	global $udde_smon, $udde_lmon, $udde_sweekday, $udde_lweekday;

	$ofwhat += (3600 * $timezone);

	$mosConfig_lang = uddeIMgetLang();
	if ($mosConfig_lang=="farsi" && $config->stime) {
		if (function_exists('udde_pdate')) {
			$wert = udde_pdate($config->ldatumsformat, $ofwhat);
			return $wert;
		}
	}

	$monat			= trim(date('m', $ofwhat));		// month "05"
	$monat 			= doubleval($monat);			// month 5
	$wochentag 		= trim(date('w', $ofwhat));		// weekday 0-6 (Su-Sa)
	$ori_lweekday	= date('l', $ofwhat);			// Monday-Sunday
	$ori_lmonth		= date('F', $ofwhat);			// January-December
	$ori_sweekday	= date('D', $ofwhat);			// Mon-Sun
	$ori_smonth		= date('M', $ofwhat);			// Jan-Dec

	$wert			= date($config->ldatumsformat, $ofwhat);

	if (strstr($config->ldatumsformat, "l")) {
		$wert=str_replace($ori_lweekday, $udde_lweekday[$wochentag], $wert);
	}
	if (strstr($config->ldatumsformat, "F")) {
		$wert=str_replace($ori_lmonth, $udde_lmon[$monat], $wert);
	}
	if (strstr($config->ldatumsformat, "D")) {
		$wert=str_replace($ori_sweekday, $udde_sweekday[$wochentag], $wert);
	}
	if (strstr($config->ldatumsformat, "M")) {
		$wert=str_replace($ori_smonth, $udde_smon[$monat], $wert);
	}
	return $wert;
}

function uddeIMgetCharsetalias($notalias) {
	$notalias=strtoupper($notalias);
	switch ($notalias) {
		case "ISO-8859-1":			$analias="ISO-8859-1";		break;
		case "ISO88591":			$analias="ISO-8859-1";		break;
		case "ISO8859-1":			$analias="ISO-8859-1";		break;
		case "ISO-8859-8":			$analias="ISO-8859-8";		break;
		case "ISO8859-8":			$analias="ISO-8859-8";		break;
		case "ISO-8859-15":			$analias="ISO-8859-15";		break;
		case "ISO8859-15":			$analias="ISO-8859-15";		break;
		case "UTF8":				$analias="UTF-8";			break;
		case "UTF-8":				$analias="UTF-8";			break;
		case "CP866":				$analias="cp866";			break;
		case "IBM866":				$analias="cp866";			break;
		case "866":					$analias="cp866";			break;
		case "CP1251":				$analias="cp1251";			break;
		case "1251":				$analias="cp1251";			break;
		case "WINDOWS-1251":		$analias="cp1251";			break;
		case "WINDOWS1251":			$analias="cp1251";			break;			
		case "WIN-1251":			$analias="cp1251";			break;
		case "CP1252":				$analias="cp1252";			break;
		case "1252":				$analias="cp1252";			break;
		case "WINDOWS-1252":		$analias="cp1252";			break;
		case "WINDOWS1252":			$analias="cp1252";			break;			
		case "KOI8-R":				$analias="KOI8-R";			break;
		case "KOI8R":				$analias="KOI8-R";			break;
		case "KOI8-RU":				$analias="KOI8-R";			break;
		case "BIG5":				$analias="BIG5";			break;
		case "950":					$analias="BIG5";			break;
		case "GB2312":				$analias="GB2312";			break;
		case "936":					$analias="GB2312";			break;
		case "BIG5-HKSCS":			$analias="BIG5-HKSCS";		break;
		case "SHIFT_JIS":			$analias="Shift_JIS";		break;
		case "SJIS":				$analias="Shift_JIS";		break;
		case "932":					$analias="Shift_JIS";		break;
		case "EUC-JP":				$analias="EUC-JP";			break;
		case "EUCJP":				$analias="EUC-JP";			break;
		default:					$analias="ISO-8859-1";		break;
	}
	return $analias;
}

function uddeIMgetCharsetMailalias($analias) {
	$analias=strtoupper($analias);
	switch ($analias) {
		case "ISO8859-1":			$notalias="ISO-8859-1";		break;
		case "ISO88591":			$notalias="ISO-8859-1";		break;			
		case "ISO-8859-1":			$notalias="ISO-8859-1";		break;
		case "ISO-8859-8":			$notalias="ISO-8859-8";		break;
		case "ISO8859-8":			$notalias="ISO-8859-8";		break;
		case "ISO-8859-15":			$notalias="ISO-8859-15";	break;
		case "ISO8859-15":			$notalias="ISO-8859-15";	break;
		case "UTF8":				$notalias="UTF-8";			break;
		case "UTF-8":				$notalias="UTF-8";			break;
		case "IBM866":				$notalias="ibm866";			break;
		case "866":					$notalias="ibm866";			break;
		case "CP866":				$notalias="ibm866";			break;
		case "CP1251":				$notalias="Windows-1251";	break;
		case "WINDOWS-1251":		$notalias="Windows-1251";	break;
		case "WINDOWS1251":			$notalias="Windows-1251";	break;			
		case "WIN-1251":			$notalias="Windows-1251";	break;
		case "1251":				$notalias="Windows-1251";	break;
		case "CP1252":				$notalias="Windows-1252";	break;
		case "WINDOWS1252":			$notalias="Windows-1252";	break;			
		case "WINDOWS-1252":		$notalias="Windows-1252";	break;
		case "1252":				$notalias="Windows-1252";	break;
		case "KOI8-RU":				$notalias="KOI8-R";			break;
		case "KOI8R":				$notalias="KOI8-R";			break;
		case "KOI8-R":				$notalias="KOI8-R";			break;		
		case "BIG5":				$notalias="Big5";			break;		
		case "950":					$notalias="Big5";			break;
		case "GB2312":				$notalias="GB2312";			break;			
		case "936":					$notalias="GB2312";			break;
		case "BIG5-HKSCS":			$notalias="BIG5-HKSCS";		break;
		case "SJIS":				$notalias="Shift_JIS";		break;
		case "SHIFT_JIS":			$notalias="Shift_JIS";		break;			
		case "932":					$notalias="Shift_JIS";		break;
		case "EUC-JP":				$notalias="EUC-JP";			break;
		case "EUCJP":				$notalias="EUC-JP";			break;
		default:					$notalias=$analias;			break;
	}
	if(!$notalias) {
		$notalias="ISO-8859-1";
	}
	return $notalias;
}

function uddeIMloadLanguage($pathtoadmin, $config) {
	global $udde_smon, $udde_lmon, $udde_sweekday, $udde_lweekday;
	$mosConfig_lang = uddeIMgetLang();
	// Get right language file or use english
	$postfix = "";
	$usedlanguage="";
	if ($config->languagecharset)
		$postfix = ".utf8";
	if (file_exists($pathtoadmin.'/language'.$postfix.'/'.$mosConfig_lang.'.php')) {
		include_once($pathtoadmin.'/language'.$postfix.'/'.$mosConfig_lang.'.php');
		$usedlanguage='/language'.$postfix.'/'.$mosConfig_lang.'.php';
	} elseif (file_exists($pathtoadmin.'/language'.$postfix.'/english.php')) {
		include_once($pathtoadmin.'/language'.$postfix.'/english.php');
		$usedlanguage='/language'.$postfix.'/english.php';
	} elseif (file_exists($pathtoadmin.'/language/english.php')) {
		include_once($pathtoadmin.'/language/english.php');
		$usedlanguage='/language/english.php';
	}
	// register vars from language file
	$GLOBALS['udde_smon'] = $udde_smon;
	$GLOBALS['udde_lmon'] = $udde_lmon;
	$GLOBALS['udde_sweekday'] = $udde_sweekday;
	$GLOBALS['udde_lweekday'] = $udde_lweekday;
	return $usedlanguage;
}

function uddeIMcheckConfig($pathtouser, $pathtoadmin, &$config) {
	$mosConfig_sitename = uddeIMgetSitename();
	// adjust non acceptable values

	if ((int)$config->ReadMessagesLifespan<1) 		{ $config->ReadMessagesLifespan = 1; }
	if ((int)$config->ReadMessagesLifespan>60000) 	{ $config->ReadMessagesLifespan = 60000; }

	if ((int)$config->UnreadMessagesLifespan<1)		{ $config->UnreadMessagesLifespan = 1; }
	if ((int)$config->UnreadMessagesLifespan>60000)	{ $config->UnreadMessagesLifespan = 60000; }

	if ((int)$config->SentMessagesLifespan<1) 		{ $config->SentMessagesLifespan = 1; }
	if ((int)$config->SentMessagesLifespan>60000) 	{ $config->SentMessagesLifespan = 60000; }

	if ((float)$config->TrashLifespan<0.01)			{ $config->TrashLifespan = 0.01; }
	if ((float)$config->TrashLifespan>60000)		{ $config->TrashLifespan = 60000; }

	if ((float)$config->waitdays<0)					{ $config->waitdays = 0; }
	if ((float)$config->waitdays>360)				{ $config->waitdays = 360; }

	if ((int)$config->firstwordsinbox<8) 			{ $config->firstwordsinbox = 8; }
	if ((int)$config->firstwordsinbox>1024) 		{ $config->firstwordsinbox = 1024; }

	if ((int)$config->longwaitingdays<14) 			{ $config->longwaitingdays = 14; }
	if ((int)$config->longwaitingdays>32768) 		{ $config->longwaitingdays = 32768; }

	if ((int)$config->maxlength<0)		 			{ $config->maxlength = 0; }
	if ((int)$config->maxlength>65536) 				{ $config->maxlength = 65536; }

	if ((int)$config->maxarchive<10)		 		{ $config->maxarchive = 10; }
	if ((int)$config->perpage<0)		 			{ $config->perpage = 0; }
	if ((int)$config->inboxlimit<0)		 			{ $config->inboxlimit = 0; }
	if ((int)$config->maxrecipients<0)		 		{ $config->maxrecipients = 0; }

	if ((int)$config->captchalen<1)		 			{ $config->captchalen = 1;	}
	if ((int)$config->captchalen>8)		 			{ $config->captchalen = 8;	}

	if ((int)$config->maxonlists<1)		 			{ $config->maxonlists = 1; }
	if ((int)$config->timedelay<0)		 			{ $config->timedelay = 0; }

	if ((int)$config->rows<1)		 				{ $config->rows = 1; }
	if ((int)$config->cols<10)		 				{ $config->cols = 10; }
	if ((int)$config->width<0)			 			{ $config->width = 0; }
	if ((int)$config->rsslimit<0)		 			{ $config->rsslimit = 0; }

	if ((int)$config->maxsizeattachment<0)		 	{ $config->maxsizeattachment = 0; }
	if ((int)$config->maxattachments<0)			 	{ $config->maxattachments = 0; }

	if(!$config->charset) 							{ $config->charset="ISO8859-1"; }
	if(!$config->mailcharset) 						{ $config->mailcharset="ISO8859-1";	}
	if(!$config->sysm_username) 					{ $config->sysm_username=$mosConfig_sitename; }

	$plugin_attachment = 0;
	if (uddeIMcheckPlugin('attachment'))
		$plugin_attachment = 1;

	$plugin_rss = 0;
	if (uddeIMcheckPlugin('rss'))
		$plugin_rss = 1;

	$plugin_public = 0;
	if (uddeIMcheckPlugin('pfrontend'))
		$plugin_public = 1;

	$plugin_spamcontrol = 0;
	if (uddeIMcheckPlugin('spamcontrol'))
		$plugin_spamcontrol = 1;

	$plugin_mcp = 0;
	if (uddeIMcheckPlugin('mcp'))
		$plugin_mcp = 1;

	$plugin_postbox = 0;
	if (uddeIMcheckPlugin('postbox'))
		$plugin_postbox = 1;

	if (!$plugin_attachment) {
		$config->enableattachment = 0;
	}
	if (!$plugin_rss) {
		$config->enablerss = 0;
	}
	if (!$plugin_public) {
		$config->pubfrontend = 0;
	}
	if (!$plugin_spamcontrol) {
		$config->reportspam = 0;
	}
	if (!$plugin_mcp) {
		$config->modnewusers = 0;
		$config->modpubusers = 0;
	}
	if (!$plugin_postbox) {
		$config->enablepostbox = 0;
	}
}

function uddeIMdoShowAllUsers($myself, $my_gid, $config, $mode, $enabled=1, $defaultvalue=0) {
	$database = uddeIMgetDatabase();

	$sep=",";
	if ($config->separator==1)
		$sep=";";

	if (uddeIMcheckJversion()>=2) {		// greater J1.6
		$hide = "";
		if ($config->hideusers)
			$hide = "AND u.id NOT IN (".uddeIMquoteSmart($config->hideusers).") ";

		$hide2 = "";
		if (uddeIMisReggedOnly($my_gid) && $config->blockgroups)
			$hide2 = "AND g.id NOT IN (".uddeIMquoteSmart($config->blockgroups).") ";

		getAdditonalGroups($add_special, $add_admin, $config);
		switch ($config->hideallusers) {
			case 3:		// special users
				$sql="SELECT DISTINCT ".uddeIMrecipientNameSQL("u", $config)." AS displayname, u.id 
						FROM (`#__users` AS u INNER JOIN `#__user_usergroup_map` AS um ON u.id=um.user_id) 
							INNER JOIN `#__usergroups` AS g ON um.group_id=g.id 
							WHERE u.block=0 AND g.id NOT IN (3,4,5,6,7,8".$add_admin.$add_special.") AND u.id<>".$myself." ".$hide.$hide2."ORDER BY displayname";
				break;
			case 2:		// admins
				$sql="SELECT DISTINCT ".uddeIMrecipientNameSQL("u", $config)." AS displayname, u.id 
						FROM (`#__users` AS u INNER JOIN `#__user_usergroup_map` AS um ON u.id=um.user_id) 
							INNER JOIN `#__usergroups` AS g ON um.group_id=g.id 
							WHERE u.block=0 AND g.id NOT IN (7,8".$add_admin.") AND u.id<>".$myself." ".$hide.$hide2."ORDER BY displayname";
				break;
			case 1:		// superadmins
				$sql="SELECT DISTINCT ".uddeIMrecipientNameSQL("u", $config)." AS displayname, u.id 
						FROM (`#__users` AS u INNER JOIN `#__user_usergroup_map` AS um ON u.id=um.user_id) 
							INNER JOIN `#__usergroups` AS g ON um.group_id=g.id 
							WHERE u.block=0 AND g.id NOT IN (8) AND u.id<>".$myself." ".$hide.$hide2."ORDER BY displayname";
				break;
			default:	// none
				$sql="SELECT DISTINCT ".uddeIMrecipientNameSQL("u", $config)." AS displayname, u.id 
						FROM (`#__users` AS u INNER JOIN `#__user_usergroup_map` AS um ON u.id=um.user_id) 
							INNER JOIN `#__usergroups` AS g ON um.group_id=g.id 
							WHERE u.block=0 AND u.id<>".$myself." ".$hide.$hide2."ORDER BY displayname";
				break;
		}

	if (uddeIMisAdmin($my_gid) || uddeIMisAdmin2($my_gid, $config))		// do not hide users when it is an admin
			$sql="SELECT ".uddeIMrecipientNameSQL("u", $config)." AS displayname, u.id FROM `#__users` AS u WHERE u.block=0 AND u.id<>".$myself." ORDER BY displayname";
	}

	$database->setQuery($sql);
	$rows=$database->loadObjectList();
	if (!$rows)
		$rows = array();
	
	if ($mode==1) {					// CREATE NEW MESSAGE
		$onchange = "const field = this.form.elements.to_name; "
			. "const rejected = field.dataset.uddeimRejectedRecipient; ";
		if ($config->allowmultipleuser) {
			$onchange .= "let current = field.value; "
				. "if (this.value && rejected && current === field.dataset.uddeimOriginalRecipients) { "
				. "current = current.split('$sep').map(name => name.trim())"
				. ".filter(name => name && name !== rejected).join('$sep'); } "
				. "field.value = current && this.value ? current + '$sep' + this.value : this.value; ";
		} else {
			$onchange .= "field.value = this.value; ";
		}
		$onchange .= "const display = this.form.querySelector('[data-uddeim-recipient-display]'); "
			. "if (display) display.textContent = field.value; "
			. "if (this.value && rejected) { "
			. "delete field.dataset.uddeimRejectedRecipient; delete field.dataset.uddeimOriginalRecipients; "
			. "field.style.backgroundColor = ''; if (display) display.style.backgroundColor = ''; "
			. "this.form.querySelector('[data-uddeim-rejected-name]').hidden = true; }";
		$allnames = '<select size="1" class="inputbox" name="userlist" onchange="'.$onchange.'">';
		$allnames.="<option value=\"\">&nbsp;</option>";
		foreach ($rows as $row) {
			$displayname = htmlspecialchars($row->displayname, ENT_QUOTES | ENT_SUBSTITUTE, $config->charset);
			$allnames .= '<option value="'.$displayname.'">'.$displayname.'</option>';
		}
		$allnames.="</select>";
		echo _UDDEIM_USERLIST."<br />";

	} elseif ($mode==2) {				// AUTOFORWARDING BOX
		$allnames="<select size=\"1\" class=\"inputbox\" name=\"autoforwardid\"".($enabled==1 ? "" : " disabled=\"disabled\"").">";
		foreach ($rows as $row) {
			$allnames.="<option value=\"".$row->id."\"".($defaultvalue==$row->id ? " selected=\"selected\"" : "").">".htmlspecialchars($row->displayname, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')."</option>";
		}
		$allnames.="</select>";

	} elseif ($mode ==3) {  // AUTOCOMPLETE List
        $allnames = json_encode($rows,JSON_PARTIAL_OUTPUT_ON_ERROR);

	} else {								// NOT USED
		$allnames="<select size=\"1\" class=\"inputbox\" name=\"userlist\">";
		$allnames.="<option value=\"0\">WRONG FUNCTION CALL</option>";
		foreach ($rows as $row) {
			$allnames.="<option value=\"".$row->displayname."\">".$row->displayname."</option>";
		}
		$allnames.="</select>";
	}
	echo $allnames;
}

function uddeIMdoPrune($config) {
	$database = uddeIMgetDatabase();

	$rightnow=uddetime($config->timezone);

	// trash read messages after configured time frame, doesn't matter if these messages are intern, from public users or deleted users
	$offset=$config->ReadMessagesLifespan*86400;
	$timeframe=$rightnow-$offset;

	$sql="UPDATE `#__uddeim` SET totrash=1, totrashdate=".$rightnow." WHERE archived=0 AND toread=1 AND totrash=0 AND datum<".$timeframe;
	$database->setQuery($sql);
	$queryresult = $database->execute();
	
	// trash unread messages after configured time frame, doesn't matter if these messages are intern, from public users or deleted users
	// messages that wait for approval stay, the recipient has not seen them yet
	$offset=$config->UnreadMessagesLifespan*86400;
	$timeframe=$rightnow-$offset;

	$sql="UPDATE `#__uddeim` SET totrash=1, totrashdate=".$rightnow." WHERE archived=0 AND toread=0 AND totrash=0 AND `delayed`=0 AND datum<".$timeframe;	
	$database->setQuery($sql);
	$queryresult = $database->execute();
	
	// trash sent messages after configured time frame, doesn't matter if these messages are intern, from public users or deleted users
	$offset=$config->SentMessagesLifespan*86400;
	$timeframe=$rightnow-$offset;
	$sql="UPDATE `#__uddeim` SET totrashoutbox=1, totrashdateoutbox=".$rightnow." WHERE totrashoutbox=0 AND datum<".$timeframe;
	$database->setQuery($sql);
	$queryresult = $database->execute();

	// DELETE
	// delete messages from trashcans after configured time frame (both, sender and receiver, must have trashed the message), doesn't matter if these messages are intern, from public users or deleted users
	$offset=((float)$config->TrashLifespan)*86400;
	$timeframe=$rightnow-$offset;
 
	$sql="DELETE FROM `#__uddeim` WHERE (totrashoutbox=1 AND totrashdateoutbox<".$timeframe.") AND (totrash=1 AND totrashdate<".$timeframe.")";
	$database->setQuery($sql);
	$queryresult = $database->execute();
	
	// DELETE
	// delete "copy to author" messages from trashcans after configured time frame, fromid is same as toid
	$offset=((float)$config->TrashLifespan)*86400;
	$timeframe=$rightnow-$offset;
	$sql="DELETE FROM `#__uddeim` WHERE (fromid=toid) AND (totrash=1 AND totrashdate<".$timeframe.")";
	$database->setQuery($sql);
	$queryresult = $database->execute();

	// erase unread expired messages
	$sql="DELETE FROM `#__uddeim` WHERE toread=0 AND expires>0 AND expires<".$rightnow;
	$database->setQuery($sql);
	$queryresult = $database->execute();
}

function uddeIMdoFilePrune($config) {
	$database = uddeIMgetDatabase();
	$uploaddir = uddeIMgetPath('absolute_path')."/images/uddeimfiles";

	$rightnow=uddetime($config->timezone);

	// mid=-1: file waits for the confirmation of a system message, keep it for one day
	$sql = "SELECT count(b.id) AS count,a.id,a.filename,a.tempname,a.fileid FROM `#__uddeim_attachments` AS a LEFT JOIN `#__uddeim` AS b ON a.mid=b.id WHERE a.mid<>-1 OR a.datum<".($rightnow-86400)." GROUP BY a.fileid HAVING count=0";
	$database->setQuery( $sql );
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();

	foreach ($value as $key => $row) {
		if (file_exists($uploaddir."/".$row->tempname))
			unlink($uploaddir."/".$row->tempname);
		$sql="DELETE FROM `#__uddeim_attachments` WHERE fileid=".$database->Quote($row->fileid);
		$database->setQuery($sql);
		try {
			$database->execute();
		} catch(Exception $e) {
			throw new Exception("SQL error when attempting to delete an attachment. " . get_class($e));
		}
	}
}

// Without $ids all waiting files are removed.
function uddeIMpreSaveAttachmentsRemove($config, $ids = null) {
	$database = uddeIMgetDatabase();
	$uploaddir = uddeIMgetPath('absolute_path')."/images/uddeimfiles";
	
	$where = "mid=-1";
	if ($ids !== null) {
		if (!$ids)
			return;
		$where .= " AND fileid IN (".implode(',', array_map(array($database, 'quote'), $ids)).")";
	}
	$sql = "SELECT * FROM `#__uddeim_attachments` WHERE ".$where;
	$database->setQuery( $sql );
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();

	if (count($value)>0) {		// we have temporary file markers, so remove the files and all entries
		foreach ($value as $key => $row) {
			if (file_exists($uploaddir."/".$row->tempname))
				unlink($uploaddir."/".$row->tempname);
		}
		$sql = "DELETE FROM `#__uddeim_attachments` WHERE ".$where;
		$database->setQuery($sql);
		try {
			$database->execute();
		} catch(Exception $e) {
			throw new Exception("SQL error when attempting to delete temporary attachment markers. " . get_class($e));
		}
	}
}
