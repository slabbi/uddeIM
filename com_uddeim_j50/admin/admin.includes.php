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

function uddeIMprintNoPlugin($cond) {
	if (!$cond) {
		echo '<br /><a href="http://www.slabihoud.de/uddeim_premium.htm" target="_new"><span style="color:#B08080">'._UDDEADM_NOPREMIUM.'</span></a>';
	}
}

function uddeIMcheckPMS() {
	$database = uddeIMgetDatabase();
	$prefix = uddeIMgetDBprefix();
	// check if another pms is still installed
	unset($tables);
	$ret = array();
//	$sql="SHOW TABLES";
//	$database->setQuery($sql);
//	$rows=$database->loadObjectList(); 
//	foreach ($rows as $row)
//		foreach ($row as $r)
//			$tables[]=$r;
	$tables = $database->getTableList();
	if (in_array($prefix."pms", $tables)) {
    	$ret[] = 1;		// myPMS II 2.x - Danial Taherzadeh
    	$ret[] = 2;		// myPMS Enhanced 2.x - Stefan Klingner
    	$ret[] = 9;		// myPMS OS 2.x - Danial Taherzadeh
    	$ret[] = 12;	// myPMS Enhanced 1.x - Stefan Klingner
	}
	if (in_array($prefix."jim", $tables)) {
    	$ret[] = 3;		// JIM 1.x - Laurent Belloeil
    	$ret[] = 11;	// JIM Reloaded 1.x - Edi Goetschel
	}
	if (in_array($prefix."abim_data", $tables))
		$ret[] = 4;		// Archaic Binary Private Messages 1.x - Wayne Smith
	if (in_array($prefix."jam", $tables))
    	$ret[] = 5;		// JAM - Joomla Advanced Message 1.x - Cas de Vroom
	if (in_array($prefix."mypms", $tables)) {
    	$ret[] = 6;		// Clexus 2.x - Clexus New Media
    	$ret[] = 10;	// myPMS Pro 1.x - Danial Taherzadeh
	}
	if (in_array($prefix."missus", $tables)) {
    	$ret[] = 7;		// Missus 1.x - Barbara Irene Meclazcke
	}
	if (in_array($prefix."primezilla_inbox", $tables))
    	$ret[] = 8;		// Primezilla 1.x - Achim Fischer
	if (in_array($prefix."community_msg_recepient", $tables))
    	$ret[] = 13;	// JomSocial 1.x - Azrul Rahim
	if (in_array($prefix."messaging", $tables))
    	$ret[] = 14;	// Messaging 1.x - Sander Kromwijk
	if (in_array($prefix."cdpuremessenger", $tables))
    	$ret[] = 15;	// CD Pure Messenger 1.x - Daniel Rataj
	return $ret;
}

function uddeIMnamePMS($pmsfound) {
	switch($pmsfound) {
		case  1: return "myPMS II 2.x - Danial Taherzadeh"; break;
		case  2: return "myPMS Enhanced 2.x - Stefan Klingner"; break;
		case  3: return "JIM 1.x - Laurent Belloeil"; break;
		case  4: return "Archaic Binary Private Messages 1.x - Wayne Smith"; break;
		case  5: return "JAM - Joomla Advanced Message 1.x - Cas de Vroom"; break;
		case  6: return "Clexus 2.x - Clexus New Media"; break;
		case  7: return "Missus 1.x - Barbara Irene Meclazcke (incl. Missus Revised 0.9b)"; break;
		case  8: return "Primezilla 1.x - Achim Fischer"; break;
		case  9: return "myPMS OS 2.x - Danial Taherzadeh"; break;
		case 10: return "myPMS Pro 1.x - Danial Taherzadeh"; break;
		case 11: return "JIM Reloaded 1.x - Edi Goetschel"; break;
		case 12: return "myPMS Enhanced 1.x - Stefan Klingner"; break;
		case 13: return "JomSocial 1.x - Azrul Rahim"; break;
		case 14: return "Messaging 1.x - Sander Kromwijk"; break;
		case 15: return "CD Pure Messenger 1.x - Daniel Rataj"; break;
	}
	return _UDDEADM_NONEORUNKNOWN;
}

