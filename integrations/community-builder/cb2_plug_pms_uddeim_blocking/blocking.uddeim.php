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

use Joomla\CMS\Session\Session;

class getUddeIMblockingTab extends cbTabHandler {

	var $config;
	var $absolute_path;
	var $pathtoadmin;
	var $pathtouser;
	var $pathtosite;
	var $mosConfig_lang;
	var $myuserid;
	var $mygroupid;

	function __construct() {
		$this->cbTabHandler();
		if (!file_exists(JPATH_SITE.'/components/com_uddeim/uddeim.php') || !\Joomla\CMS\Component\ComponentHelper::isEnabled('com_uddeim'))
			return;
		require_once(JPATH_SITE.'/components/com_uddeim/uddeimlib50.php');

		$this->absolute_path = uddeIMgetPath('absolute_path');
		$this->pathtoadmin   = uddeIMgetPath('absolute_path')."/administrator/components/com_uddeim";
		$this->pathtouser    = uddeIMgetPath('absolute_path')."/components/com_uddeim";
		$this->pathtosite    = uddeIMgetPath('live_site');

		if (file_exists( $this->pathtoadmin."/config.class.php" ))
			include_once( $this->pathtoadmin."/config.class.php" );
		if (file_exists( $this->pathtouser."/includes.db.php" ))
			include_once( $this->pathtouser."/includes.db.php" );
		if (file_exists( $this->pathtouser."/getpiclink.php" ))
			include_once( $this->pathtouser."/getpiclink.php" );
		try {
			$this->config = new uddeimconfigclass();
		} catch (\Throwable $e) {
			$this->_logFault($e);
			return;
		}

		$this->mosConfig_lang = uddeIMgetLang();
		$this->myuserid = uddeIMgetUserID();
		$this->mygroupid = uddeIMgetGroupID();
	}

	/** A fault in uddeIM must not replace the whole profile by an error page. The reason is in the log of Joomla. */
	function _logFault(\Throwable $e) {
		if (JDEBUG)
			throw $e;
		if (class_exists(\Uddeim\Component\Uddeim\Site\Service\Fault::class))
			\Uddeim\Component\Uddeim\Site\Service\Fault::log($e, 'cb_blocking');
	}

	/** The buttons and fields in the style of uddeIM. An older uddeIM does not have this file: the style of Community Builder stays. */
	function _wrap($html) {
		\Joomla\CMS\Factory::getApplication()->getDocument()->getWebAssetManager()
			->registerAndUseStyle('com_uddeim.community-builder', 'com_uddeim/community-builder.css', array('version' => 'auto'));
		return '<div class="uddeim-cb">'.$html.'</div>';
	}

	function getDisplayTab($tab,$user,$ui) {
		$level = ob_get_level();
		try {
			$html = $this->_displayTab($tab, $user, $ui);
			return $html ? $this->_wrap($html) : $html;
		} catch (\Throwable $e) {
			while (ob_get_level() > $level)
				ob_end_clean();
			$this->_logFault($e);
			if (uddeIMmosGetParam($_GET, 'action', '') && defined('_UDDEIM_CHANGE_NOTSAVED'))
				return '<div class="alert alert-warning" role="alert">'._UDDEIM_CHANGE_NOTSAVED.'</div>';
			return null;
		}
	}

