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
// version 5.6.1
// ***************************************************************************
defined('_JEXEC') or die( 'Direct Access to this location is not allowed.' );

function uddeIMcheckPluginPB() {
	return 7;
}

function uddeIMselectPostbox($myself, $limitstart, $limit, $config, $filter_user=0, $filter_unread=0, $filter_flagged=0, $sort_mode=0, $search=null) {
	$database = uddeIMgetDatabase();
	$filter = " WHERE 0=0";
	if ($filter_user) $filter = " WHERE id=".(int)$filter_user;
	if ($filter_user==-1) $filter = " WHERE id=0";
	if ($filter_unread) $filter .= " AND toread=0";
	if ($filter_flagged) $filter .= " AND flagged<>0";
	$filter .= uddeIMpostboxSearchCondition($myself, $search);

	$sort = " ORDER BY datum";	// default
	switch($sort_mode) {
		case 0:
		case 1: $sort = " ORDER BY toread ASC, datum"; break;		// default
		case 2:
		case 3: $sort = " ORDER BY toread ASC, displayname"; break;
	}
	if ($sort_mode % 2)
		$sort .= " ASC";		// 1= ASC
	else
		$sort .= " DESC";		// 0 = DESC
	$sort .= ", id DESC";

	$sql = "SELECT COUNT(DISTINCT messageid) AS cnt, MIN(toread) AS toread, MAX(readid) AS readid, MAX(flagged) AS flagged, MAX(flagid) AS flagid, MAX(datum) AS datum, id, displayname FROM (
			(SELECT a.toid AS id, a.id AS messageid, 1 AS toread, 0 AS readid, 0 AS flagged, 0 AS flagid, a.datum AS datum, b.".($config->realnames ? "name" : "username")." AS displayname FROM `#__uddeim` AS a LEFT JOIN `#__users` AS b ON a.toid=b.id WHERE a.fromid=".(int)$myself." AND a.totrashoutbox=0 )
			UNION
			(SELECT a.fromid AS id, a.id AS messageid, toread, CASE WHEN a.toread=0 THEN a.id ELSE 0 END AS readid, flagged, CASE WHEN a.flagged=1 THEN a.id ELSE 0 END AS flagid, a.datum AS datum, b.".($config->realnames ? "name" : "username")." AS displayname FROM `#__uddeim` AS a LEFT JOIN `#__users` AS b ON a.fromid=b.id WHERE a.toid=".(int)$myself." AND a.totrash=0 AND a.archived=0 AND a.delayed=0 )
			) AS comb_table".$filter." GROUP BY id".$sort." LIMIT ".(int)$limitstart.", ".(int)$limit;
	$database->setQuery($sql);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

// Messages without a user are one conversation. If all of them are system messages with the same sender,
// such as the notices of the forum, the conversation gets this name. Otherwise the result is null, also
// when the user wrote to a guest: that message is in the same conversation.
function uddeIMgetSystemSenderName($myself) {
	$database = uddeIMgetDatabase();
	$database->setQuery("(SELECT IF(systemflag=1, systemmessage, '') AS name FROM `#__uddeim` WHERE toid=".(int)$myself." AND fromid=0 AND totrash=0 AND archived=0 AND `delayed`=0)
			UNION
			(SELECT '' AS name FROM `#__uddeim` WHERE fromid=".(int)$myself." AND toid=0 AND totrashoutbox=0)", 0, 2);
	$names = $database->loadColumn();
	return count($names) === 1 && $names[0] !== '' && $names[0] !== null ? $names[0] : null;
}

// Conversations with at least one message that matches the search. The search only selects
// conversations, so the number of messages and the unread status still cover all their messages.
function uddeIMpostboxSearchCondition($myself, $search) {
	if (!$search || !$search->isActive())
		return "";

	return " AND id IN (SELECT found FROM (
			SELECT a.toid AS found FROM `#__uddeim` AS a WHERE a.fromid=".(int)$myself." AND a.totrashoutbox=0".$search->condition('outbox')."
			UNION
			SELECT a.fromid FROM `#__uddeim` AS a WHERE a.toid=".(int)$myself." AND a.totrash=0 AND a.archived=0 AND a.delayed=0".$search->condition('inbox')."
			) AS hits)";
}