function uddeIMcheckPMStype() {
	$database = uddeIMgetDatabase();
	$mypmstype = array();

	$tablefound = uddeIMcheckPMS();

	if ( in_array(1, $tablefound) || in_array(2, $tablefound) || in_array(9, $tablefound) || in_array(12, $tablefound) ) {	// _pms found
		$sql = "SHOW FIELDS FROM `#__pms`;";
		$database->setQuery($sql);
		$rows = $database->loadObjectList();
		if (!$rows)
			$rows = Array();
		$fields = Array();
		foreach ($rows as $row)
			$fields[]=$row->Field;
//		$rows = $database->getTableFields(array("#__pms"));
//		$fields = $rows["#__pms"];
//		if ( array_key_exists("groupname"	, $fields) &&

		// check for myPMS II 2.x - Danial Taherzadeh
		if ( in_array("groupname"	, $fields) &&
			 in_array("username"	, $fields) &&
			 in_array("whofrom"		, $fields) &&
			!in_array("recip_id"	, $fields) &&
			!in_array("senderip_id"	, $fields) &&
			 in_array("time"		, $fields)      ) {
			$mypmstype[] = 1;
		}
		// check for myPMS Enhanced 1.x - Stefan Klinger
		if (!in_array("groupname"	, $fields) &&
			 in_array("username"	, $fields) &&
			 in_array("whofrom"		, $fields) &&
			!in_array("recip_id"	, $fields) &&
			!in_array("senderip_id"	, $fields) &&
			 in_array("time"		, $fields)      ) {
			$mypmstype[] = 12;
		}
		// check for myPMS Enhanced 2.x - Stefan Klingner
		if (!in_array("groupname"	, $fields) &&
			!in_array("username" 	, $fields) &&
			!in_array("whofrom"  	, $fields) &&
			 in_array("recip_id" 	, $fields) &&
			 in_array("sender_id"	, $fields) &&
			 in_array("time"     	, $fields)      ) {
			$mypmstype[] = 2;
		}
		// check for myPMS OS 2.x - Danial Taherzadeh
		if (!in_array("groupname"	, $fields) &&
			 in_array("username"	, $fields) &&
			 in_array("whofrom"		, $fields) &&
			!in_array("recip_id"	, $fields) &&
			!in_array("senderip_id"	, $fields) &&
			!in_array("time"		, $fields)      ) {
			$mypmstype[] = 9;
		}

	}
	
	if ( in_array(3, $tablefound) || in_array(11, $tablefound) ) {	// _jim found
		$sql = "SHOW FIELDS FROM `#__jim`;";
		$database->setQuery($sql);
		$rows = $database->loadObjectList();
		if (!$rows)
			$rows = Array();
		$fields = Array();
		foreach ($rows as $row)
			$fields[]=$row->Field;

		// check for jim - Laurent Belloeil
		if (!in_array("inbox"		, $fields) &&
			 in_array("username"	, $fields) &&
			 in_array("whofrom"		, $fields) &&
			 in_array("outbox"		, $fields) &&
			 in_array("date"		, $fields) &&
			 in_array("readstate"	, $fields)      ) {
			$mypmstype[] = 3;
		}
		// check for jim reloaded - Edi Goetschel
		if ( in_array("inbox"		, $fields) &&
			 in_array("username"	, $fields) &&
			 in_array("whofrom"		, $fields) &&
			 in_array("outbox"		, $fields) &&
			 in_array("date"		, $fields) &&
			 in_array("readstate"	, $fields)      ) {
			$mypmstype[] = 11;
		}

	}
	
	if ( in_array(4, $tablefound) ) {	// _abim_data
		$sql = "SHOW FIELDS FROM `#__abim_data`;";
		$database->setQuery($sql);
		$rows = $database->loadObjectList();
		if (!$rows)
			$rows = Array();
		$fields = Array();
		foreach ($rows as $row)
			$fields[]=$row->Field;
		// check for Archaic Binary Private Messages not required
		$mypmstype[] = 4;

	}
	
	if ( in_array(5, $tablefound) ) {	// _jam
		$sql = "SHOW FIELDS FROM `#__jam`;";
		$database->setQuery($sql);
		$rows = $database->loadObjectList();
		if (!$rows)
			$rows = Array();
		$fields = Array();
		foreach ($rows as $row)
			$fields[]=$row->Field;
		// check for JAM not required
		$mypmstype[] = 5;

	}
	
	if ( in_array(6, $tablefound) || in_array(10, $tablefound) ) {	// _mypms 
		$sql = "SHOW FIELDS FROM `#__mypms`;";
		$database->setQuery($sql);
		$rows = $database->loadObjectList();
		if (!$rows)
			$rows = Array();
		$fields = Array();
		foreach ($rows as $row)
			$fields[]=$row->Field;

		// check for Clexus 2.0
		if ( in_array("sent_id"		, $fields) &&
			 in_array("userid"		, $fields) &&
			 in_array("whofrom"		, $fields) &&
			 in_array("replyid"		, $fields) &&
			 in_array("pm_notify"	, $fields) &&
			 in_array("owner"		, $fields)      ) {
			$mypmstype[] = 6;
		}
		// check for myPMS Pro
		if ( in_array("sent_id"		, $fields) &&
			!in_array("userid"		, $fields) &&
			 in_array("whofrom"		, $fields) &&
			 in_array("replyid"		, $fields) &&
			!in_array("pm_notify"	, $fields) &&
			 in_array("owner"		, $fields)      ) {
			$mypmstype[] = 10;
		}
	}
	
	if ( in_array(7, $tablefound) ) {	// _missus
		$sql = "SHOW FIELDS FROM `#__missus`;";
		$database->setQuery($sql);
		$rows = $database->loadObjectList();
		if (!$rows)
			$rows = Array();
		$fields = Array();
		foreach ($rows as $row)
			$fields[]=$row->Field;

		// check for Missus 1.x
		if ( in_array("senderid"	, $fields) &&
			 in_array("sendername"	, $fields) &&
			 in_array("datesended"	, $fields) &&
			 in_array("sdr_rstate"	, $fields) &&
			 in_array("broadcast"	, $fields) &&
			 in_array("message"		, $fields)      ) {
			$mypmstype[] = 7;

		} 
	}
	
	if ( in_array(8, $tablefound) ) {	// __primezilla_inbox
		$sql = "SHOW FIELDS FROM `#__primezilla_inbox`;";
		$database->setQuery($sql);
		$rows = $database->loadObjectList();
		if (!$rows)
			$rows = Array();
		$fields = Array();
		foreach ($rows as $row)
			$fields[]=$row->Field;

		// check for Primezilla 1.0
		if ( in_array("userid"		, $fields) &&
			 in_array("userid_from"	, $fields) &&
			 in_array("msg_date"	, $fields) &&
			 in_array("message"		, $fields) &&
			 in_array("flag_read"	, $fields) &&
			 in_array("marker"		, $fields)      ) {
			$mypmstype[] = 8;
		}
	}

	if ( in_array(13, $tablefound) ) {	// __community_msg_recepient
		$sql = "SHOW FIELDS FROM `#__community_msg_recepient`;";
		$database->setQuery($sql);
		$rows = $database->loadObjectList();
		if (!$rows)
			$rows = Array();
		$fields = Array();
		foreach ($rows as $row)
			$fields[]=$row->Field;

		// check for JomSocial 1.0
		if ( in_array("msg_id"		, $fields) &&
			 in_array("msg_parent"	, $fields) &&
			 in_array("msg_from"	, $fields) &&
			 in_array("to"			, $fields) &&
			 in_array("bcc"			, $fields) &&
			 in_array("is_read"		, $fields)      ) {
			$mypmstype[] = 13;
		}
	}

	if ( in_array(14, $tablefound) ) {	// __messaging
		$sql = "SHOW FIELDS FROM `#__messaging`;";
		$database->setQuery($sql);
		$rows = $database->loadObjectList();
		if (!$rows)
			$rows = Array();
		$fields = Array();
		foreach ($rows as $row)
			$fields[]=$row->Field;

		// check for Messaging 1.5
		if ( in_array("idFrom"		, $fields) &&
			 in_array("idTo"		, $fields) &&
			 in_array("subject"		, $fields) &&
			 in_array("seen"		, $fields) &&
			 in_array("message"		, $fields) &&
			 in_array("date"		, $fields)      ) {
			$mypmstype[] = 14;
		}
	}

	if ( in_array(15, $tablefound) ) {	// __cdpuremessenger
		$sql = "SHOW FIELDS FROM `#__cdpuremessenger`;";
		$database->setQuery($sql);
		$rows = $database->loadObjectList();
		if (!$rows)
			$rows = Array();
		$fields = Array();
		foreach ($rows as $row)
			$fields[]=$row->Field;

		// check for CD Pure Messenger 1.x
		if ( in_array("from_id"		, $fields) &&
			 in_array("to_id"		, $fields) &&
			 in_array("message"		, $fields) &&
			 in_array("from_created", $fields) &&
			 in_array("from_ip"		, $fields) &&
			 in_array("to_read"		, $fields)      ) {
			$mypmstype[] = 15;
		}
	}

	return $mypmstype;
}

function uddeIMquotecode($astring) {
	$astring=str_replace('\"', '', $astring);
	$astring=str_replace('\\\\', '\\', $astring);	
	$astring=str_replace('"', '', $astring);		
	return $astring;
}

function uddeIMquotestrip($astring) {
	$astring=str_replace("\"", "", $astring);
	$astring=str_replace("'", "", $astring);	
	$astring=str_replace("\\", "", $astring);	
	return $astring;
}
