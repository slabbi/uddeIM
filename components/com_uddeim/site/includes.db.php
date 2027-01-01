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

// ===================================================================================================================
// MESSAGE
// ===================================================================================================================

use Joomla\CMS\Factory;
use Uddeim\Component\Uddeim\Administrator\Helper\Actions;

/**
 * Encrypt a message as set in the configuration ("cryptmode"). Without a password, the types that need one
 * (2 and 4) become 1. Returns the type that was used, the text and the hash for the database.
 */
function uddeIMencodeMessage($text, $config, $pass=""): array {
	$cryptmode = (int)$config->cryptmode;
	$pass = (string)$pass;
	if (($cryptmode==2 || $cryptmode==4) && $pass === '')
		$cryptmode = 1;

	switch ($cryptmode) {
		case 1:
			return array(1, uddeIMencrypt($text, $config->cryptkey, CRYPT_MODE_BASE64), md5($config->cryptkey));
		case 2:
			return array(2, uddeIMencrypt($text, $pass, CRYPT_MODE_BASE64), md5($pass));
		case 3:
			return array(3, uddeIMencrypt($text, "", CRYPT_MODE_STOREBASE64), null);
		case 4:
			return array(4, uddeIMencrypt($text, $pass, CRYPT_MODE_OSSL_AES_256), md5($pass));
		case 5:
			return array(5, uddeIMsiteKeyEncrypt($text), uddeIMsiteKeyId());
	}
	return array(0, $text, null);
}

/**
 * Store a message, and return its id. All messages that are sent are stored here.
 *
 * $text is the text of uddeIMprepareMessage(), $fields has the other columns of #__uddeim. No value needs slashes
 * for SQL. Give a password only for a message that a user writes to a user, or as an answer to a guest: nobody can
 * enter one for messages of guests and automatic messages. $storedCryptmode tells how the text was encrypted.
 */
function uddeIMstoreMessage(array $fields, $text, $config, $pass="", &$storedCryptmode = null) {
	$database = uddeIMgetDatabase();

	list($storedCryptmode, $fields['message'], $fields['crypthash']) = uddeIMencodeMessage($text, $config, $pass);
	$fields['cryptmode'] = $storedCryptmode;
	if (array_key_exists('systemmessage', $fields))
		$fields['systemmessage'] = uddeIMsystemName($fields['systemmessage']);
	if (array_key_exists('publicname', $fields))
		$fields['publicname'] = uddeIMcolumnText($fields['publicname'], '#__uddeim', 'publicname');
	$fields = array_filter($fields, static function ($value) { return $value !== null; });

	// not insertObject(): that reads the columns of the table again for every message
	$query = $database->getQuery(true)
		->insert($database->quoteName('#__uddeim'))
		->columns($database->quoteName(array_keys($fields)))
		->values(implode(', ', array_map(array($database, 'quote'), $fields)));
	try {
		$database->setQuery($query)->execute();
	} catch(Exception $e) {
		throw new Exception("SQL error when attempting to save a message. " . get_class($e), 0, $e);
	}

	return (int) $database->insertid();		// PDO gives a string
}

/**
 * For other extensions, uddeIM itself uses uddeIMstoreMessage(). As in earlier versions, the text of a message that is
 * not encrypted ($cryptmode 0) must be escaped for SQL.
 */
function uddeIMsaveRAWmessage($fromid, $toid, $replyid, $message, $date, $config, $cryptmode=0, $pass="", &$storedCryptmode = null) {
	$config = clone $config;
	$config->cryptmode = in_array((int)$cryptmode, array(1, 2, 3, 4, 5)) ? (int)$cryptmode : 0;
	if (!$config->cryptmode)
		$message = strtr((string)$message, array('\\\\' => '\\', "\\'" => "'", '\\"' => '"', '\\n' => "\n", '\\r' => "\r", '\\0' => "\0", '\\Z' => "\x1a"));

	return uddeIMstoreMessage(array('fromid' => (int)$fromid, 'toid' => (int)$toid, 'replyid' => (int)$replyid, 'datum' => (int)$date), $message, $config, $pass, $storedCryptmode);
}

// ===================================================================================================================
// UDDIM_SPAM
// ===================================================================================================================

