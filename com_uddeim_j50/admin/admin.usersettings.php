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

function uddeIMsaveAutoresponder($option, $task, $act, $config) {
	$database = uddeIMgetDatabase();
	$emnid = intval( uddeIMmosGetParam( $_POST, 'id', '' ) );

	$autorespondercheck = (int)uddeIMmosGetParam ($_POST, 'autorespondercheck', 0);
	$autorespondertext  = uddeIMmosGetParam ($_POST, 'autorespondertext', '');

	$autoresponder = 0;
	if ($autorespondercheck)
		$autoresponder=1;

	if ($config->maxlength>0)		// because if 0 do not use any maxlength
		$autorespondertext = uddeIM_utf8_substr($config->languagecharset, $autorespondertext, 0, $config->maxlength);
	
	$sql="UPDATE `#__uddeim_emn` SET autoresponder=".(int)$autoresponder." WHERE id=".(int)$emnid;
	$database->setQuery($sql);
	$database->execute();

	if ($autoresponder>0) {
		$sql="UPDATE `#__uddeim_emn` SET autorespondertext=".$database->quote(strip_tags($autorespondertext))." WHERE id=".(int)$emnid;
		$database->setQuery($sql);
		$database->execute();
	}
	$redirecturl = uddeIMredirectIndex()."?option=$option&view=usersettings";
	uddeIMmosRedirect($redirecturl); 
}

function uddeIMeditAutoresponder($option, $task, $act, $config) {
	$database = uddeIMgetDatabase();
	$emnid = intval( uddeIMmosGetParam( $_POST, 'id', '' ) );

	$sql="SELECT userid FROM `#__uddeim_emn` WHERE id=".(int)$emnid;
	$database->setQuery($sql);
	$userid = (int)$database->loadResult();

	$name = "unknown";
	$username = "unknown";
	$sql="SELECT name, username FROM `#__users` WHERE id=".(int)$userid;
	$database->setQuery($sql);
	$results = $database->loadObjectList();
	foreach($results as $result) {
		$username = $result->username;
		$name     = $result->name;
	}


	$emptysettings='';
	$emn_responder_checkstatus='';

	$sql="SELECT autoresponder FROM `#__uddeim_emn` WHERE id=".(int)$emnid;
	$database->setQuery($sql);
	$ison = (int)$database->loadResult();

	if ($ison==1) {
		$emn_responder_checkstatus='checked="checked"';
	}

	$sql="SELECT autorespondertext FROM `#__uddeim_emn` WHERE id=".(int)$emnid;
	$database->setQuery($sql);
	$autorespondertext = $database->loadResult();
	$autorespondertext = stripslashes($autorespondertext);
	if (!$autorespondertext) {
		$autorespondertext = _UDDEIM_AUTORESPONDER_DEFAULT;
	}
	if ($config->maxlength>0)		// because if 0 do not use any maxlength
		$autorespondertext = uddeIM_utf8_substr($config->languagecharset, $autorespondertext, 0, $config->maxlength);

	echo "<h4 style='text-align:left;'>"._UDDEIM_AUTORESPONDER.": ".htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')." (".htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').")</h4>";
	echo "<p style='text-align:left;'>"._UDDEIM_AUTORESPONDER_EXP."</p>";
	echo "<form name='adminForm' id='adminForm' method='post' action='".uddeIMredirectIndex()."' class='adminForm' style='text-align:left;'>";
	echo '<input onclick="document.adminForm.autorespondercheck.checked ? document.adminForm.autorespondertext.disabled=false : document.adminForm.autorespondertext.disabled=true;" type="checkbox" '.$emn_responder_checkstatus.' value="1" name="autorespondercheck" />'._UDDEIM_EMN_AUTORESPONDER.'<br />';
	echo "<textarea name='autorespondertext' class='inputbox' rows='4' cols='60'".($ison==1 ? '' : 'disabled="disabled"').">".htmlentities($autorespondertext,ENT_QUOTES, $config->charset)."</textarea><br />";
	// echo '<input type="submit" name="reply" class="button" value="'._UDDEIM_SAVECHANGE.'" />';
	echo '<input type="hidden" name="option" value="'.$option.'" />';
	echo '<input type="hidden" name="task" value="'.$task.'" />';
	echo '<input type="hidden" name="act" value="" />';
	echo '<input type="hidden" name="id" value="'.$emnid.'" />';
	echo '<input type="hidden" name="boxchecked" value="0" />';
	echo '<input type="hidden" name="hidemainmenu" value="0" />';
	echo \Joomla\CMS\HTML\HTMLHelper::_('form.token');
	echo "</form>";
}

