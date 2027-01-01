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

class getInboxTab extends cbTabHandler {

	var $config;
	var $absolute_path;
	var $pathtoadmin;
	var $pathtouser;
	var $pathtosite;
	var $mosConfig_lang;
	var $mosConfig_offset;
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

		require_once($this->pathtoadmin."/admin.shared.php");

		if(file_exists( $this->pathtoadmin."/config.class.php"))
			include_once( $this->pathtoadmin."/config.class.php");
		try {
			$this->config = new uddeimconfigclass();
		} catch (\Throwable $e) {
			$this->_logFault($e);
			return;
		}

		$this->mosConfig_lang = uddeIMgetLang();
		$this->mosConfig_offset = uddeIMgetOffset();
		$this->myuserid = uddeIMgetUserID();
		$this->mygroupid = uddeIMgetGroupID();
	}

	function _evaluateUsername($fromname, $fromid, $publicname) {
		$back = NULL;
		if ($fromname==NULL && !$fromid) {
			if (!$publicname || $publicname==NULL)
				$back = _UDDEIM_PUBLICUSER;
			else
				$back = $publicname;
		} elseif ($fromname==NULL) {
			if (!$publicname || $publicname==NULL)			// maybe we have the original name still stored here
				$back = _UDDEIM_DELETEDUSER;
			else
				$back = $publicname;
		} else
			$back = $fromname;
		return $back;
	}

	function _getLanguageFile() {
		require_once( $this->pathtouser."/includes.php");
		require_once( $this->pathtouser."/includes.db.php");
		require_once( $this->pathtouser."/crypt.class.php");
		uddeIMloadLanguage($this->pathtoadmin, $this->config);
	}

	/** The pictures of the senders. An older uddeIM does not have this class: the list then shows the first letters of the names. */
	function _getPictures($items) {
		$class = \Uddeim\Component\Uddeim\Site\Service\Overview\Pictures::class;
		if (!class_exists($class))
			return array();
		$ids = array_values(array_unique(array_filter(array_map('intval', array_column($items, 'fromid')))));
		$source = new $class($this->config);
		$source->prepare($ids);
		$pictures = array();
		foreach ($ids as $id)
			$pictures[$id] = $source->get($id);
		return $pictures;
	}

	/** One message: picture, sender, date and the first words. $text is escaped already. */
	function _writeRow($url, $name, $text, $item, $hasfile, $picture) {
		$charset = $this->config->charset;
		$round   = "width:2.5rem;height:2.5rem;border-radius:50%;";
		if ($picture !== '')
			$avatar = "<img src=\"".htmlspecialchars($picture, ENT_QUOTES, $charset)."\" alt=\"\" loading=\"lazy\" style=\"".$round."object-fit:cover;flex:none;\">";
		else
			$avatar = "<span class=\"bg-secondary text-white d-flex align-items-center justify-content-center\" style=\"".$round."flex:none;\" aria-hidden=\"true\">"
				.htmlspecialchars(mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8'), ENT_QUOTES, $charset)."</span>";
		$name = htmlspecialchars($name, ENT_QUOTES, $charset);
		$name = $item->toread ? $name : "<strong>".$name."</strong> <span class=\"sr-only visually-hidden\">("._UDDEIM_STATUS_UNREAD.")</span>";
		// The dot has its place in every row, so that all dates end at the same point.
		$dot  = "<span".($item->toread ? "" : " class=\"bg-primary uddeim-cb-new\" title=\""._UDDEIM_STATUS_UNREAD."\"")." style=\"flex:none;align-self:center;width:.5rem;height:.5rem;border-radius:50%;\"></span>";
		$file = $hasfile ? "<span class=\"fa fas fa-paperclip\" title=\""._UDDEIM_ATTACHMENT."\" aria-hidden=\"true\"></span><span class=\"sr-only visually-hidden\">"._UDDEIM_ATTACHMENT."</span> " : "";
		// A date with a year needs no time. The full date is in the title.
		$full = uddeDate($item->datum, $this->config);
		$date = preg_replace('~(\b(?:19|20)\d{2}\b),?\s+\d{1,2}[:.]\d{2}(?:\s*[ap]m)?$~i', '$1', $full) ?? $full;

		// Long names and texts are cut, so every row has the same height and the date is always on the first line.
		return "<a class=\"list-group-item list-group-item-action d-flex px-2\" style=\"gap:.75rem;\" href=\"".$url."\">".$avatar
			."<span style=\"flex:1;min-width:0;\">"
			."<span class=\"d-flex align-items-baseline\" style=\"gap:.75rem;\"><span class=\"text-truncate\" style=\"flex:1;min-width:0;\">".$name."</span><small class=\"text-muted\" style=\"flex:none;white-space:nowrap;\" title=\"".$full."\">".$file.$date."</small></span>"
			."<span class=\"d-block text-truncate".($item->toread ? " text-muted" : "")."\">".$text."</span></span>".$dot."</a>\n";
	}

	/** A fault in uddeIM must not replace the whole profile by an error page. The reason is in the log of Joomla. */
	function _logFault(\Throwable $e) {
		if (JDEBUG)
			throw $e;
		if (class_exists(\Uddeim\Component\Uddeim\Site\Service\Fault::class))
			\Uddeim\Component\Uddeim\Site\Service\Fault::log($e, 'cb_inbox');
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
			return null;
		}
	}

	function _displayTab($tab,$user,$ui) {
		global $_CB_database;

		if (!$this->config)		// uddeIM is not installed
			return null;

		$myself = $this->myuserid;
		if ($myself != $user->id)
			return null;

		$this->_getLanguageFile();

		// Banned or locked: no messages, as in uddeIM itself. An older uddeIM does not have this function.
		$notice = function_exists('uddeIMcheckMailboxAccess') ? uddeIMcheckMailboxAccess((int)$myself, $this->config) : null;
		if ($notice !== null)
			return "<div class=\"uddeim-module-head\">".$notice."</div>";

		$item_id = (int)uddeIMgetItemid($this->config);

		$params = $this->params;
		$return="";

		if($tab->description != null)
			$return .= "\t\t<div class=\"tab_Description\">".$this->_unHtmlspecialchars($this->_getLangDefinition($tab->description))."</div>\n";

		$params = $this->params;
        $entriesNumber	= (int) $params->get('entriesNumber', '10');
		if ($entriesNumber < 1)		// empty or not a number
			$entriesNumber = 10;
		$pagingEnabled	= $params->get('pagingEnabled', 0);

		$pagingParams = $this->_getPaging(array(),array("entries_"));

		// Leave out expired system messages, as in the inbox. An older uddeIM does not have this function.
		$notexpired = function_exists('uddeIMnotExpired') ? uddeIMnotExpired('a.') : '';

		if ($pagingEnabled) {
			$sql = "SELECT count(a.id) FROM `#__uddeim` AS a LEFT JOIN `#__users` AS b ON a.fromid=b.id WHERE a.toid=".(int)$myself." AND a.totrash=0 AND a.archived=0 AND a.`delayed`=0".$notexpired;
			$_CB_database->setQuery($sql);
			$total=$_CB_database->loadResult();
            if (!is_numeric($total))
				$total = 0;

            if ($pagingParams["entries_limitstart"] === null)
				$pagingParams["entries_limitstart"] = 0;
            if ($entriesNumber > $total)
				$pagingParams["entries_limitstart"] = 0;
        } else {
            $pagingParams["entries_limitstart"] = 0;
        }

		$sql = "SELECT a.*, b.".($this->config->realnames ? "name" : "username")." AS fromname FROM `#__uddeim` AS a LEFT JOIN `#__users` AS b ON a.fromid=b.id WHERE a.toid=".(int)$myself." AND a.totrash=0 AND a.archived=0 AND a.`delayed`=0".$notexpired." ORDER BY datum DESC, a.id DESC LIMIT ".($pagingParams["entries_limitstart"]?$pagingParams["entries_limitstart"]:"0").",".$entriesNumber;
		$_CB_database->setQuery($sql);
		$items=$_CB_database->loadObjectList();

		if(count($items) > 0) {
			if ($pagingEnabled) {
				$title = _UDDEIM_PLUG_INBOXENTRIES.$entriesNumber;
			} else { 
				$title = _UDDEIM_PLUG_LAST.$entriesNumber._UDDEIM_PLUG_ENTRIES;
			}

			$return .= "<p class=\"text-muted\">".$title."</p>";
			$return .= "<div class=\"list-group list-group-flush\">";
			$pictures = $this->_getPictures($items);
            foreach($items as $item) {

				$hasfile = false;
				if ($this->config->showlistattachment) {
					$sql="SELECT COUNT(id) FROM `#__uddeim_attachments` WHERE mid=".(int)$item->id;
					$_CB_database->setQuery($sql);
					$hasfile = (int)$_CB_database->loadResult() > 0;
				}
	
				$fromname = $this->_evaluateUsername($item->fromname, $item->fromid, $item->publicname);

				if($item->systemmessage)
					$fromname = $item->systemmessage;

				if ($item->cryptmode==2 || $item->cryptmode==4)
					$pms_show = uddeIMsefRelToAbs("index.php?option=com_uddeim&Itemid=".$item_id."&task=showpass&messageid=".$item->id);
				else
					$pms_show = uddeIMsefRelToAbs("index.php?option=com_uddeim&Itemid=".$item_id."&task=show&messageid=".$item->id);
                
				$cm = uddeIMgetMessage($item->message, "", $item->cryptmode, $item->crypthash, $this->config->cryptkey);
				$cm = stripslashes($cm);
				if($item->systemmessage || $this->config->allowbb) {					
					require_once ($this->absolute_path."/components/com_uddeim/bbparser.php");
					$cm = uddeIMbbcode_strip($cm);
				}
				$cm = uddeIMteaser($cm, $this->config->firstwordsinbox, $this->config->quotedivider, $this->config->languagecharset);
				$cm = htmlspecialchars($cm, ENT_QUOTES, $this->config->charset);
				$cm = str_replace("&amp;#", "&#", $cm); 

				$return .= $this->_writeRow($pms_show, $fromname, $cm, $item, $hasfile, $item->systemmessage ? '' : ($pictures[(int)$item->fromid] ?? ''));
			}
			$return .= "</div>";

            if ($pagingEnabled && ($entriesNumber < $total)) {
                $return .= "<div class='mt-3 text-center'>"
                .$this->_writePaging($pagingParams,"entries_",$entriesNumber,$total)
                ."</div>";
            }
        } else {
			$return .= "<p class=\"text-muted\">"._UDDEIM_PLUG_EMPTYINBOX."</p>";
        }
		return $return;
    }

	function _unHtmlspecialchars( $text ) {
		return str_replace( array( "&amp;", "&quot;", "&#039;", "&lt;", "&gt;" ), array( "&", "\"", "'", "<", ">" ), $text );
	}
	function _getLangDefinition($text) {
		// check for '::' as a workaround of bug #42770 in PHP 5.2.4 with optimizers:
		if ( ( strpos( $text, '::' ) === false ) && defined( $text ) ) {
			$returnText		=	constant( $text ); 
		} else {
			$returnText		=	$text;
		}
		return $returnText;
	}
}
