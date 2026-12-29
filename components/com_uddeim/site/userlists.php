<?php
// ********************************************************************************************
// @title         udde Instant Messages (uddeIM)
// @description   Instant Messages System for Joomla 6
// @author        Stephan Slabihoud, Benjamin Zweifel
// @copyright     © 2007-2024 Stephan Slabihoud, © 2024 v5 joomod.de, © 2006 Benjamin Zweifel
// @license       GNU/GPLv3 http://www.gnu.org/licenses/gpl-3.0.html
// ********************************************************************************************

defined('_JEXEC') or die( 'Direct Access to this location is not allowed.' );

function uddeIMsaveLists($myself, $item_id, $listid, $listname, $listdesc, $listids, $listglobal, $config) {
	$database = uddeIMgetDatabase();
	$my_gid = $config->usergid;
	if (!uddeIMisAdmin($my_gid) && !uddeIMisAdmin2($my_gid, $config)) {
		$listglobal = 0;
	}
	// The list can be deleted while the form was open.
	if ($listid && !uddeIMselectUserlistsListFromID($myself, $listid, uddeIMisAdmin($my_gid) || uddeIMisAdmin2($my_gid, $config))) {
		uddeJSEFredirect("index.php?option=com_uddeim&task=showlists&Itemid=".$item_id, _UDDEIM_NOSUCHLIST, '', 'warning');
	}

	$listname=stripslashes(strip_tags($listname ?? ''));
	$listname=str_replace(" ", "", $listname);
	// Letters and digits of every language. The name is used without escaping in the message form, so no other characters.
	$listname=(string)preg_replace("/[^\p{L}\p{M}\p{N}_\-]/u","",$listname);
	$listname=uddeIMcolumnText($listname, '#__uddeim_userlists', 'name');
	if ($listname==="") { $listname = "untitled"; }
	$listname=mb_substr($listname, 0, 40, 'UTF-8');		// size of the column
	
	$i=0;
	$suffix="";
	do {
		$uniquename = mb_substr($listname, 0, 40 - strlen($suffix), 'UTF-8').$suffix;
		$exists = uddeIMexistsUserlistName($myself, $listid, $uniquename, true);
		if ($exists) {
			$i++;
			$suffix="_".$i;
		}
	} while($exists);
	
	$listname=$uniquename;
	$listdesc=uddeIMstripTags($listdesc ?? '');	// escaped when it is stored

	$raw = is_string($listids) && $listids !== '' ? explode(',', $listids) : [];
	$ar_ids2 = [];
	//$cnt = 0;
	
	foreach ($raw as $value) {
		$value = trim($value);
		if ($value === '' || !ctype_digit($value)) continue;
		$id = (int)$value;
		if ($id > 0 && !in_array($id, $ar_ids2, true)) {
			$ar_ids2[] = $id;
		}
		//if ($id <= 0) continue;
		//$cnt++;
		//if ($cnt > $config->maxonlists) break;
		//$ar_ids2[] = $id;		
	}

	// Reject an update instead of dropping existing members when maxonlists is lowered BEFORE any database write.
    if ( count($ar_ids2) > (int)$config->maxonlists) {
		echo '<div class="alert alert-warning" role="alert">'._UDDEIM_USERLIST_LIMIT.(int)$config->maxonlists._UDDEIM_USERLIST_NOCHANGE.'</div>';
		return;
	}
	// Resolve user IDs against the unblocked Joomla users. An unresolved ID must not be counted as a list member.
     if ($ar_ids2) {
		$database->setQuery('SELECT id FROM `#__users` WHERE block = 0 AND id IN (' . implode(',', $ar_ids2) . ')');
		$eligible_ids = array_map('intval', $database->loadColumn());
		if (array_diff($ar_ids2, $eligible_ids)) {
			echo '<div class="alert alert-warning" role="alert">'._UDDEIM_USERLIST_UNAVAILABLE._UDDEIM_USERLIST_NOCHANGE.'</div>';
			return;
		}
 	}

	if (uddeIMisListRestricted($my_gid, $config)) {

		$temp = "";
		if (!empty($ar_ids2)) {
			// FIXED: Use IN logic here to verify only the users that are actually on the list
			$temp = "u.id IN (" . implode(',', $ar_ids2) . ") AND ";
		}
			
		$users = uddeIMselectConnections($myself, $config, $temp);

		if ($config->restrictrem) {
			foreach ($ar_ids2 as $key => $value) {
				$found = false;
				foreach ($users as $key2 => $value2) {
					if ($value2->id == $value) { $found = true; break; }
				}
				if (!$found) { unset($ar_ids2[$key]); }
			}
		}
	}

	$listids = implode(",",$ar_ids2);
	
	if ($listid) {
		if (uddeIMisAdmin($my_gid) || uddeIMisAdmin2($my_gid, $config))	{
			uddeIMupdateUserlist($myself, $listid, $listname, $listdesc, $listids, $listglobal, true);
		} else {
			uddeIMupdateUserlist($myself, $listid, $listname, $listdesc, $listids, $listglobal);
		}
		uddeJSEFredirect("index.php?option=com_uddeim&task=showlists&Itemid=".$item_id, _UDDEIM_LISTSUPDATED);
	} else {
		uddeIMinsertUserlist($myself, $listname, $listdesc, $listids, $listglobal);
		uddeJSEFredirect("index.php?option=com_uddeim&task=showlists&Itemid=".$item_id, _UDDEIM_LISTSSAVED);
	}
}