function uddeIMsaveAutoforward($option, $task, $act, $config) {
	$database = uddeIMgetDatabase();
	$emnid = intval( uddeIMmosGetParam( $_POST, 'id', '' ) );

	$autoforwardcheck = (int)uddeIMmosGetParam ($_POST, 'autoforwardcheck', 0);
	$autoforwardid    = intval( uddeIMmosGetParam ($_POST, 'autoforwardid', '') );

	$autoforward = 0;
	if ($autoforwardcheck)
		$autoforward=1;
	
	$sql="UPDATE `#__uddeim_emn` SET autoforward=".(int)$autoforward." WHERE id=".(int)$emnid;
	$database->setQuery($sql);
	$database->execute();

	if ($autoforward>0) {
		$sql="UPDATE `#__uddeim_emn` SET autoforwardid=".(int)$autoforwardid." WHERE id=".(int)$emnid;
		$database->setQuery($sql);
		$database->execute();
	}
	$redirecturl = uddeIMredirectIndex()."?option=$option&view=usersettings";
	uddeIMmosRedirect($redirecturl); 
}

function uddeIMeditAutoforward($option, $task, $act, $config) {
	$database = uddeIMgetDatabase();
	$emnid = intval( uddeIMmosGetParam( $_POST, 'id', '' ) );

	$sql="SELECT userid FROM `#__uddeim_emn` WHERE id=".(int)$emnid;
	$database->setQuery($sql);
	$userid = (int)$database->loadResult();

	$name = "unknown";
	$username = "unknown";
	$sql="SELECT name, username FROM `#__users` WHERE id=".(int)$userid;
	$database->setQuery($sql);
	$results = $database->loadObjectList();
	foreach($results as $result) {
		$username = $result->username;
		$name     = $result->name;
	}

	$emptysettings='';
	$emn_forward_checkstatus='';

	$sql="SELECT autoforward FROM `#__uddeim_emn` WHERE id=".(int)$emnid;
	$database->setQuery($sql);
	$ison = (int)$database->loadResult();

	if ($ison==1) {
		$emn_forward_checkstatus='checked="checked"';
	}

	$sql="SELECT autoforwardid FROM `#__uddeim_emn` WHERE id=".(int)$emnid;
	$database->setQuery($sql);
	$autoforwardid = (int)$database->loadResult();

	echo "<h4 style='text-align:left;'>"._UDDEIM_AUTOFORWARD.": ".htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')." (".htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').")</h4>";
	echo "<p style='text-align:left;'>"._UDDEIM_AUTOFORWARD_EXP."</p>";
	echo "<form name='adminForm' id='adminForm' method='post' action='".uddeIMredirectIndex()."' class='adminForm' style='text-align:left;'>";
	echo '<input onclick="document.adminForm.autoforwardcheck.checked ? document.adminForm.autoforwardid.disabled=false : document.adminForm.autoforwardid.disabled=true;" type="checkbox" '.$emn_forward_checkstatus.' value="1" name="autoforwardcheck" />'._UDDEIM_EMN_AUTOFORWARD.'<br />';

	uddeIMdoShowAllUsers(0, Array(_UDDEIM_GID_SADMIN), $config, 2, $ison, $autoforwardid);		// show all users, I am an admin, $config, mode=2 forwarding box, enabled=$ison, selected name=$autoforwardid
	echo "<br />";
	echo '<input type="hidden" name="option" value="'.$option.'" />';
	echo '<input type="hidden" name="task" value="'.$task.'" />';
	echo '<input type="hidden" name="act" value="" />';
	echo '<input type="hidden" name="id" value="'.$emnid.'" />';
	echo '<input type="hidden" name="boxchecked" value="0" />';
	echo '<input type="hidden" name="hidemainmenu" value="0" />';
	echo \Joomla\CMS\HTML\HTMLHelper::_('form.token');
	echo "</form>";
}
