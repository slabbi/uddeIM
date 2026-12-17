<?php
// ********************************************************************************************
// @title         udde Instant Messages (uddeIM)
// @description   Instant Messages System for Joomla 5, admin user settings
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

function uddeIMusermessagesremove($option, $task, $uddeid, $config) {
	$database = uddeIMgetDatabase();
	$rightnow=uddetime($config->timezone);
	echo "<div style='text-align:left'>";
	echo "<p><b>"._UDDEADM_DELETEM_DELETING."</b></p>";
	if (count($uddeid)) {
		foreach($uddeid AS $id) {
			echo _UDDEADM_DELETEM_FROMUSER.(int)$id.":<br />";

			$sql="SELECT count(id) FROM `#__uddeim` WHERE totrashoutbox=0 AND fromid=".(int)$id;
			$database->setQuery($sql);
			$entryexists=$database->loadResult();
			echo _UDDEADM_DELETEM_MSGSSENT.(int)$entryexists."<br />";
			if ($entryexists) {
				$sql="UPDATE `#__uddeim` SET totrashoutbox=1, totrashdateoutbox=".(int)$rightnow." WHERE totrashoutbox=0 AND fromid=".(int)$id;
				$database->setQuery($sql);
				$database->execute();
			}
			$sql="SELECT count(id) FROM `#__uddeim` WHERE totrash=0 AND toid=".(int)$id;
			$database->setQuery($sql);
			$entryexists=$database->loadResult();
			echo _UDDEADM_DELETEM_MSGSRECV.(int)$entryexists."<br />";
			if ($entryexists) {
				$sql="UPDATE `#__uddeim` SET totrash=1, toread=1, totrashdate=".(int)$rightnow." WHERE totrash=0 AND toid=".(int)$id;
				$database->setQuery($sql);
				$database->execute();
			}
		}
	}
	echo "<p><b><a href=".uddeIMredirectIndex()."?option=$option&view=usersettings>"._UDDEADM_CONTINUE."</a></b></p>";
	echo "</div>";
}

function uddeIMdolistEMN($option, $task, $uddeid, $config) {
	$database = uddeIMgetDatabase();
	if ($task=="usersettingsremove" && count($uddeid)) {
		foreach($uddeid AS $id) {
			$sql="SELECT count(id) FROM `#__uddeim_emn` WHERE userid=".(int)$id;
			$database->setQuery($sql);
			$entryexists=$database->loadResult();
			if ($entryexists) {
				$sql="DELETE FROM `#__uddeim_emn` WHERE userid=".(int)$id;
				$database->setQuery($sql);
				$database->execute();
			}
		}
	} elseif ($task=="usersettingsnew" && count($uddeid)) {
		foreach($uddeid AS $id) {
			$sql="SELECT count(id) FROM `#__uddeim_emn` WHERE userid=".(int)$id;
			$database->setQuery($sql);
			$entryexists=$database->loadResult();
			if (!$entryexists) {
				$sql="INSERT INTO `#__uddeim_emn` (status, popup, public, userid, autorespondertext) VALUES (".$config->notifydefault.", ".$config->popupdefault.", ".$config->pubfrontenddefault.", ".$id.", '')";
				$database->setQuery($sql);
				$database->execute();
			}
		}
	}
	$redirecturl = uddeIMredirectIndex()."?option=$option&view=usersettings";
	uddeIMmosRedirect($redirecturl); 
}