function uddeIMpostboxUserCondition($myself, $userid, $filter_user, $filter_unread, $filter_flagged, $search=null) {
	// Both directions already constrain the conversation partner. -1 denotes user 0.
	if ($filter_user && (int)$userid !== ($filter_user == -1 ? 0 : (int)$filter_user))
		return '1=0';

	$filter = "";
	if ($filter_unread) $filter .= " AND a.toread=0";
	if ($filter_flagged) $filter .= " AND a.flagged<>0";

	return "(a.totrash=0 AND a.toid=".(int)$myself." AND a.fromid=".(int)$userid." AND a.archived=0 AND a.delayed=0".$filter.($search ? $search->condition('inbox', (int)$userid) : "").")
		OR (a.totrashoutbox=0 AND a.fromid=".(int)$myself." AND a.toid=".(int)$userid.($search ? $search->condition('outbox', (int)$userid) : "").")";
}

function uddeIMselectPostboxUser($myself, $userid, $limitstart, $limit, $config, $filter_user=0, $filter_unread=0, $filter_flagged=0, $search=null) {
	$database = uddeIMgetDatabase();
	$where = uddeIMpostboxUserCondition($myself, $userid, $filter_user, $filter_unread, $filter_flagged, $search);

	$sql = "
			SELECT a.*, ufrom.".($config->realnames ? "name" : "username")." AS fromname, 
						  uto.".($config->realnames ? "name" : "username")." AS toname
			FROM (#__uddeim AS a LEFT JOIN `#__users` AS ufrom ON a.fromid = ufrom.id) 
								 LEFT JOIN `#__users` AS uto   ON a.toid   = uto.id
			WHERE ".$where."
			ORDER BY datum DESC, a.id DESC LIMIT ".(int)$limitstart.", ".(int)$limit;
	$database->setQuery($sql);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

function uddeIMgetPostboxCount($myself, $userid, $filter_user=0, $filter_unread=0, $filter_flagged=0, $search=null) {
	$database = uddeIMgetDatabase();
	$filter=" WHERE 0=0";
	if ($filter_user) $filter = " WHERE id=".(int)$filter_user;
	if ($filter_user==-1) $filter = " WHERE id=0";
	if ($filter_unread) $filter .= " AND toread=0";
	if ($filter_flagged) $filter .= " AND flagged<>0";
	$filter .= uddeIMpostboxSearchCondition($myself, $search);

	$sql = "SELECT COUNT(*) FROM (
			SELECT count(id) AS cnt, MIN(toread) AS toread, MAX(flagged) AS flagged FROM (
			(SELECT a.toid AS id, 1 AS toread, 0 AS flagged FROM `#__uddeim` AS a WHERE a.fromid=".(int)$myself." AND a.totrashoutbox=0 ) 
			UNION 
			(SELECT a.fromid AS id, toread, flagged FROM `#__uddeim` AS a WHERE a.toid=".(int)$myself." AND a.totrash=0 AND a.archived=0 AND a.delayed=0 )
			) AS comb_table".$filter." GROUP BY id
			) AS comb2_table";
	$database->setQuery($sql);
	$total = (int)$database->loadResult();
	return $total;
}

function uddeIMgetPostboxUserCount($myself, $userid, $filter_user=0, $filter_unread=0, $filter_flagged=0, $search=null) {
	$database = uddeIMgetDatabase();
	$where = uddeIMpostboxUserCondition($myself, $userid, $filter_user, $filter_unread, $filter_flagged, $search);
	$sql = "SELECT count(a.id) FROM `#__uddeim` AS a WHERE ".$where;
	$database->setQuery($sql);
	$total = (int)$database->loadResult();
	return $total;
}

// *****************************************************************************************

function uddeIMdeletePostbox($myself, $arcmes, $limit, $limitstart, $item_id, $config) {

	if (!is_array($arcmes) || empty($arcmes)) {
	    uddeJSEFredirect("index.php?option=com_uddeim&task=postbox&Itemid=".$item_id."&limit=".$limit."&limitstart=".$limitstart, _UDDEIM_NOMSGSELECTED, '', 'warning');
		return;
	}
    $n = count($arcmes);
	for ($i = 0; $i <= ($n-1); $i++) {
		$deletetime=uddetime($config->timezone);
		if (is_numeric($arcmes[$i])) {	// 0 = messages of guests, "" = the box "check all"
			$totalpostbox = uddeIMgetPostboxUserCount($myself, $arcmes[$i], 0, 0, 0);
			$allmessages = uddeIMselectPostboxUser($myself, $arcmes[$i], 0, $totalpostbox, $config);
			foreach($allmessages as $themessage) {
				if ($myself==$themessage->toid && $myself!=$themessage->fromid) {
					uddeIMupdateToread($myself, $themessage->id, 1);
					uddeIMdeleteMessageFromInbox($myself, $themessage->id, $deletetime);
				} elseif ($myself==$themessage->fromid && $myself!=$themessage->toid) {
					uddeIMdeleteMessageFromOutbox($myself, $themessage->id, $deletetime);
				} else {	// this case appears when a copy to me message has been trashed my myself
					uddeIMupdateToread($myself, $themessage->id, 1);
					uddeIMdeleteMessageFromInbox($myself, $themessage->id, $deletetime);
				}
			}
		}
	}
	uddeJSEFredirect("index.php?option=com_uddeim&task=postbox&Itemid=".$item_id."&limit=".$limit."&limitstart=".$limitstart);
}

function uddeIMdeletePostboxUser($myself, $recip, $limit, $limitstart, $item_id, $config) {
	$arcmes = Array( $recip );
	uddeIMdeletePostbox($myself, $arcmes, $limit, $limitstart, $item_id, $config);
}

function uddeIMdeleteMessagePostbox($myself, $messageid, $userid, $box, $limit, $limitstart, $item_id, $config) {
	// Delete sets outbox trash flag to true (it does not erase the message from the db, this is only done by PRUNING the messages. So messages deleted from the inbox will be moved to the trash can of the respective user
	$deletetime=uddetime($config->timezone);
	
	if ($box=="inbox") {
		uddeIMupdateToread($myself, $messageid, 1);
		uddeIMdeleteMessageFromInbox($myself, $messageid, $deletetime);
	}
	if ($box=="outbox") {
		uddeIMdeleteMessageFromOutbox($myself, $messageid, $deletetime);
	}

	uddeJSEFredirect("index.php?option=com_uddeim&task=postboxuser&recip=".$userid."&Itemid=".$item_id."&limit=".$limit."&limitstart=".$limitstart);
}

function uddeIMdeleteMessagePostboxMultiple($myself, $userid, $arcmes, $limit, $limitstart, $item_id, $config) {

	if (!is_array($arcmes) || empty($arcmes)) {
		uddeJSEFredirect("index.php?option=com_uddeim&task=postboxuser&Itemid=".$item_id."&recip=".$userid."&limit=".$limit."&limitstart=".$limitstart, _UDDEIM_NOMSGSELECTED, '', 'warning');
		return;
	}
    $n = count($arcmes);
	for ($i = 0; $i <= ($n-1); $i++) {
		$deletetime=uddetime($config->timezone);
		if ($arcmes[$i]>0) {
			$allmessages = uddeIMselectMessage($myself, $arcmes[$i], $config, $trashed=-1);
			foreach($allmessages as $themessage) {
				if ($myself==$themessage->toid && $myself!=$themessage->fromid) {
					uddeIMupdateToread($myself, $themessage->id, 1);
					uddeIMdeleteMessageFromInbox($myself, $themessage->id, $deletetime);
				} elseif ($myself==$themessage->fromid && $myself!=$themessage->toid) {
					uddeIMdeleteMessageFromOutbox($myself, $themessage->id, $deletetime);
				} else {	// this case appears when a copy to me message has been trashed my myself
					uddeIMupdateToread($myself, $themessage->id, 1);
					uddeIMdeleteMessageFromInbox($myself, $themessage->id, $deletetime);
				}
			}
		}
	}
	uddeJSEFredirect("index.php?option=com_uddeim&task=postboxuser&Itemid=".$item_id."&recip=".$userid."&limit=".$limit."&limitstart=".$limitstart);
}