	function _displayTab($tab,$user,$ui) {
		global $_CB_database;

		if (!$this->config)		// uddeIM is not installed
			return null;

		if (!$this->config->blocksystem)
			return null;

		if (!$this->myuserid)
			return null;

		$params = $this->params;
		$is_enabled = (int)$params->get('uddeIMblockingPlugEnabled', "1");

		$this->_getLanguageFile();

		$action  = uddeIMmosGetParam ($_GET, 'action', '');
		$blocker = (int)uddeIMmosGetParam ($_REQUEST, 'blocker', 0);
		$blocked = (int)uddeIMmosGetParam ($_REQUEST, 'blocked', 0);

		if ($is_enabled) {

			// changes need the form token, as in the component
			if ($action && !Session::checkToken('get'))
				$action = '';
			$token = "&".Session::getFormToken()."=1";

			if ($action == "delete") {
				if ($blocked && $blocker && $blocker==$this->myuserid) {
					$sql = "DELETE FROM `#__uddeim_blocks` WHERE blocked=".$blocked." AND blocker=".$blocker;
					$_CB_database->setQuery( $sql );
					if (!$_CB_database->query())
						return '<div class="alert alert-warning" role="alert">'._UDDEIM_CHANGE_NOTSAVED.'</div>';
					$ret = '<h3 class="h5">'._UDDEIM_CBPLUG_BLOCKINGCFG.'</h3>';
					$ret .= '<div class="alert alert-success" role="status">'._UDDEIM_CBPLUG_NOWUNBLOCKED.'</div>';
					$ret .= "<a class='btn btn-secondary' href='".uddeIMsefRelToAbs("index.php?option=com_comprofiler&task=userProfile&user=".$user->id."&tab=getUddeIMblockingTab")."'>".trim(_UDDEIM_CBPLUG_CONT, '[]')."</a>";
					return $ret;
				}
			} elseif ($action == "add") {
				if ($blocked && $blocker && $blocker==$this->myuserid && $blocked!=$blocker) {
					if ($this->_isAdmin($blocked))
						return '<div class="alert alert-warning" role="alert">'._UDDEIM_CANTBLOCKADMINS.'</div>';
					$_CB_database->setQuery("SELECT count(id) FROM `#__uddeim_blocks` WHERE blocker=".$blocker." AND blocked=".$blocked);
					$exists = (int)$_CB_database->loadResult();
					if (!$exists) {
						$sql = "INSERT INTO `#__uddeim_blocks` (blocker, blocked) VALUES (".$blocker.", ".$blocked.")";
						$_CB_database->setQuery( $sql );
						if (!$_CB_database->query())
							return '<div class="alert alert-warning" role="alert">'._UDDEIM_CHANGE_NOTSAVED.'</div>';
					}
					$ret = '<h3 class="h5">'._UDDEIM_CBPLUG_BLOCKINGCFG.'</h3>';
					$ret .= '<div class="alert alert-success" role="status">'._UDDEIM_CBPLUG_NOWBLOCKED.'</div>';
					$ret .= "<a class='btn btn-secondary' href='".uddeIMsefRelToAbs("index.php?option=com_comprofiler&task=userProfile&user=".$user->id."&tab=getUddeIMblockingTab")."'>".trim(_UDDEIM_CBPLUG_CONT, '[]')."</a>";
					return $ret;
				}
			} else {

				if ($user->id!=$this->myuserid) {
                     
					$_CB_database->setQuery("SELECT count(id) FROM `#__uddeim_blocks` WHERE blocker=".(int)$this->myuserid." AND blocked=".(int)$user->id);
					$is_blocked = (int)$_CB_database->loadResult();

					if ($is_blocked) {
						// $ret = '<form action="index.php?option=com_comprofiler&task=userProfile&user='.$user->id.'&tab=getUddeIMblockingTab&action=none" method="post">';
						$ret = '<h3 class="h5">'._UDDEIM_CBPLUG_BLOCKINGCFG.'</h3>';
						$ret .= "<p>"._UDDEIM_CBPLUG_BLOCKED."</p><a class='btn btn-secondary' href='".uddeIMsefRelToAbs("index.php?option=com_comprofiler&task=userProfile&user=".$user->id."&tab=getUddeIMblockingTab&blocker=".$this->myuserid."&blocked=".$user->id."&action=delete".$token)."'>"._UDDEIM_CBPLUG_DOUNBLOCK."</a>";
						return $ret;
					} elseif ($this->_isAdmin($user->id)) {
						return null;
					} else {
						// $ret = '<form action="index.php?option=com_comprofiler&task=userProfile&user='.$user->id.'&tab=getUddeIMblockingTab&action=none" method="post">';
						$ret = '<h3 class="h5">'._UDDEIM_CBPLUG_BLOCKINGCFG.'</h3>';
						$ret .= "<p>"._UDDEIM_CBPLUG_UNBLOCKED."</p><a class='btn btn-secondary' href='".uddeIMsefRelToAbs("index.php?option=com_comprofiler&task=userProfile&user=".$user->id."&tab=getUddeIMblockingTab&blocker=".$this->myuserid."&blocked=".$user->id."&action=add".$token)."'>"._UDDEIM_CBPLUG_DOBLOCK."</a>";
						return $ret;
					}

				} else {
						$blockedusers = uddeIMselectBlockerBlockedList($this->myuserid, $this->config);
						$howmanyblocks=count($blockedusers);
						// $ret = '<form action="index.php?option=com_comprofiler&task=userProfile&user='.$user->id.'&tab=getUddeIMblockingTab&action=none" method="post">';
						$ret = '<h3 class="h5">'._UDDEIM_CBPLUG_BLOCKINGCFG.'</h3>';
						if ($howmanyblocks) {
							$ret .= "<p>"._UDDEIM_BLOCKS_EXP."</p>\n";
							$ret .= "<p>"._UDDEIM_YOUBLOCKED_PRE.$howmanyblocks._UDDEIM_YOUBLOCKED_POST."</p>\n";
							$ret .= "<ul class='list-group list-group-flush'>";
							foreach($blockedusers as $blockeduser) {
								$ret .= "<li class='list-group-item d-flex flex-wrap align-items-center justify-content-between px-2' style='gap:.5rem;'><span>";
								if ($blockeduser->displayname)
									$ret .= uddeIMgetLinkOnly($blockeduser->blocked, "<b>".htmlspecialchars($blockeduser->displayname, ENT_QUOTES, $this->config->charset)."</b>", $this->config);
								else
									$ret .= _UDDEADM_NONEORUNKNOWN;
								$ret .= "</span>";
								$ret .= "<a class='btn btn-secondary' href='".uddeIMsefRelToAbs("index.php?option=com_comprofiler&task=userProfile&user=".$user->id."&tab=getUddeIMblockingTab&blocker=".$blockeduser->blocker."&blocked=".$blockeduser->blocked."&action=delete".$token)."'>".ucfirst(trim(_UDDEIM_CBPLUG_UNBLOCKNOW, '[]'))."</a></li>";
							}
							$ret .= "</ul>";
						} else {
							$ret .= "<p>"._UDDEIM_NOBODYBLOCKED."</p>\n";
						}

						return $ret;
				}
			}
		}
		return null;
	}

	/** Administrators cannot be blocked, as in the component. */
	function _isAdmin($userid) {
		$gid = uddeIMgetGID((int)$userid);
		return uddeIMisAdmin($gid) || uddeIMisAdmin2($gid, $this->config);
	}

	function _getLanguageFile() {
		require_once($this->pathtoadmin.'/admin.shared.php');
		uddeIMloadLanguage($this->pathtoadmin, $this->config);
	}
}