// Returns true when this user may only choose connections for a contact list (restrictcon).
function uddeIMisListRestricted($my_gid, $config) {
	return ($config->restrictcon==1 && uddeIMisReggedOnly($my_gid, $config)) ||
		($config->restrictcon==2 && uddeIMisAllNotAdmin($my_gid) && !uddeIMisAdmin2($my_gid, $config)) ||
		($config->restrictcon==3);
}

// Connections of the user in the first installed extension that has any.
function uddeIMselectConnections($myself, $config, $extrafilter="") {
	$users = [];
	if (uddeIMcheckCB())
		$users = uddeIMselectCBbuddies($myself, $config, $extrafilter);
	if (!$users && uddeIMcheckCBE())
		$users = uddeIMselectCBEbuddies($myself, $config, $extrafilter);
	if (!$users && uddeIMcheckCBE2())
		$users = uddeIMselectCBE2buddies($myself, $config, $extrafilter);
	if (!$users && uddeIMcheckJS())
		$users = uddeIMselectJSbuddies($myself, $config, $extrafilter);
	return $users;
}

function uddeIMdeleteLists($myself, $item_id, $listid, $limit, $limitstart, $config) {
	$my_gid = $config->usergid;
	$lg = 0;
	if (uddeIMisAdmin($my_gid) || uddeIMisAdmin2($my_gid, $config)) { $lg = true; }
	uddeIMpurgeUserlist($myself, $listid, $lg);
	uddeJSEFredirect("index.php?option=com_uddeim&task=showlists&Itemid=".$item_id."&limit=".$limit."&limitstart=".$limitstart);
}

function uddeIMdeleteListsMultiple($myself, $item_id, $arcmes, $limit, $limitstart, $config) {
	$my_gid = $config->usergid;
	$lg = 0;
	if (uddeIMisAdmin($my_gid) || uddeIMisAdmin2($my_gid, $config)) { $lg = true; }

	$n = is_array($arcmes) ? count($arcmes) : 0;
	if (!$n) {
		echo _UDDEIM_NOLISTSELECTED."<br /><a href='javascript:history.go(-1)'>"._UDDEIM_BACK."</a>";
		return;
	}
	for ($i = 0; $i <= ($n-1); $i++) {
		if ($arcmes[$i]>0) {
			uddeIMpurgeUserlist($myself, $arcmes[$i], $lg);
		}
	}
	uddeJSEFredirect("index.php?option=com_uddeim&task=showlists&Itemid=".$item_id."&limit=".$limit."&limitstart=".$limitstart);
}