function uddeIMgetSpamStatus($messageid) {
	$database = uddeIMgetDatabase();
	$sql = "SELECT count(id) FROM `#__uddeim_spam` WHERE reason<>'*' AND mid=".(int)$messageid;		// * = held by uddeIM, not reported
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMdeleteReport($myself, $messageid) {
	$database = uddeIMgetDatabase();
	$sql = "DELETE FROM `#__uddeim_spam` WHERE reason<>'*' AND toid=".(int)$myself." AND mid=".(int)$messageid;
	$database->setQuery($sql);
	try {
		$database->execute();
	} catch(Exception $e) {
		throw new Exception("SQL error when attempting to recall a report. " . get_class($e), 0, $e);
	}
	if ($database->getAffectedRows())
		Actions::tell('report.recall', Actions::sendersOfMessages([$messageid]), [], (int)$myself);
}

// ===================================================================================================================
// USERS
// ===================================================================================================================

function uddeIMgetGID($myself) {
	$database = uddeIMgetDatabase();
	$my_gid = Array();
	if ($myself) {
		$sql="SELECT g.id AS gid 
			FROM (#__users AS u INNER JOIN `#__user_usergroup_map` AS um ON u.id=um.user_id) 
			INNER JOIN `#__usergroups` AS g ON um.group_id=g.id WHERE u.id=".(int)$myself;
		$database->setQuery($sql);
		$rows = $database->loadObjectList();
		$my_gid = Array();					// 1 = Public, 2 = Registered, ...
		foreach($rows as $key => $value) {
			if ($value->gid==1 || $value->gid==9) //9=guest
				$my_gid[] = 1;
			else
				$my_gid[] = (int)$value->gid;
		}
	}
	return $my_gid;
}

function uddeIMgetNameFromID($id, $config) {
	$database = uddeIMgetDatabase();
	$sql="SELECT ".($config->realnames ? "name" : "username")." FROM `#__users` WHERE id=".(int)$id;
	$database->setQuery($sql);
	$value = $database->loadResult();

	// BUGBUG: next few lines are experimental
	// when we have realnames, check if the realname is used several times
	if ($config->realnames) {
		$sql="SELECT count(id) FROM `#__users` WHERE name=".$database->Quote( $value );
		$database->setQuery($sql);
		$cnt = (int)$database->loadResult();
		if ($cnt>1) {
			// ups, we have more than one realname matching the result, so return the username instead
			$sql="SELECT username FROM `#__users` WHERE id=".(int)$id;
			$database->setQuery($sql);
			$value = $database->loadResult();
		}
	}
	return $value;
}

function uddeIMgetEMailFromID($id, $config) {
	$database = uddeIMgetDatabase();
	$sql="SELECT email FROM `#__users` WHERE id=".(int)$id;
	$database->setQuery($sql);
	$value = $database->loadResult();
	return $value;
}

function uddeIMgetIDfromUsername($name, $unblockedonly=false) {
	$database = uddeIMgetDatabase();
	$sql="SELECT id FROM `#__users` WHERE ".($unblockedonly ? "block=0 AND " : "")."username = " . $database->Quote( $name );
	$database->setQuery($sql);
	$value = (int)$database->loadResult($sql);
	return $value;
}

// Find the one user a typed or selected recipient name belongs to.
// With real names, the text can be a real name, a username or "real name (username)".
// Real names are not unique, so return 0 and set $ambiguous when several users match.
function uddeIMfindRecipientID($name, $realnames, $unblockedonly, &$ambiguous = false) {
	$ambiguous = false;
	$database = uddeIMgetDatabase();
	$select = "SELECT id FROM `#__users` WHERE ".($unblockedonly ? "block=0 AND " : "");

	if (!$realnames) {
		$database->setQuery($select."username=".$database->quote($name));
		return (int)$database->loadResult();
	}

	// Joomla does not allow parentheses in usernames
	if (preg_match('/^(.+) \(([^()]+)\)$/s', $name, $parts)) {
		$database->setQuery($select."name=".$database->quote($parts[1])." AND username=".$database->quote($parts[2]));
		$id = (int)$database->loadResult();
		if ($id)
			return $id;
	}

	$database->setQuery($select."(name=".$database->quote($name)." OR username=".$database->quote($name).")", 0, 2);
	$ids = $database->loadColumn();
	$ambiguous = count($ids)>1;
	return count($ids)==1 ? (int)$ids[0] : 0;
}

// SQL expression for the name that is offered as a recipient.
// Add the username when the real name alone does not identify the user.
function uddeIMrecipientNameSQL($alias, $config) {
	if (!$config->realnames)
		return $alias.".username";

	$other = "EXISTS (SELECT 1 FROM `#__users` AS o WHERE o.block=0 AND o.id<>".$alias.".id AND ";
	return "CASE WHEN ".$other."o.name=".$alias.".name) OR ".$other."o.username=".$alias.".name)"
		." THEN CONCAT(".$alias.".name, ' (', ".$alias.".username, ')') ELSE ".$alias.".name END";
}

function uddeIMgetRecipientNameFromID($id, $config) {
	$database = uddeIMgetDatabase();
	$database->setQuery("SELECT ".uddeIMrecipientNameSQL("u", $config)." FROM `#__users` AS u WHERE u.id=".(int)$id);
	return (string)$database->loadResult();
}

function uddeIMgetIDfromName($name, $config, $unblockedonly=false, &$ambiguous=false) {
	return uddeIMfindRecipientID($name, $config->realnames, $unblockedonly, $ambiguous);
}

// Split the text of the recipient field into names.
// A name can contain the separator itself ("Smith, Bob"), so keep parts together that form the name of a user.
function uddeIMsplitRecipientNames($text, $config) {
	$separator = $config->separator==1 ? ";" : ",";
	$parts = explode($separator, (string)$text);
	if (count($parts)<2)
		return $parts;

	// the highest number of separators in the name of a user, usually 0
	$database = uddeIMgetDatabase();
	$count = "CHAR_LENGTH(%1\$s)-CHAR_LENGTH(REPLACE(%1\$s, ".$database->quote($separator).", ''))";
	$count = $config->realnames ? sprintf($count, "name")."+".sprintf($count, "username") : sprintf($count, "username");
	$database->setQuery("SELECT MAX(".$count.") FROM `#__users` WHERE block=0");
	$max = (int)$database->loadResult();

	$names = array();
	while ($parts) {
		$length = 1;
		for ($i = min($max + 1, count($parts)); $i > 1; $i--) {	// the longest name first
			$ambiguous = false;
			if (uddeIMgetIDfromName(trim(implode($separator, array_slice($parts, 0, $i))), $config, true, $ambiguous) || $ambiguous) {
				$length = $i;
				break;
			}
		}
		$names[] = implode($separator, array_splice($parts, 0, $length));
	}
	return $names;
}

function uddeIMgetUserBlock($id) {
	$database = uddeIMgetDatabase();
	$sql="SELECT block FROM `#__users` WHERE id=".(int)$id;
	$database->setQuery($sql);
	$value = (int)$database->loadResult($sql);
	return $value;
}

function uddeIMgetUserExists($id) {
	$database = uddeIMgetDatabase();
	$sql="SELECT COUNT(id) FROM `#__users` WHERE id=".(int)$id;
	$database->setQuery($sql);
	$value = (int)$database->loadResult($sql);
	return $value;
}

function uddeIMgetRegisterDate($id, $config) {
	$database = uddeIMgetDatabase();
	$sql="SELECT UNIX_TIMESTAMP(registerDate) FROM `#__users` WHERE id=".(int)$id;
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

// ===============================================================================================================================================================
// USERGROUPS
// ===============================================================================================================================================================

function uddeIMselectAROgroups() {
	$database = uddeIMgetDatabase();
		$sql = "SELECT id, title AS name FROM `#__usergroups` ORDER BY id";
	$database->setQuery($sql);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

// ===============================================================================================================================================================
// MENU
// ===============================================================================================================================================================

function uddeIMgetItemid($config) {
	$database = uddeIMgetDatabase();
	if ($config->overwriteitemid && (int)$config->useitemid)
		return (int)$config->useitemid;
	$found = uddeIMgetItemidComponent("com_uddeim", $config);
    return $found;
}

function uddeIMgetItemidComponent($component, $config) {
	static $found = [];		// a page can have many links, and the menu does not change in between
	$app = Factory::getApplication();
	$key = $component.'|'.uddeIMgetUserID().'|'.$app->getLanguage()->getTag();
	if (!array_key_exists($key, $found))
		$found[$key] = uddeIMfindItemidComponent($component, $config);
	return $found[$key];
}

function uddeIMfindItemidComponent($component, $config) {
	$database = uddeIMgetDatabase();
	$gid = uddeIMgetGroupID2($config);  //1=public  2=reg_only  3=special
    $lang = Factory::getApplication()->getLanguage();

    $component .= ($component == 'com_uddeim') ? '&view' : '';
                                 //assuming MIN(id) is the first published main menu item for uddeim
	$accessFilter = "access".($gid==1 ? "=" : "<=").$gid;
	if ($component === 'com_uddeim&view' && Factory::getApplication()->isClient('site')) {
		$levels = array_map('intval', Factory::getApplication()->getIdentity()->getAuthorisedViewLevels());
		$accessFilter = 'client_id=0 AND '.($levels ? 'access IN ('.implode(',', $levels).')' : '1=0');
	}
	$sql="SELECT COUNT(id) as ids, MIN(id) as menuid FROM `#__menu` WHERE link LIKE '%".$component."%' AND published=1 AND ".$accessFilter;
	$sql.=" AND language IN (" . $database->Quote($lang->get('tag')) . ",'*')";
	if ($component === 'com_uddeim&view')		// a contact form for visitors is not a mailbox
		$sql.=" AND link NOT LIKE '%view=contact%'";
	//$sql.=" LIMIT 1"; //no limit needed as count in select returns only 1 row

	$database->setQuery($sql);
    $result = $database->loadObject();

	if ($component=="com_uddeim" && $result->ids == 0)
		$found = Factory::getApplication()->getInput()->getInt('Itemid');
	else
        $found = $result->menuid;

    return $found;
}

// ===================================================================================================================
// SESSION
// ===================================================================================================================

// Condition for the table #__session: members who used the site within the session lifetime of Joomla. A row can stay
// much longer than that. The administrator pages do not count; with shared sessions there is no client_id.
function uddeIMonlineCondition($alias) {
	$since = time() - 60 * max(1, (int)Factory::getApplication()->get('lifetime', 15));
	return "$alias.guest=0 AND COALESCE($alias.client_id,0)=0 AND $alias.time>".$since;
}

// Is this user really online? This decides about e-mails. For the icon in the mailbox see Service/OnlineStatus.php.
function uddeIMisOnline($myself) {
	$database = uddeIMgetDatabase();
	$sql="SELECT s.userid FROM `#__session` AS s WHERE ".uddeIMonlineCondition('s')." AND s.userid=".(int)$myself;
	$database->setQuery($sql, 0, 1);
	$value = (int)$database->loadResult();
	return $value;
}

// ===================================================================================================================
// UDDEIM_BLOCKS
// ===================================================================================================================

function uddeIMinsertBlockerBlocked($blocker, $blocked) {
	$database = uddeIMgetDatabase();
	$sql="INSERT INTO `#__uddeim_blocks` (blocker, blocked) VALUES (".(int)$blocker.",".(int)$blocked.")";
	$database->setQuery($sql);
	try {
		$database->execute();
	} catch(Exception $e) {
		throw new Exception("SQL error when attempting to save a message. " . get_class($e), 0, $e);
	}
	Actions::tell('block.add', [$blocked], [], (int)$blocker);
}

function uddeIMcheckBlockerBlocked($blocker, $blocked) {
	$database = uddeIMgetDatabase();
	$sql="SELECT count(id) FROM `#__uddeim_blocks` WHERE blocker=".(int)$blocker." AND blocked=".(int)$blocked;
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMpurgeBlockerBlocked($blocker, $blocked) {
	$database = uddeIMgetDatabase();
	$sql="DELETE FROM `#__uddeim_blocks` WHERE blocker=".(int)$blocker." AND blocked=".(int)$blocked;
	$database->setQuery($sql);
	try {
		$database->execute();
	} catch(Exception $e) {
		throw new Exception("SQL error when attempting to delete a blocking. " . get_class($e), 0, $e);
	}
	if ($database->getAffectedRows())
		Actions::tell('block.remove', [$blocked], [], (int)$blocker);
}

function uddeIMselectBlockerBlockedList($blocker, $config) {
	$database = uddeIMgetDatabase();
	$sql="SELECT a.*, b.".($config->realnames ? "name" : "username")." AS displayname FROM `#__uddeim_blocks` AS a, `#__users` AS b WHERE blocker=".(int)$blocker." AND a.blocked=b.id";
	$database->setQuery($sql);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

// ===================================================================================================================
// UDDEIM_USERLISTS
// ===================================================================================================================

function uddeIMgetUserlistCount($myself, $withglobal=0) {
	$database = uddeIMgetDatabase();
	if ($withglobal)
		$sql = "SELECT count(id) FROM `#__uddeim_userlists` WHERE (global<>0 OR userid=".(int)$myself.")";
	else
		$sql = "SELECT count(id) FROM `#__uddeim_userlists` WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMexistsUserlistName($myself, $listid, $name, $withglobal=0) {
	$database = uddeIMgetDatabase();
	$name = uddeIMcolumnText($name, '#__uddeim_userlists', 'name');
	if ($withglobal) 		// when it is a global list check globally
		$sql="SELECT COUNT(id) FROM `#__uddeim_userlists` WHERE name=".$database->Quote($name)." AND id<>".(int)$listid." AND (global<>0 OR userid=".(int)$myself.")";	// do I already have a list with this name?
	else
		$sql="SELECT COUNT(id) FROM `#__uddeim_userlists` WHERE name=".$database->Quote($name)." AND id<>".(int)$listid." AND userid=".(int)$myself;	// do I already have a list with this name?
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMselectUserlists($myself, $limitstart, $limit, $withglobal=0) {
	$database = uddeIMgetDatabase();
	if ($withglobal) 		// when it is a global list check globally
		$sql = "SELECT * FROM `#__uddeim_userlists` WHERE (global<>0 OR userid=".(int)$myself.") ORDER BY name LIMIT ".(int)$limitstart.", ".(int)$limit;
	else
		$sql = "SELECT * FROM `#__uddeim_userlists` WHERE userid=".(int)$myself." ORDER BY name LIMIT ".(int)$limitstart.", ".(int)$limit;
	$database->setQuery( $sql );
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

function uddeIMselectAllUserlists($myself, $my_gid, $config, $withglobal=0) {
	$database = uddeIMgetDatabase();
	if ($withglobal) 		// when it is a global list check globally
		$sql = "SELECT * FROM `#__uddeim_userlists` WHERE (global<>0 OR userid=".(int)$myself.") ORDER BY name";
	else
		$sql = "SELECT * FROM `#__uddeim_userlists` WHERE userid=".(int)$myself." ORDER BY name";
	$database->setQuery( $sql );
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();

	// remove lists if required (1: global list => do not remove; 2: restricted list => remove if not on list or creator or admin)
	if (!uddeIMisAdmin($my_gid) && !uddeIMisAdmin2($my_gid, $config)) {
		$keys = array_keys($value);
		foreach ($keys as $key) {
			$row = $value[$key];
			if ($row->global==2) {
				// test if $myself in list
				$ar_ids = explode(",",$row->userids);
				$ar_ids[] = $row->userid;				// the creator of the list is always allowed to access the list
				if (!in_array($myself,$ar_ids))
					unset($value[$key]);
			}
		}
	}
	return $value;
}

function uddeIMselectUserlistsListFromID($myself, $listid, $withglobal=0) {
	$database = uddeIMgetDatabase();
	if ($withglobal) 		// when it is a global list check globally
		$database->setQuery( "SELECT * FROM `#__uddeim_userlists` WHERE id=".(int)$listid." AND (global<>0 OR userid=".(int)$myself.")");
	else
		$database->setQuery( "SELECT * FROM `#__uddeim_userlists` WHERE id=".(int)$listid." AND userid=".(int)$myself);
	$value = $database->loadObjectList(); 		
	if (!$value)
		$value = Array();
	return $value;
}

function uddeIMselectUserlistsListFromName($myself, $listname, $withglobal=0) {
	$database = uddeIMgetDatabase();
	$listname = uddeIMcolumnText($listname, '#__uddeim_userlists', 'name');
	if ($listname === '')
		return Array();
	if ($withglobal) 		// when it is a global list check globally
		$database->setQuery( "SELECT * FROM `#__uddeim_userlists` WHERE name=".$database->Quote($listname)." AND (global<>0 OR userid=".(int)$myself.") ORDER BY (userid=".(int)$myself.") DESC, id");
	else
		$database->setQuery( "SELECT * FROM `#__uddeim_userlists` WHERE name=".$database->Quote($listname)." AND userid=".(int)$myself);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

function uddeIMpurgeUserlist($myself, $listid, $withglobal=0) {
	$database = uddeIMgetDatabase();
	if ($withglobal) 		// when it is a global list check globally
		$sql="DELETE FROM `#__uddeim_userlists` WHERE id=".(int)$listid." AND (global<>0 OR userid=".(int)$myself.")";
	else
		$sql="DELETE FROM `#__uddeim_userlists` WHERE id=".(int)$listid." AND userid=".(int)$myself;
	$database->setQuery($sql);
	try {
		$database->execute();
	} catch(Exception $e) {
		throw new Exception("SQL error when attempting to delete a list. " . get_class($e), 0, $e);
	}
}

function uddeIMupdateUserlist($myself, $listid, $listname, $listdesc, $listids, $lglobal, $withglobal=0) {
	$database = uddeIMgetDatabase();
	$listname = uddeIMcolumnText($listname, '#__uddeim_userlists', 'name');
	$listdesc = uddeIMcolumnText($listdesc, '#__uddeim_userlists', 'description');
	if ($withglobal) 		// when it is a global list check globally
		$sql="UPDATE `#__uddeim_userlists` SET name=".$database->Quote($listname).", description=".$database->Quote($listdesc).", userids=".$database->Quote($listids).", global=".(int)$lglobal." WHERE id=".(int)$listid." AND (global<>0 OR userid=".(int)$myself.")";
	else
		$sql="UPDATE `#__uddeim_userlists` SET name=".$database->Quote($listname).", description=".$database->Quote($listdesc).", userids=".$database->Quote($listids).", global=".(int)$lglobal." WHERE id=".(int)$listid." AND userid=".(int)$myself;
	$database->setQuery($sql);
	try {
		$database->execute();
	} catch(Exception $e) {
		throw new Exception("SQL error when attempting to update a list. " . get_class($e), 0, $e);
	}
}

function uddeIMinsertUserlist($myself, $listname, $listdesc, $listids, $lglobal) {
	$database = uddeIMgetDatabase();
	$listname = uddeIMcolumnText($listname, '#__uddeim_userlists', 'name');
	$listdesc = uddeIMcolumnText($listdesc, '#__uddeim_userlists', 'description');
	$sql="INSERT INTO `#__uddeim_userlists` (userid, name, description, userids, global) VALUES (".(int)$myself.", ".$database->Quote($listname).", ".$database->Quote($listdesc).", ".$database->Quote($listids).", ".(int)$lglobal.")";
	$database->setQuery($sql);
	try {
		$database->execute();
	} catch(Exception $e) {
		throw new Exception("SQL error when attempting to save a list. " . get_class($e), 0, $e);
	}
}

// ===================================================================================================================
// UDDEIM_EMN
// ===================================================================================================================

function uddeIMgetEMNpublic($myself) {
	$database = uddeIMgetDatabase();
	$sql="SELECT public FROM `#__uddeim_emn` WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMgetEMNpopup($myself) {
	$database = uddeIMgetDatabase();
	$sql="SELECT popup FROM `#__uddeim_emn` WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMgetEMNstatus($myself) {
	$database = uddeIMgetDatabase();
	$sql="SELECT status FROM `#__uddeim_emn` WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMgetEMNautoresponder($myself) {
	$database = uddeIMgetDatabase();
	$sql="SELECT autoresponder FROM `#__uddeim_emn` WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMgetEMNautorespondertext($myself) {
	$database = uddeIMgetDatabase();
	$sql="SELECT autorespondertext FROM `#__uddeim_emn` WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$value = $database->loadResult();
	$value = (string)$value;
	return $value;
}

function uddeIMgetEMNautoforward($myself) {
	$database = uddeIMgetDatabase();
	$sql="SELECT autoforward FROM `#__uddeim_emn` WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMgetEMNautoforwardid($myself) {
	$database = uddeIMgetDatabase();
	$sql="SELECT autoforwardid FROM `#__uddeim_emn` WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMgetEMNremindersent($myself) {
	$database = uddeIMgetDatabase();
	$sql="SELECT remindersent FROM `#__uddeim_emn` WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMgetEMNlastsent($myself) {
	$database = uddeIMgetDatabase();
	$sql="SELECT lastsent FROM `#__uddeim_emn` WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMgetEMNlocked($myself) {
	$database = uddeIMgetDatabase();
	$sql="SELECT locked FROM `#__uddeim_emn` WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMgetEMNmoderated($myself) {
	$database = uddeIMgetDatabase();
	$sql="SELECT moderated FROM `#__uddeim_emn` WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

/** Does this user want notices of the forum in the inbox? Yes, until the user switches them off. */
function uddeIMgetEMNforumnotices($myself): bool {
	$database = uddeIMgetDatabase();
	$database->setQuery("SELECT forumnotices FROM `#__uddeim_emn` WHERE userid=".(int)$myself);
	$value = $database->loadResult();
	return $value === null || (int)$value === 1;
}

function uddeIMupdateEMNforumnotices($myself, $forumnotices) {
	$database = uddeIMgetDatabase();
	$database->setQuery("UPDATE `#__uddeim_emn` SET forumnotices=".(int)$forumnotices." WHERE userid=".(int)$myself);
	$database->execute();
}

/** Does this user want the page "My overview" in the menu of uddeIM? Only asked when the administrator put it there. */
function uddeIMgetEMNshowoverview($myself): bool {
	static $found = [];		// for the menu and the settings on one page
	if (!isset($found[(int)$myself])) {
		$database = uddeIMgetDatabase();
		$database->setQuery("SELECT showoverview FROM `#__uddeim_emn` WHERE userid=".(int)$myself);
		$found[(int)$myself] = (bool)($database->loadResult() ?? 1);
	}
	return $found[(int)$myself];
}

function uddeIMupdateEMNshowoverview($myself, $showoverview) {
	$database = uddeIMgetDatabase();
	$database->setQuery("UPDATE `#__uddeim_emn` SET showoverview=".(int)$showoverview." WHERE userid=".(int)$myself);
	$database->execute();
}

/** Does this user see the list of messages over the full width? The setting of the administrator, until the user chooses. */
function uddeIMgetEMNlistview($myself, $config): bool {
	static $found = [];		// for the button and the list on one page
	if (!isset($found[(int)$myself])) {
		$database = uddeIMgetDatabase();
		$database->setQuery("SELECT listview FROM `#__uddeim_emn` WHERE userid=".(int)$myself);
		$found[(int)$myself] = (bool)($database->loadResult() ?? $config->listview);
	}
	return $found[(int)$myself];
}

function uddeIMupdateEMNlistview($myself, $listview) {
	$database = uddeIMgetDatabase();
	$database->setQuery("UPDATE `#__uddeim_emn` SET listview=".(int)$listview." WHERE userid=".(int)$myself);
	$database->execute();
}

/** The blocks that this user chose for the page "My overview", see Service/Overview/Blocks.php. null = the settings of the administrator. */
function uddeIMgetEMNoverview($myself): ?string {
	$database = uddeIMgetDatabase();
	$database->setQuery("SELECT overview FROM `#__uddeim_emn` WHERE userid=".(int)$myself);
	return $database->loadResult();
}

function uddeIMupdateEMNoverview($myself, ?string $overview) {
	$database = uddeIMgetDatabase();
	$database->setQuery("UPDATE `#__uddeim_emn` SET overview=".($overview === null ? 'NULL' : $database->quote($overview))." WHERE userid=".(int)$myself);
	$database->execute();
}

/** The kinds of forum notices that this user switched off. A new kind is on. */
function uddeIMgetEMNforumnoticesoff($myself): array {
	$database = uddeIMgetDatabase();
	$database->setQuery("SELECT forumnoticesoff FROM `#__uddeim_emn` WHERE userid=".(int)$myself);
	return array_filter(explode(',', (string)$database->loadResult()));
}

function uddeIMupdateEMNforumnoticesoff($myself, array $kinds) {
	$database = uddeIMgetDatabase();
	$database->setQuery("UPDATE `#__uddeim_emn` SET forumnoticesoff=".$database->quote(implode(',', array_unique($kinds)))." WHERE userid=".(int)$myself);
	$database->execute();
}

function uddeIMupdateEMNstatus($myself, $status) {
	$database = uddeIMgetDatabase();
	$sql="UPDATE `#__uddeim_emn` SET status=".(int)$status." WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$database->execute();
}

function uddeIMupdateEMNreminder($myself, $reminder) {
	$database = uddeIMgetDatabase();
	$sql="UPDATE `#__uddeim_emn` SET remindersent=".(int)$reminder." WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$database->execute();
}

function uddeIMupdateEMNlastsent($myself, $lastsent) {
	$database = uddeIMgetDatabase();
	$sql="UPDATE `#__uddeim_emn` SET lastsent=".(int)$lastsent." WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$database->execute();
}

function uddeIMupdateEMNpublic($myself, $public) {
	$database = uddeIMgetDatabase();
	$sql="UPDATE `#__uddeim_emn` SET public=".(int)$public." WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$database->execute();
}

function uddeIMupdateEMNpopup($myself, $popup) {
	$database = uddeIMgetDatabase();
	$sql="UPDATE `#__uddeim_emn` SET popup=".(int)$popup." WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$database->execute();
}

function uddeIMupdateEMNautoresponder($myself, $autoresponder) {
	$database = uddeIMgetDatabase();
	$sql="UPDATE `#__uddeim_emn` SET autoresponder=".(int)$autoresponder." WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$database->execute();
}

function uddeIMupdateEMNautorespondertext($myself, $autorespondertext) {
	$database = uddeIMgetDatabase();
	$sql="UPDATE `#__uddeim_emn` SET autorespondertext='".addslashes(uddeIMcolumnText(uddeIMstripTags($autorespondertext), '#__uddeim_emn', 'autorespondertext'))."' WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$database->execute();
}

function uddeIMupdateEMNautoforward($myself, $autoforward) {
	$database = uddeIMgetDatabase();
	$sql="UPDATE `#__uddeim_emn` SET autoforward=".(int)$autoforward." WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$database->execute();
}

function uddeIMupdateEMNautoforwardid($myself, $autoforwardid) {
	$database = uddeIMgetDatabase();
	$sql="UPDATE `#__uddeim_emn` SET autoforwardid=".(int)$autoforwardid." WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$database->execute();
}

function uddeIMexistsEMN($myself) {
	$database = uddeIMgetDatabase();
	$sql="SELECT count(id) FROM `#__uddeim_emn` WHERE userid=".(int)$myself;
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMinsertEMNdefaults($myself, $config) {
	$database = uddeIMgetDatabase();
	$status = $config->notifydefault;
	$popup  = $config->popupdefault;
	$public = $config->pubfrontenddefault;
	$autoresponder = 0;		// autorespondertext will not be set here
	$autoforward   = 0;
	$autoforwardid = 0;
	$locked = 0;
	$mod	= 0;
	// the group of this user, who is not always the current user
	if (uddeIMisReggedOnly(uddeIMgetGID((int)$myself), $config))
		$mod	= $config->modnewusers;
	$sql="INSERT INTO `#__uddeim_emn` (moderated, locked, status, popup, public, autoresponder, autorespondertext, autoforward, autoforwardid, userid) VALUES (".
			(int)$mod.", ".
			(int)$locked.", ".
			(int)$status.", ".
			(int)$popup.", ".
			(int)$public.", ".
			(int)$autoresponder.", ".
			"'', ".
			(int)$autoforward.", ".
			(int)$autoforwardid.", ".
			(int)$myself.") ON DUPLICATE KEY UPDATE userid=userid";	// another request can add the row at the same moment
	$database->setQuery($sql);
	$database->execute();
}



// ===================================================================================================================
// UDDEIM
// ===================================================================================================================

function uddeIMgetArchiveCount($myself, $filter_user=0, $filter_unread=0, $filter_flagged=0, $search=null) {
	$database = uddeIMgetDatabase();
//	$sql = "SELECT count(a.id) FROM `#__uddeim` AS a LEFT JOIN `#__users` AS b ON a.fromid=b.id WHERE a.totrash=0 AND archived=1 AND a.toid=".(int)$myself;
// OPT
	$filter="";
	if ($filter_user) $filter = " AND a.fromid=".(int)$filter_user;
	if ($filter_user==-1) $filter = " AND a.fromid=0";
	if ($filter_unread) $filter .= " AND a.toread=0";
	if ($filter_flagged) $filter .= " AND a.flagged<>0";
	if ($search) $filter .= $search->condition('archive');
	$sql = "SELECT count(a.id) FROM `#__uddeim` AS a WHERE a.toid=".(int)$myself." AND a.totrash=0 AND archived=1 AND a.`delayed`=0".$filter;
	$database->setQuery($sql);
	$total = (int)$database->loadResult();
	return $total;
}

// Condition for the kind of messages in the inbox: 0 = all, 1 = without the notices of the forum, 2 = only these notices.
// They come from the plugin "uddeIM Kunena" as system messages of the sender "Forum".
function uddeIMkindFilterSQL(int $kind, string $alias = 'a.'): string {
	if (!$kind)
		return "";
	return " AND ".($kind == 1 ? "NOT " : "")."(".$alias."fromid=0 AND ".$alias."systemflag<>0 AND ".$alias."systemmessage='Forum')";
}

function uddeIMgetInboxCount($myself, $filter_user=0, $filter_unread=0, $filter_flagged=0, $search=null, $filter_kind=0) {
	$database = uddeIMgetDatabase();
//	$sql = "SELECT count(a.id) FROM `#__uddeim` AS a LEFT JOIN `#__users` AS b ON a.fromid=b.id WHERE a.toid=".(int)$myself." AND a.totrash=0 AND archived=0";
// OPT
	$filter="";
	if ($filter_user) $filter = " AND a.fromid=".(int)$filter_user;
	if ($filter_user==-1) $filter = " AND a.fromid=0";
	if ($filter_unread) $filter .= " AND a.toread=0";
	if ($filter_flagged) $filter .= " AND a.flagged<>0";
	$filter .= uddeIMkindFilterSQL((int)$filter_kind);
	if ($search) $filter .= $search->condition('inbox');
	$sql = "SELECT count(a.id) FROM `#__uddeim` AS a WHERE a.toid=".(int)$myself." AND a.totrash=0 AND archived=0 AND `a`.`delayed`=0".uddeIMnotExpired('a.').$filter;
	$database->setQuery($sql);
	$total = (int)$database->loadResult();
	return $total;
}

// The time as uddeIM stores it, for functions that do not get the settings
function uddeIMstoredTime(): int {
	static $timezone = null;
	if ($timezone === null) {
		require_once(uddeIMgetPath('admin')."/config.class.php");
		$timezone = (new uddeimconfigclass())->timezone;
	}
	return (int)uddetime($timezone);
}

// Condition that leaves out unread system messages after their expiry date. The clean-up deletes them later,
// so a number of new messages must not count them.
function uddeIMnotExpired(string $alias = ''): string {
	return " AND NOT (".$alias."toread=0 AND ".$alias."expires>0 AND ".$alias."expires<".uddeIMstoredTime().")";
}

// The number that uddeIM shows: without the notices of the forum when the inbox opens without them.
function uddeIMgetUnreadMessageCount($myself): int {
	$database = uddeIMgetDatabase();
	$sql = "SELECT COUNT(id) FROM `#__uddeim` WHERE `delayed`=0 AND totrash=0 AND toread=0 AND toid=".(int)$myself.uddeIMnotExpired().uddeIMkindFilterSQL(uddeIMgetInboxKind(), '');
	$database->setQuery($sql);
	return (int)$database->loadResult();
}

// Messages that count for the limit of the mailbox. Forum notices in the inbox do not count: they come without the user
// doing anything. In the archive they do, because the user chose to keep them.
function uddeIMgetLimitCount($myself, $config): int {
	if (!$config->inboxlimit)
		return uddeIMgetArchiveCount($myself);
	$database = uddeIMgetDatabase();
	$database->setQuery("SELECT COUNT(a.id) FROM `#__uddeim` AS a WHERE a.toid=".(int)$myself." AND a.totrash=0 AND a.`delayed`=0".uddeIMnotExpired('a.').
		" AND (".($config->allowarchive ? "a.archived=1 OR " : "")."(a.archived=0".uddeIMkindFilterSQL(1)."))");
	return (int)$database->loadResult();
}

// Is this a notice of the forum?
function uddeIMisForumNotice($messageid): bool {
	$database = uddeIMgetDatabase();
	$database->setQuery("SELECT COUNT(a.id) FROM `#__uddeim` AS a WHERE a.id=".(int)$messageid.uddeIMkindFilterSQL(2));
	return (bool)$database->loadResult();
}

function uddeIMgetOutboxCount($myself, $filter_user=0, $filter_unread=0, $filter_flagged=0, $search=null) {
	$database = uddeIMgetDatabase();
	$filter = "";
	if ($filter_user) $filter .= " AND a.toid=".(int)$filter_user;
	if ($filter_user==-1) $filter = " AND a.toid=0";
	if ($filter_unread) $filter .= " AND a.toread=0";
	if ($filter_flagged) $filter .= " AND a.flagged<>0";
	if ($search) $filter .= $search->condition('outbox');
	$sql = "SELECT count(a.id) FROM `#__uddeim` AS a WHERE a.fromid=".(int)$myself." AND a.totrashoutbox=0".$filter." AND a.systemflag=0";
	$database->setQuery($sql);
	$total = (int)$database->loadResult();
	return $total;
}

function uddeIMgetTrashcanCount($myself, $timeframe) {
	$database = uddeIMgetDatabase();
	// how many messages total?
	//	$sql="SELECT count(id) FROM `#__uddeim` WHERE (totrashdate>=".$timeframe." AND toid=".(int)$myself." AND totrash=1) OR (totrashdateoutbox>=".$timeframe." AND fromid=".(int)$myself." AND totrashoutbox=1)";
	// don't count messages that are "copy to me" messages and sender has already trashed the message (totrashoutbox=1 and fromid=toid)
	// !!! systemmessages from me to others should not be shown here when  totrashoutbox=1 and totrashdateoutbox=valid (==add: && systemflag=0)
	// Two queries, because MySQL reads the whole table for an OR on two columns. No message is in both.
	$sql = "SELECT (SELECT count(id) FROM `#__uddeim` WHERE totrashdate>=".(int)$timeframe." AND totrash=1 AND toid=".(int)$myself." AND `delayed`=0)
				+ (SELECT count(id) FROM `#__uddeim` WHERE totrashdateoutbox>=".(int)$timeframe." AND totrashoutbox=1 AND fromid=".(int)$myself." AND toid<>".(int)$myself." AND systemflag=0)";
	$database->setQuery($sql);
	$total = (int)$database->loadResult();
	return $total;
}

function uddeIMgetAttachmentCount($messageid) {
	return \Uddeim\Component\Uddeim\Administrator\Helper\Attachments::count((int)$messageid);
}

function uddeIMgetDelayed($messageid) {
	$database = uddeIMgetDatabase();
	$sql="SELECT `delayed` FROM `#__uddeim` WHERE id=".(int)$messageid;
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMgetArchived($messageid) {
	$database = uddeIMgetDatabase();
	$sql="SELECT archived FROM `#__uddeim` WHERE id=".(int)$messageid;
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMgetArchivedFromTrashedMessage($myself, $messageid) {
	$database = uddeIMgetDatabase();
	$sql="SELECT archived FROM `#__uddeim` WHERE (toid=".(int)$myself." AND id=".(int)$messageid." AND totrash=1) OR (fromid=".(int)$myself." AND id=".(int)$messageid." AND totrashoutbox=1)";
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMgetTotrash($myself, $messageid) {
	$database = uddeIMgetDatabase();
	$sql="SELECT totrash FROM `#__uddeim` WHERE toid=".(int)$myself." AND id=".(int)$messageid;
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMupdateFlagged($myself, $messageid, $value) {
	$database = uddeIMgetDatabase();
	$sql="UPDATE `#__uddeim` SET flagged=".(int)$value." WHERE toid=".(int)$myself." AND `delayed`=0 AND id=".(int)$messageid;
	$database->setQuery($sql);
	try {
		$database->execute();
	} catch(Exception $e) {
		throw new Exception("SQL error when attempting to mark a message. " . get_class($e), 0, $e);
	}
}

function uddeIMupdateDelayed($myself, $messageid, $value) {
	$database = uddeIMgetDatabase();
	$sql="UPDATE `#__uddeim` SET `delayed`=".(int)$value." WHERE fromid=".(int)$myself." AND id=".(int)$messageid;
	$database->setQuery($sql);
	try {
		$database->execute();
	} catch(Exception $e) {
		throw new Exception("SQL error when attempting to mark a message. " . get_class($e), 0, $e);
	}
}

function uddeIMgetReadStatus(int $userId, int $messageId): ?bool {
    $database = uddeIMgetDatabase();
    $database->setQuery('SELECT toread FROM #__uddeim WHERE toid=' . $userId . ' AND id=' . $messageId);
    $status = $database->loadResult();

    return $status === null ? null : (bool) $status;
}

function uddeIMupdateToread($myself, $messageid, $value) {
	$database = uddeIMgetDatabase();
//	$sql="UPDATE `#__uddeim` SET toread=".(int)$value." WHERE toid=".(int)$myself." AND archived=0 AND id=".(int)$messageid;
	// The date of the first time counts. The database sets the columns from left to right, so the date has to come before toread.
	$readdate = $value ? "CASE WHEN toread=0 THEN ".uddeIMstoredTime()." ELSE toreaddate END" : "0";
	$sql="UPDATE `#__uddeim` SET toreaddate=".$readdate.", toread=".(int)$value." WHERE toid=".(int)$myself." AND `delayed`=0 AND id=".(int)$messageid;
	$database->setQuery($sql);
	try {
		$database->execute();
	} catch(Exception $e) {
		throw new Exception("SQL error when attempting to trash a message. " . get_class($e), 0, $e);
	}
}

function uddeIMupdateArchived($messageid, $value) {
	$database = uddeIMgetDatabase();
	$sql="UPDATE `#__uddeim` SET archived=".(int)$value." WHERE id=".(int)$messageid;
	$database->setQuery($sql);
	try {
		$database->execute();
	} catch(Exception $e) {
		throw new Exception("SQL error when attempting to archive a message. " . get_class($e), 0, $e);
	}
}

function uddeIMupdateArchivedToid($myself, $messageid, $value) {
	$database = uddeIMgetDatabase();
	$sql="UPDATE `#__uddeim` SET archived=".(int)$value." WHERE toid=".(int)$myself." AND `delayed`=0 AND id=".(int)$messageid;
	$database->setQuery($sql);
	try {
		$database->execute();
	} catch(Exception $e) {
		throw new Exception("SQL error when attempting to archive a message. " . get_class($e), 0, $e);
	}
}

function uddeIMexistsMessage($id) {
	$database = uddeIMgetDatabase();
	$sql="SELECT count(id) FROM `#__uddeim` WHERE id=".(int)$id;
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMexistsMessageToUser($toid, $messageid) {
	$database = uddeIMgetDatabase();
	$sql="SELECT count(id) FROM `#__uddeim` WHERE toid=".(int)$toid." AND id=".(int)$messageid;
	$database->setQuery($sql);
	$value = (int)$database->loadResult();
	return $value;
}

function uddeIMpurgeMessageFromUser($fromid, $messageid) {
	$database = uddeIMgetDatabase();
	$sql="DELETE FROM `#__uddeim` WHERE fromid=".(int)$fromid." AND id=".(int)$messageid;
	$database->setQuery($sql);
	try {
		$database->execute();
	} catch(Exception $e) {
		throw new Exception("SQL error when attempting to delete a message. " . get_class($e), 0, $e);
	}
}

function uddeIMdeleteMessageFromInbox($myself, $messageid, $deletetime) {
	$database = uddeIMgetDatabase();
	$sql="UPDATE `#__uddeim` SET totrash=1, totrashdate=".(int)$deletetime." WHERE toid=".(int)$myself." AND `delayed`=0 AND id=".(int)$messageid;
	$database->setQuery($sql);
	try {
		$database->execute();
	} catch(Exception $e) {
		throw new Exception("SQL error when attempting to delete a message. " . get_class($e), 0, $e);
	}
}

function uddeIMdeleteMessageFromArchive($myself, $messageid, $deletetime) {
	$database = uddeIMgetDatabase();
	$sql="UPDATE `#__uddeim` SET totrash=1, totrashdate=".(int)$deletetime." WHERE toid=".(int)$myself." AND `delayed`=0 AND id=".(int)$messageid;
	$database->setQuery($sql);
	try {
		$database->execute();
	} catch(Exception $e) {
		throw new Exception("SQL error when attempting to delete a message. " . get_class($e), 0, $e);
	}
}

function uddeIMdeleteMessageFromOutbox($myself, $messageid, $deletetime) {
	$database = uddeIMgetDatabase();
	$sql="UPDATE `#__uddeim` SET totrashoutbox=1, totrashdateoutbox=".(int)$deletetime." WHERE fromid=".(int)$myself." AND id=".(int)$messageid;
	$database->setQuery($sql);
	try {
		$database->execute();
	} catch(Exception $e) {
		throw new Exception("SQL error when attempting to delete a message. " . get_class($e), 0, $e);
	}
}

function uddeIMrestoreMessageToInboxOutboxArchive($myself, $messageid) {
	$database = uddeIMgetDatabase();
	// Important:
	// First check if it was sent to Inbox, then if it was sent to outbox, it is important when a "general message" was send, deleted and restored (fromid==toid)

	// Check if the message is send to me (so it was either in the Inbox or the Archive)
	if (uddeIMgetTotrash($myself, $messageid)) {
		// so when the message was from the inbox/archivem then restore it to there and do not restore to outbox (might be also valid e.g. for copy2me messages)
		$sql="UPDATE `#__uddeim` SET totrash=0, totrashdate=NULL WHERE toid=".(int)$myself." AND id=".(int)$messageid;
		$database->setQuery($sql);
		try {
			$database->execute();
		} catch(Exception $e) {
			throw new Exception("SQL error when attempting to restore a message. " . get_class($e), 0, $e);
		}
	} else {
		// Check if the message was send by me (so it was in the Outbox)
		$sql="UPDATE `#__uddeim` SET totrashoutbox=0, totrashdateoutbox=NULL WHERE fromid=".(int)$myself." AND id=".(int)$messageid;
		$database->setQuery($sql);
		try {
			$database->execute();
		} catch(Exception $e) {
			throw new Exception("SQL error when attempting to restore a message. " . get_class($e), 0, $e);
		}
	}
}

// ===================================================================================================================
// JOINs
// ===================================================================================================================

function uddeIMselectFilter($myself, $type, $config) {
	$database = uddeIMgetDatabase();
	switch($type) {
		case 'postbox':	$sql = "SELECT id, displayname FROM (
								(SELECT b.id, b.".($config->realnames ? "name" : "username")." AS displayname FROM `#__users` AS b LEFT JOIN `#__uddeim` AS a ON a.fromid=b.id WHERE a.toid=".(int)$myself." AND a.totrash=0 AND a.`delayed`=0 AND a.archived=0) 
								UNION
								(SELECT b.id, b.".($config->realnames ? "name" : "username")." AS displayname FROM `#__users` AS b LEFT JOIN `#__uddeim` AS a ON a.toid=b.id WHERE a.fromid=".(int)$myself." AND a.totrashoutbox=0)
								) AS comb_table ORDER BY displayname";
						break;
		case 'inbox':	$sql = "SELECT distinct b.id, b.".($config->realnames ? "name" : "username")." AS displayname FROM `#__users` AS b LEFT JOIN `#__uddeim` AS a ON a.fromid=b.id WHERE a.toid=".(int)$myself." AND a.totrash=0 AND a.`delayed`=0 AND a.archived=0 ORDER BY ".($config->realnames ? "name" : "username");
						break;
		case 'outbox':	$sql = "SELECT distinct b.id, b.".($config->realnames ? "name" : "username")." AS displayname FROM `#__users` AS b LEFT JOIN `#__uddeim` AS a ON a.toid=b.id WHERE a.fromid=".(int)$myself." AND a.totrashoutbox=0 ORDER BY ".($config->realnames ? "name" : "username");
						break;
		case 'archive':	$sql = "SELECT distinct b.id, b.".($config->realnames ? "name" : "username")." AS displayname FROM `#__users` AS b LEFT JOIN `#__uddeim` AS a ON a.fromid=b.id WHERE a.toid=".(int)$myself." AND a.totrash=0 AND a.`delayed`=0 AND a.archived=1 ORDER BY ".($config->realnames ? "name" : "username");
						break;
		default:		return Array();
						break;
	}
	$database->setQuery($sql);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

function uddeIMselectMessage($myself, $messageid, $config, $trashed=-1) {
	$database = uddeIMgetDatabase();
	$filter = "";
	$filter2 = "";
	if($trashed>=0) {
		$filter = " AND totrash=".(int)$trashed;
		$filter2 = " AND totrashoutbox=".(int)$trashed;
	}
	$sql = "SELECT * FROM `#__uddeim` WHERE id=".(int)$messageid." AND (toid=".(int)$myself." AND `delayed`=0".$filter." OR fromid=".(int)$myself.$filter2.")";
	$database->setQuery($sql);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

// The sender as the list shows it: system messages have their own name, guests are not in the users table.
// The tables can have different collations.
function uddeIMsenderSortSQL($config): string {
	$text = fn (string $column): string => "CONVERT(".$column." USING utf8mb4) COLLATE utf8mb4_unicode_ci";

	return "CASE WHEN a.systemflag<>0 THEN ".$text("a.systemmessage")
		." ELSE COALESCE(".$text($config->realnames ? "b.name" : "b.username").", ".$text("a.publicname").", '') END";
}

function uddeIMselectInbox($myself, $limitstart, $limit, $config, $filter_user=0, $filter_unread=0, $filter_flagged=0, $sort_mode=0, $search=null, $filter_kind=0) {
	$database = uddeIMgetDatabase();
//	$sql = "SELECT a.*, b.".($config->realnames ? "name" : "username")." AS fromname FROM `#__uddeim` AS a LEFT JOIN `#__users` AS b ON a.fromid=b.id WHERE a.toid=".(int)$myself." AND a.totrash=0 AND archived=0 ORDER BY datum DESC LIMIT ".(int)$limitstart.", ".(int)$limit;
// OPT
	$filter = "";
	if ($filter_user) $filter = " AND a.fromid=".(int)$filter_user;
	if ($filter_user==-1) $filter = " AND a.fromid=0";
	if ($filter_unread) $filter .= " AND a.toread=0";
	if ($filter_flagged) $filter .= " AND a.flagged<>0";
	$filter .= uddeIMkindFilterSQL((int)$filter_kind);
	if ($search) $filter .= $search->condition('inbox');
	$filter .= uddeIMnotExpired('a.');

	$sort = " ORDER BY datum";	// default
	switch($sort_mode) {
		case 0:
		case 1: $sort = " ORDER BY datum"; break;		// default
		case 2:
		case 3: $sort = " ORDER BY ".uddeIMsenderSortSQL($config); break;
	}
	if ($sort_mode % 2)
		$sort .= " ASC";		// 1= ASC
	else
		$sort .= " DESC";		// 0 = DESC
	$sort .= ($sort_mode % 2) ? ", a.id ASC" : ", a.id DESC";

//	if ($config->showlistattachment)
//		$sql = "SELECT a.*, b.".($config->realnames ? "name" : "username")." AS fromname, c.id AS attid FROM (#__uddeim AS a LEFT JOIN `#__users` AS b ON a.fromid=b.id) LEFT JOIN `#__uddeim_attachments` AS c ON a.id=c.mid WHERE a.toid=".(int)$myself." AND a.totrash=0 AND archived=0".$filter." GROUP BY a.id".$sort." LIMIT ".(int)$limitstart.", ".(int)$limit;
//	else
//		$sql = "SELECT a.*, b.".($config->realnames ? "name" : "username")." AS fromname, NULL AS attid FROM `#__uddeim` AS a LEFT JOIN `#__users` AS b ON a.fromid=b.id WHERE a.toid=".(int)$myself." AND a.totrash=0 AND archived=0".$filter.$sort." LIMIT ".(int)$limitstart.", ".(int)$limit;
	$sql = "SELECT a.*, b.".($config->realnames ? "name" : "username")." AS fromname FROM `#__uddeim` AS a LEFT JOIN `#__users` AS b ON a.fromid=b.id WHERE a.toid=".(int)$myself." AND a.totrash=0 AND archived=0 AND `a`.`delayed`=0".$filter.$sort." LIMIT ".(int)$limitstart.", ".(int)$limit;

	$database->setQuery($sql);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

function uddeIMselectInboxMessage($myself, $messageid, $config, $trashed=-1) {
	$database = uddeIMgetDatabase();
	$filter = "";
	if($trashed>=0)
		$filter = " AND a.totrash=".(int)$trashed;
	$sql = "SELECT a.*, b.".($config->realnames ? "name" : "username")." AS fromname FROM `#__uddeim` AS a LEFT JOIN `#__users` AS b ON a.fromid=b.id WHERE a.toid=".(int)$myself." AND `a`.`delayed`=0 AND a.id=".(int)$messageid.$filter;
	$database->setQuery($sql);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

function uddeIMselectArchive($myself, $limitstart, $limit, $config, $filter_user=0, $filter_unread=0, $filter_flagged=0, $sort_mode=0, $search=null) {
	$database = uddeIMgetDatabase();
//	$sql = "SELECT a.*, b.".($config->realnames ? "name" : "username")." AS fromname FROM `#__uddeim` AS a LEFT JOIN `#__users` AS b ON a.fromid=b.id WHERE a.totrash=0 AND archived=1 AND a.toid=".(int)$myself." ORDER BY datum DESC LIMIT ".(int)$limitstart.", ".(int)$limit;
// OPT
	$filter = "";
	if ($filter_user) $filter = " AND a.fromid=".(int)$filter_user;
	if ($filter_user==-1) $filter = " AND a.fromid=0";
	if ($filter_unread) $filter .= " AND a.toread=0";
	if ($filter_flagged) $filter .= " AND a.flagged<>0";
	if ($search) $filter .= $search->condition('archive');

	$sort = " ORDER BY datum";	// default
	switch($sort_mode) {
		case 0:
		case 1: $sort = " ORDER BY datum"; break;		// default
		case 2:
		case 3: $sort = " ORDER BY ".uddeIMsenderSortSQL($config); break;
	}
	if ($sort_mode % 2)
		$sort .= " ASC";		// 1= ASC
	else
		$sort .= " DESC";		// 0 = DESC
	$sort .= ($sort_mode % 2) ? ", a.id ASC" : ", a.id DESC";

//	if ($config->showlistattachment)
//		$sql = "SELECT a.*, b.".($config->realnames ? "name" : "username")." AS fromname, c.id AS attid FROM (#__uddeim AS a FORCE INDEX(datum) LEFT JOIN `#__users` AS b ON a.fromid=b.id) LEFT JOIN `#__uddeim_attachments` AS c ON a.id=c.mid WHERE a.toid=".(int)$myself." AND a.totrash=0 AND archived=1".$filter." GROUP BY a.id".$sort." LIMIT ".(int)$limitstart.", ".(int)$limit;
//	else
//		$sql = "SELECT a.*, b.".($config->realnames ? "name" : "username")." AS fromname, NULL AS attid FROM `#__uddeim` AS a FORCE INDEX(datum) LEFT JOIN `#__users` AS b ON a.fromid=b.id WHERE a.toid=".(int)$myself." AND a.totrash=0 AND archived=1".$filter.$sort." LIMIT ".(int)$limitstart.", ".(int)$limit;
	$sql = "SELECT a.*, b.".($config->realnames ? "name" : "username")." AS fromname FROM `#__uddeim` AS a LEFT JOIN `#__users` AS b ON a.fromid=b.id WHERE a.toid=".(int)$myself." AND a.totrash=0 AND archived=1 AND a.`delayed`=0".$filter.$sort." LIMIT ".(int)$limitstart.", ".(int)$limit;

	$database->setQuery($sql);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

function uddeIMselectArchiveMessage($myself, $messageid, $config) {
	$database = uddeIMgetDatabase();
	// does not test on " AND archived=1", but thats ok
	$sql = "SELECT a.*, b.".($config->realnames ? "name" : "username")." AS fromname FROM `#__uddeim` AS a LEFT JOIN `#__users` AS b ON a.fromid=b.id WHERE a.toid=".(int)$myself." AND a.`delayed`=0 AND a.id=".(int)$messageid;
	$database->setQuery($sql);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

function uddeIMselectOutbox($myself, $limitstart, $limit, $config, $filter_user=0, $filter_unread=0, $filter_flagged=0, $sort_mode=0, $search=null) {
	$database = uddeIMgetDatabase();
	// 1. Do not select messages which have been already trashed in the outbox ("totrashoutbox" must be 0)
	// 2. Do not show Systemmessages ("systemflag=1")
	// There are following special cases:
	//	"welcome messages" (toid==myself && fromid==toid && systemflag=1 => not shown)
	//	"general messages" (toid==myself && fromid==toid && systemflag=1 				-> systemmessage to myself
	//			       OR toid==myself && fromid<>toid && systemflag=1 => not shown)		-> systemmessage to others
	//	"copy2me" (toid=myself && fromid==toid && systemflag=2 => not shown)
	// FIXME?: copy2me �ndern => keine systemmessage mehr, sondern neues feld mit "original author"
	$filter = "";
	if ($filter_user) $filter = " AND a.toid=".(int)$filter_user;
	if ($filter_user==-1) $filter = " AND a.toid=0";
	if ($filter_unread) $filter .= " AND a.toread=0";
	if ($filter_flagged) $filter .= " AND a.flagged<>0";
	if ($search) $filter .= $search->condition('outbox');

	$sort = " ORDER BY toread ASC, datum";	// default
	switch($sort_mode) {
		case 0:
		case 1: $sort = " ORDER BY toread ASC, datum"; break;		// default
		case 2:
		case 3: $sort = " ORDER BY toread ASC, b.".($config->realnames ? "name" : "username"); break;
	}
	if ($sort_mode % 2)
		$sort .= " ASC";		// 1= ASC
	else
		$sort .= " DESC";		// 0 = DESC
	$sort .= ($sort_mode % 2) ? ", a.id ASC" : ", a.id DESC";		// messages of the same second keep their place on the pages

	$sql = "SELECT a.*, b.".($config->realnames ? "name" : "username")." AS toname FROM `#__uddeim` AS a LEFT JOIN `#__users` AS b ON a.toid=b.id WHERE a.fromid=".(int)$myself." AND a.totrashoutbox=0".$filter." AND a.systemflag=0".$sort." LIMIT ".(int)$limitstart.", ".(int)$limit;
	$database->setQuery($sql);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

function uddeIMselectOutboxMessage($myself, $messageid, $config, $trashed=-1) {
	$database = uddeIMgetDatabase();
	$filter = "";
	if($trashed>=0)
		$filter = " AND a.totrashoutbox=".(int)$trashed;
	$sql = "SELECT a.*, b.".($config->realnames ? "name" : "username")." AS toname FROM `#__uddeim` AS a LEFT JOIN `#__users` AS b ON a.toid=b.id WHERE a.fromid=".(int)$myself." AND a.id=".(int)$messageid.$filter;
	$database->setQuery($sql);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

function uddeIMselectOutboxMessageIfUnread($myself, $messageid, $config) {
	$database = uddeIMgetDatabase();
	$sql = "SELECT a.*, b.".($config->realnames ? "name" : "username")." AS toname FROM `#__uddeim` AS a LEFT JOIN `#__users` AS b ON a.toid=b.id WHERE a.toread=0 AND a.fromid=".(int)$myself." AND a.id=".(int)$messageid;
	$database->setQuery($sql);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

function uddeIMselectTrashcan($myself, $timeframe, $limitstart, $limit, $config) {
	$database = uddeIMgetDatabase();
	// copy2me messages have always "totrashoutbox"=1, so they would be always shown in the trashcan.
	// since copy2me messages have "fromid"="toid", I do filter these messages in the outbox part
	// I do also not show systemmsgs which have "fromid"<>"toid" but have "systemflag" set
	$sql = "SELECT a.*, ufrom.".($config->realnames ? "name" : "username")." AS fromname, 
						  uto.".($config->realnames ? "name" : "username")." AS toname
				FROM (SELECT id FROM `#__uddeim` WHERE totrashdate>=".(int)$timeframe." AND totrash=1 AND toid=".(int)$myself." AND `delayed`=0
					UNION ALL
					SELECT id FROM `#__uddeim` WHERE totrashdateoutbox>=".(int)$timeframe." AND totrashoutbox=1 AND fromid=".(int)$myself." AND toid<>".(int)$myself." AND systemflag=0) AS t
				INNER JOIN `#__uddeim` AS a ON a.id = t.id
				LEFT JOIN `#__users` AS ufrom ON a.fromid = ufrom.id
				LEFT JOIN `#__users` AS uto   ON a.toid   = uto.id
				ORDER BY a.id DESC LIMIT ".(int)$limitstart.", ".(int)$limit;
	$database->setQuery($sql);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

function uddeIMselectJSbuddies($myself, $config, $extrafilter="") {
	$database = uddeIMgetDatabase();
//	$sql = "SELECT DISTINCT(u.".($config->realnames ? "name" : "username").") AS displayname " .
//		   "FROM `#__community_connection` AS a INNER JOIN `#__users` AS u " .
//		   "ON a.connect_from=".(int)$myself." AND a.connect_to=u.id AND a.status=1";
	$sql = "SELECT DISTINCT ".uddeIMrecipientNameSQL("u", $config)." AS displayname, u.id " .
		   "FROM `#__community_connection` AS a INNER JOIN `#__users` AS u " .
		   "ON a.connect_to=u.id WHERE ".$extrafilter."a.status=1 AND a.connect_from=".(int)$myself;
//	if (class_exists('CFactory')) {
//		$friendsModel = CFactory::getModel('friends');
//		$friends = $friendsModel->getFriends($myself);
//	}
	$database->setQuery($sql);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

function uddeIMselectCBEbuddies($myself, $config, $extrafilter="") {
	$database = uddeIMgetDatabase();
	$sql="SELECT a.buddyid, a.userid, u.id, ".uddeIMrecipientNameSQL("u", $config)." AS displayname FROM `#__comprofiler_buddylist` AS a, `#__users` AS u WHERE ".$extrafilter."u.block=0 AND (((a.userid=".(int)$myself." AND u.id=a.buddyid) OR (a.buddyid=".(int)$myself." AND u.id=a.userid)) AND buddy='1') ORDER by u.".($config->realnames ? "name" : "username");
	$database->setQuery($sql);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

function uddeIMselectCBE2buddies($myself, $config, $extrafilter="") {
	$database = uddeIMgetDatabase();
	$sql="SELECT a.buddyid, a.userid, u.id, ".uddeIMrecipientNameSQL("u", $config)." AS displayname FROM `#__cbe_buddylist` AS a, `#__users` AS u WHERE ".$extrafilter."u.block=0 AND (((a.userid=".(int)$myself." AND u.id=a.buddyid) OR (a.buddyid=".(int)$myself." AND u.id=a.userid)) AND buddy='1') ORDER by u.".($config->realnames ? "name" : "username");
	$database->setQuery($sql);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

function uddeIMselectCBbuddies($myself, $config, $extrafilter="") {
	$value = Array();
	$database = uddeIMgetDatabase();
	$sql = "SELECT m.referenceid,m.memberid,".uddeIMrecipientNameSQL("u", $config)." as displayname, u.id FROM `#__comprofiler_members` AS m, `#__users` AS u "
		 . " WHERE ".$extrafilter."u.block=0 AND m.memberid=u.id AND m.accepted=1 AND m.pending=0 AND m.referenceid=".(int)$myself." ORDER BY u.".($config->realnames ? "name" : "username");
	$database->setQuery($sql);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

function uddeIMselectMessageReplies($currentid, $type, $myself) {
	$database = uddeIMgetDatabase();
	if ($type=='inbox')
		$sql="SELECT id,fromid,toid,replyid,cryptmode FROM `#__uddeim` WHERE toid=".  (int)$myself." AND replyid=".(int)$currentid." AND totrash=0 AND `delayed`=0 LIMIT 10";
	else
		$sql="SELECT id,fromid,toid,replyid,cryptmode FROM `#__uddeim` WHERE fromid=".(int)$myself." AND replyid=".(int)$currentid." AND (totrashoutbox=0 OR (totrash=0 AND fromid=toid)) LIMIT 10";

	$database->setQuery($sql);
	$value = $database->loadObjectList();
	if (!$value)
		$value = Array();
	return $value;
}

function uddeIMselectUserrecordFromUsername($username, $config) {
	$database = uddeIMgetDatabase();
	// $sql = "SELECT id, name, username, password, usertype, block FROM `#__users` WHERE username=". $database->Quote( $username );
	$sql = "SELECT id, name, username, password, block FROM `#__users` WHERE username=". $database->Quote( $username );
	$database->setQuery($sql);
	$values = $database->loadObjectList();
	if (!$values)
		$values = Array();
	$row = "";
	foreach($values as $value)
		$row = $value;
	return $row;
}
