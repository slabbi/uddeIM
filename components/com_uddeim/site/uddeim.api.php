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

// v6: 	function sendNewSysMessage($fromid, $recipients, $message, $systemmsg=0, $validfor=0, $sendnotification=0, $forceembedded=0, $onerecipient=0)
//			new parameter "$onerecipient", used when $recipients=="one" 
// v7:	canSendMessage, sendUserMessage, canReadMessages, getMessage, getMessages, getConversation, getMessageHtml, markAsRead,
//			getLinkToMessage, getLinkToCompose, getQuickMessageAttributes, sendNotice, sendNotices
//			sendNewMessage() returns 0 when the recipient does not exist, appendAttachment() returns true or false

use Uddeim\Component\Uddeim\Administrator\Helper\GroupRules;

require_once(JPATH_SITE.'/components/com_uddeim/uddeimlib50.php');
require_once( uddeIMgetPath('admin')."/config.class.php" );
require_once( uddeIMgetPath('admin')."/admin.shared.php" );
require_once( uddeIMgetPath('user') ."/includes.php" );
require_once( uddeIMgetPath('user') ."/includes.db.php" );
require_once( uddeIMgetPath('user') ."/crypt.class.php" );
require_once( uddeIMgetPath('user') ."/bbparser.php" );
require_once( uddeIMgetPath('user') ."/attachment.php" );			// https://github.com/slabbi/uddeIM/issues/133 Issue 2

class uddeIMAPI {
  
	var $config;
	var $absolute_path;
	var $pathtoadmin;
	var $pathtouser;
	var $pathtosite;
	private $quickmessage = null;		// may the current user use the short form?

	function __construct() {
		$this->config 		 = new uddeimconfigclass();
		$this->absolute_path = uddeIMgetPath('absolute_path');
		$this->pathtoadmin   = uddeIMgetPath('admin');
		$this->pathtouser    = uddeIMgetPath('user');
		$this->pathtosite    = uddeIMgetPath('live_site');
		uddeIMcheckConfig($this->pathtouser, $this->pathtoadmin, $this->config);
		uddeIMloadLanguage($this->pathtoadmin, $this->config);
	}

	function version() {
		return 7;
	}

	function mainVersion() {
		$temp = uddeIMgetVersionArray();
		return $temp;		
	}

	function registerHook($event, $callback) {
		if (is_callable('uddeIMregisterHook')) {
			return uddeIMregisterHook($event, $callback);
		}
		return false;
	}

	function getLinkToBox($box, $sef=0) {
		$Itemid = uddeIMgetItemid($this->config);
		switch($box) {
			case 'inbox':
				$link = "index.php?option=com_uddeim&task=inbox".($Itemid ? "&Itemid=".$Itemid : "");
				break;
			case 'inboxall':
				// Also the notices of the forum, when the inbox opens without them.
				$link = "index.php?option=com_uddeim&task=inbox".uddeIMmailboxListQuery(['filter_kind' => 0]).($Itemid ? "&Itemid=".$Itemid : "");
				break;
			case 'outbox':
				$link = "index.php?option=com_uddeim&task=outbox".($Itemid ? "&Itemid=".$Itemid : "");
				break;
			case 'archive':
				$link = "index.php?option=com_uddeim&task=archive".($Itemid ? "&Itemid=".$Itemid : "");
				break;
			case 'trashcan':
				$link = "index.php?option=com_uddeim&task=trashcan".($Itemid ? "&Itemid=".$Itemid : "");
				break;
			case 'settings':
				$link = "index.php?option=com_uddeim&task=settings".($Itemid ? "&Itemid=".$Itemid : "");
				break;
			case 'compose':
				$link = "index.php?option=com_uddeim&task=new".($Itemid ? "&Itemid=".$Itemid : "");
				break;
			case 'contacts':
				$link = "index.php?option=com_uddeim&task=showlists".($Itemid ? "&Itemid=".$Itemid : "");
				break;
			default:
				$link = "index.php?option=com_uddeim&task=inbox".($Itemid ? "&Itemid=".$Itemid : "");
				break;
		}
		return $this->siteLink($link, $sef);
	}

	// Link to a message in the inbox of the recipient. Password protected messages open the password page.
	function getLinkToMessage($messageid, $sef=0) {
		$database = uddeIMgetDatabase();
		$database->setQuery("SELECT cryptmode FROM `#__uddeim` WHERE id=".(int)$messageid);
		return $this->messageLink($messageid, (int)$database->loadResult(), $sef);
	}

	private function messageLink($messageid, int $cryptmode, $sef) {
		$task = in_array($cryptmode, [2, 4], true) ? "showpass" : "show";
		$Itemid = uddeIMgetItemid($this->config);
		return $this->siteLink("index.php?option=com_uddeim&task=".$task."&messageid=".(int)$messageid.($Itemid ? "&Itemid=".$Itemid : ""), $sef);
	}

	// Link to the form for a new message to this user.
	function getLinkToCompose($toid, $sef=0) {
		$Itemid = uddeIMgetItemid($this->config);
		return $this->siteLink("index.php?option=com_uddeim&task=new&recip=".(int)$toid.($Itemid ? "&Itemid=".$Itemid : ""), $sef);
	}

	// Attributes for a link to the form for a new message, so that a click opens a short form on the same page.
	// $display: 'window' = in a window above the page, 'inline' = in the page, below the link.
	// The result is empty when the user has to use the normal form: guests, users who have to solve a CAPTCHA,
	// and users who may not write now (uddeIM tells them why). The link then works as a normal link.
	function getQuickMessageAttributes($toid, $display='window') {
		$app = \Joomla\CMS\Factory::getApplication();
		$document = $app->isClient('site') ? $app->getDocument() : null;
		$fromid = (int)$app->getIdentity()?->id;
		$toid = (int)$toid;
		if (!$fromid || $toid <= 0 || $toid === $fromid || !($document instanceof \Joomla\CMS\Document\HtmlDocument))
			return '';

		if ($this->quickmessage === null) {
			$this->quickmessage = !uddeIMneedsCAPTCHA(uddeIMgetGID($fromid), $this->config) && $this->whyNotWrite($fromid) === '';
			if ($this->quickmessage) {
				$assets = $document->getWebAssetManager();
				$assets->getRegistry()->addExtensionRegistryFile('com_uddeim');
				$assets->useScript('com_uddeim.quick-message')->useStyle('com_uddeim.quick-message');
				$emoji = (int)($this->config->allowemoji ?? 0) === 1;
				if ($emoji) {
					require_once($this->pathtouser."/emoji-picker.php");
					UddeimEmojiPicker::load();
				}
				$document->addScriptOptions('com_uddeim.quickMessage', [
					'url'       => \Joomla\CMS\Router\Route::_('index.php?option=com_uddeim&task=quickmessage.send&format=json', false),
					'emoji'     => $emoji ? \Joomla\CMS\Router\Route::_('index.php?option=com_uddeim&task=quickmessage.emoji&format=raw', false) : '',
					'maxlength' => (int)$this->config->maxlength,
					'title'     => _UDDEIM_QUICK_TITLE,
					'note'      => _UDDEIM_QUICK_NOTE,
					'message'   => _UDDEIM_MESSAGE,
					'send'      => _UDDEIM_SUBMIT,
					'full'      => _UDDEIM_QUICK_FULLFORM,
					'about'     => _UDDEIM_QUICK_ABOUT,
					'quote'     => _UDDEIM_QUICK_QUOTE,
					'maxquote'  => \Uddeim\Component\Uddeim\Site\Service\MessageReference::MAX_QUOTE,
					'close'     => \Joomla\CMS\Language\Text::_('JCLOSE'),
					'error'     => _UDDEIM_QUICK_ERROR,
				]);
			}
		}
		if (!$this->quickmessage)
			return '';
		static $names = [];
		$name = $names[$toid] ??= (string)uddeIMgetNameFromID($toid, $this->config);
		return ' data-uddeim-quick="'.$toid.'" data-uddeim-quick-display="'.($display === 'inline' ? 'inline' : 'window').'"'.
			' data-uddeim-quick-name="'.htmlspecialchars($name, ENT_QUOTES, 'UTF-8').'"';
	}

	// $sef: 0 = internal Joomla link, 1 = full address for HTML, 2 = full address for redirects and e-mails.
	// The address always points to the site, also in the administrator and on the command line.
	private function siteLink($link, $sef) {
		if (!$sef)
			return $link;
		return \Joomla\CMS\Router\Route::link('site', $link, $sef != 2, \Joomla\CMS\Router\Route::TLS_IGNORE, true);
	}

	function isInboxLimitReached($userid) {
		if($this->config->inboxlimit) {
			$total = uddeIMgetLimitCount($userid, $this->config);
			$gid=uddeIMgetGID((int)$userid);
			if($total>$this->config->maxarchive && !uddeIMisAdmin($gid) && !uddeIMisAdmin2($gid, $this->config)) {
				return true;
			}
		}
		return false;
	}

	// $fromid: count only messages from this user
	function getInboxUnreadMessages($userid, $fromid=0) {
		return uddeIMgetInboxCount($userid, (int)$fromid, true);
	}

	function getInboxTotalMessages($userid) {
		return uddeIMgetInboxCount($userid);
	}

	function getItemid() {
		return uddeIMgetItemid($this->config);
	}
	
	function getConfiguration() {
		return $this->config;
	}

	// May this user write to the other user? The rules are those of the uddeIM form. $reason tells why not:
	// 'sender'    the sender does not exist or is disabled
	// 'locked'    the sender may not use uddeIM
	// 'newmember' the sender has to wait after registration
	// 'full'      the mailbox of the sender is full
	// 'recipient' the recipient does not exist or is disabled
	// 'self'      sender and recipient are the same user
	// 'banned'    the recipient is banned in Community Builder
	// 'blocked'   the recipient blocks the sender. Only tell the sender if the setting "blockalert" is on.
	// 'group'     the sender may not write to the group of the recipient
	// 'daylimit'  the sender has sent the maximum number of messages for today
	function canSendMessage($fromid, $toid, &$reason=null) {
		$reason = $this->whyNotSend((int)$fromid, (int)$toid);
		return $reason === '';
	}

	// Is there any point in a link to write to this user? For the reasons that have to do with the sender, the form tells the
	// user why. Only for pages with many links: the answers stay the same for the whole page. To send, use canSendMessage().
	function canShowMessageLink($fromid, $toid): bool {
		static $senders = [], $answers = [];
		$fromid = (int)$fromid;
		$toid = (int)$toid;
		$senders[$fromid] ??= $this->whyNotWrite($fromid);
		return $senders[$fromid] !== ''
			|| ($answers[$fromid][$toid] ??= !in_array($this->whyNotSendTo($fromid, $toid), ['banned', 'group'], true));
	}

	// Why the sender may not write to anybody, or an empty string.
	private function whyNotWrite(int $fromid): string {
		if (!uddeIMgetUserExists($fromid) || uddeIMgetUserBlock($fromid))
			return 'sender';

		$gid = uddeIMgetGID($fromid);
		if (uddeIMisKeptOut($fromid, $this->config))
			return 'locked';
		if (uddeIMgetWaitingDays($fromid, $gid, $this->config)>0)
			return 'newmember';
		if ($this->isInboxLimitReached($fromid))
			return 'full';
		if ((new GroupRules($this->config, $fromid, $gid))->check())
			return 'daylimit';
		return '';
	}

	private function whyNotSend(int $fromid, int $toid, int $replyid = 0): string {
		return $this->whyNotWrite($fromid) ?: $this->whyNotSendTo($fromid, $toid, $replyid);
	}

	// Why the sender may not write to this user, when he may write to others.
	private function whyNotSendTo(int $fromid, int $toid, int $replyid = 0): string {
		$gid = uddeIMgetGID($fromid);
		$isadmin = uddeIMisAdmin($gid) || uddeIMisAdmin2($gid, $this->config);
		$isregistered = uddeIMisReggedOnly($gid, $this->config);

		if (!uddeIMgetUserExists($toid) || uddeIMgetUserBlock($toid))
			return 'recipient';
		if ($fromid === $toid)
			return 'self';
		if (!$isadmin && uddeIMisBanned($toid, $this->config))
			return 'banned';
		$blocked = $this->config->blocksystem && uddeIMcheckBlockerBlocked($toid, $fromid);
		if ($blocked && $this->config->blockalert)
			return 'blocked';
		if ($isregistered && uddeIMisRecipientBlockedReg($fromid, $toid, $this->config, $replyid))
			return 'group';
		// The sender must not notice this block, so every other reason comes first.
		return $blocked ? 'blocked' : '';
	}

	// Send a message as if the user wrote it in uddeIM. Returns the ID of the message, or 0 when it was refused.
	// $replyid: ID of the message that this one answers.
	// $reason:  see canSendMessage(), and also
	// 'empty'     there is no text
	// 'toosoon'   the pause between two messages is not over
	// 'badword'   the text contains a word of the badwords list
	// 'reply'     the message to answer is not between these users or does not allow an answer
	// $sendnotification: 0 = no e-mail notification for this message
	// $checkdelay:       0 = do not check the pause between two messages. Only for the second and later recipients
	//                    of one message: the form also checks the pause once, however many recipients there are.
	// $origin: short name of the extension where the user wrote the message, see onUddeimGetOrigin in DEVELOPER/API.md.
	// $quote:  words of the page of $reference that the user selected. uddeIM leaves out what is not on that page.
	function sendUserMessage($fromid, $toid, $message, $replyid=0, &$reason=null, $sendnotification=1, $checkdelay=1, $reference='', $origin='', $quote='') {
		$fromid = (int)$fromid;
		$toid = (int)$toid;
		$replyid = (int)$replyid;

		$reason = $this->whyNotSend($fromid, $toid, $replyid);
		// A block that the sender must not notice: the checks below give the same answer as for other recipients.
		$hiddenblock = $reason === 'blocked' && !$this->config->blockalert;
		if ($hiddenblock)
			$reason = '';
		if ($reason !== '')
			return 0;

		if (!uddeIMexistsEMN($fromid))
			uddeIMinsertEMNdefaults($fromid, $this->config);

		$message = trim(uddeIMstripTags($message));
		$lastsent = uddeIMgetEMNlastsent($fromid);
		if ($message === '')
			$reason = 'empty';
		elseif ($checkdelay && $this->config->timedelay>0 && $lastsent && uddeIMisReggedOnly(uddeIMgetGID($fromid), $this->config)
			&& uddetime($this->config->timezone) - $lastsent <= $this->config->timedelay)
			$reason = 'toosoon';
		elseif (!$this->config->badwordshold && uddeIMreplaceBadwords($message, $this->config) !== $message)
			$reason = 'badword';
		elseif ($replyid && !$this->canReply($fromid, $toid, $replyid))
			$reason = 'reply';
		elseif ((new GroupRules($this->config, $fromid))->add())
			$reason = 'daylimit';
		if ($reason !== '')
			return 0;

		if ($hiddenblock) {
			$reason = 'blocked';
			uddeIMupdateEMNlastsent($fromid, uddetime($this->config->timezone));
			return 0;
		}

		$about = $reference === '' ? null : \Uddeim\Component\Uddeim\Site\Service\MessageReference::find(\Joomla\CMS\Factory::getApplication(), (string)$reference, (string)$quote);
		$heading = $about ? $about->toText($this->config) : '';
		$config = $this->storageConfig($heading.$message, $toid);
		$savemessage = uddeIMprepareMessage($heading, $config).uddeIMprepareMessage($message, $config, !$config->allowbb, (int)$config->maxlength);
		// 1 = held, the autoresponder answers after the approval
		$signals = \Uddeim\Component\Uddeim\Administrator\Helper\MessageFilter::check($message, $fromid, [$toid], $this->config);
		$held = uddeIMgetEMNmoderated($fromid) || $signals ? 1 : 0;
		return $this->storeMessage($config, $fromid, $toid, $savemessage, $sendnotification ? 1 : 0, 1, $held, $replyid, true, $signals, preg_match('/\A[a-z][a-z0-9_]{0,29}\z/', (string)$origin) ? $origin : null);
	}

	private function canReply(int $fromid, int $toid, int $replyid): bool {
		$original = $this->loadMessages("a.id=".$replyid." AND a.delayed=0 AND a.systemflag=0 AND a.disablereply=0 AND (".
			"(a.toid=".$fromid." AND a.fromid=".$toid." AND a.totrash=0) OR (a.fromid=".$fromid." AND a.toid=".$toid." AND a.totrashoutbox=0))", 1, 0);
		return (bool)$original;
	}

	// ##################################################################################################
	// Read messages. A user can only read messages in the own mailbox, without the trash.
	// The administrator decides with the setting "apiread" if this is allowed. If not, these methods find nothing.
	// ##################################################################################################

	// May extensions read the messages of this user here?
	function canReadMessages($userid) {
		if ((int)$userid <= 0)
			return false;
		switch ((int)$this->config->apiread) {
			case 1:		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
						return $user && (int)$user->id === (int)$userid;
			case 2:		return true;
			default:	return false;
		}
	}

	// Metadata of the current user's inbox; null means access denied.
	// Names are plain text and URLs are not HTML escaped.
	function getInboxSummary($limit=10): ?array {
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$userid = (int)($user?->id ?? 0);
		if (!$userid || $user->guest || $user->block || !$this->canReadMessages($userid))
			return null;
		if (uddeIMgetUserBlock($userid) || uddeIMisKeptOut($userid, $this->config))
			return null;
		$database = uddeIMgetDatabase();
		$name = $this->config->realnames ? 'name' : 'username';
		$query = $database->getQuery(true)
			->select('a.id, a.fromid, a.datum, a.toread, a.cryptmode, a.systemflag, a.systemmessage, a.publicname')
			->select('f.' . $name . ' AS fromname')
			->from($database->quoteName('#__uddeim', 'a'))
			->leftJoin($database->quoteName('#__users', 'f') . ' ON a.fromid=f.id')
			->where('a.toid = :recipient')
			->bind(':recipient', $userid, \Joomla\Database\ParameterType::INTEGER)
			->where('a.totrash=0 AND a.archived=0 AND a.delayed=0' . uddeIMnotExpired('a.'))
			->order('a.datum DESC, a.id DESC');
		$database->setQuery($query, 0, max(1, min(50, (int)$limit)));
		$items = [];
		foreach ($database->loadObjectList() as $row) {
			$items[] = [
				'id' => (int)$row->id,
				'sender_id' => ((int)$row->systemflag === 0 && $row->fromname !== null) ? (int)$row->fromid : 0,
				'sender' => (string)($row->systemflag==1 ? $row->systemmessage : uddeIMevaluateUsername($row->fromname, $row->fromid, $row->publicname)),
				'timestamp' => (int)$row->datum - (int)((float)$this->config->timezone * 3600),
				'unread' => !(bool)$row->toread,
				'url' => $this->messageLink((int)$row->id, (int)$row->cryptmode, 2),
			];
		}
		return ['unread' => (int)$this->getInboxUnreadMessages($userid),
			'inboxUrl' => $this->getLinkToBox('inboxall', 2), 'items' => $items];
	}

	// One message, or null when this user has no such message.
	function getMessage($userid, $messageid) {
		if (!$this->canReadMessages($userid))
			return null;
		$messages = $this->loadMessages("a.id=".(int)$messageid." AND ".
			"((a.toid=".(int)$userid." AND a.totrash=0 AND a.delayed=0) OR (a.fromid=".(int)$userid." AND a.totrashoutbox=0 AND a.systemflag=0))", 1, 0);
		return $messages[0] ?? null;
	}

	// Messages of a user, newest first. $box: inbox, outbox or archive. $unread: only unread messages.
	function getMessages($userid, $box='inbox', $limit=20, $start=0, $unread=false) {
		if (!$this->canReadMessages($userid))
			return [];
		switch ($box) {
			case 'inbox':	$where = "a.toid=".(int)$userid." AND a.totrash=0 AND a.archived=0 AND a.delayed=0".uddeIMnotExpired('a.');
							break;
			case 'archive':	$where = "a.toid=".(int)$userid." AND a.totrash=0 AND a.archived=1 AND a.delayed=0";
							break;
			case 'outbox':	$where = "a.fromid=".(int)$userid." AND a.totrashoutbox=0 AND a.systemflag=0";
							break;
			default:		return [];
		}
		if ($unread)
			$where .= " AND a.toread=0";
		return $this->loadMessages($where, $limit, $start);
	}

	// Messages between a user and a partner that the user can see on the Postbox page, newest first.
	function getConversation($userid, $partnerid, $limit=20, $start=0, $origin='') {
		if (!$this->canReadMessages($userid))
			return [];
		$filter = $origin === '' ? '' : "a.origin=".uddeIMgetDatabase()->quote((string)$origin)." AND ";
		return $this->loadMessages($filter."((a.toid=".(int)$userid." AND a.fromid=".(int)$partnerid." AND a.totrash=0 AND a.archived=0 AND a.delayed=0)".
			" OR (a.fromid=".(int)$userid." AND a.toid=".(int)$partnerid." AND a.totrashoutbox=0))", $limit, $start);
	}

	// Mark a received message as read or unread. Returns false when this user did not receive the message.
	function markAsRead($userid, $messageid, $read=true) {
		if (!$this->canReadMessages($userid) || !uddeIMselectInboxMessage($userid, $messageid, $this->config, 0))
			return false;
		uddeIMupdateToread($userid, $messageid, $read ? 1 : 0);
		return true;
	}

	// Mark the unread notices of this sender as read that contain one of these texts, for example the end of a link. See sendNotice().
	// It returns no texts, so the setting that lets extensions read messages does not matter. Returns the number of notices.
	function markNoticesAsRead($userid, $sender, array $texts): int {
		$texts = array_filter(array_map('strval', $texts), static fn(string $text): bool => $text !== '');
		if (!$texts)
			return 0;
		$database = uddeIMgetDatabase();
		// The database skips other notices, but it cannot read encrypted ones. Backslashes are stored twice, see uddeIMprepareMessage().
		$like = implode(' OR ', array_map(static fn(string $text): string => "LOCATE(".$database->quote(str_replace('\\', '\\\\', $text)).", message)>0", $texts));
		$database->setQuery("SELECT id, message, cryptmode, crypthash FROM `#__uddeim` WHERE toid=".(int)$userid." AND toread=0 AND totrash=0 AND `delayed`=0".
			" AND fromid=0 AND systemflag=1 AND systemmessage=".$database->quote(uddeIMsystemName((string)$sender))." AND (cryptmode<>0 OR ".$like.")");
		$count = 0;
		foreach ($database->loadObjectList() as $row) {
			$message = stripslashes((string)uddeIMgetMessage($row->message, '', $row->cryptmode, $row->crypthash, $this->config->cryptkey));
			foreach ($texts as $text) {
				if (str_contains($message, $text)) {
					uddeIMupdateToread((int)$userid, (int)$row->id, 1);
					$count++;
					break;
				}
			}
		}
		return $count;
	}

	// The text of a message from getMessage(), getMessages() or getConversation() as safe HTML, with BB codes and smileys.
	function getMessageHtml($message) {
		$html = nl2br(htmlspecialchars((string)$message->text, ENT_QUOTES, 'UTF-8'));
		$html = str_replace("&amp;#", "&#", $html);		// as on the pages of uddeIM
		if ($message->type != 'message' || $this->config->allowbb)
			$html = uddeIMbbcode_replace($html, $this->config, $message->type == 'system');
		if ($this->config->allowsmile)
			$html = uddeIMsmile_replace($html, $this->config);
		return $html;
	}

	private function loadMessages(string $where, $limit, $start): array {
		$database = uddeIMgetDatabase();
		$name = $this->config->realnames ? "name" : "username";
		$database->setQuery("SELECT a.*, f.".$name." AS fromname, t.".$name." AS toname FROM `#__uddeim` AS a".
			" LEFT JOIN `#__users` AS f ON a.fromid=f.id LEFT JOIN `#__users` AS t ON a.toid=t.id".
			" WHERE ".$where." ORDER BY a.datum DESC, a.id DESC", max(0, (int)$start), max(1, (int)$limit));

		$messages = [];
		foreach ($database->loadObjectList() as $row) {
			$text = uddeIMgetMessage($row->message, "", $row->cryptmode, $row->crypthash, $this->config->cryptkey, $readable);
			$types = [0 => 'message', 1 => 'system', 2 => 'copy'];
			$messages[] = (object) [
				'id'       => (int)$row->id,
				'type'     => $types[(int)$row->systemflag] ?? 'system',
				'fromid'   => (int)$row->fromid,
				'fromname' => $row->systemflag==1 ? $row->systemmessage : uddeIMevaluateUsername($row->fromname, $row->fromid, $row->publicname),
				'toid'     => (int)$row->toid,
				'toname'   => uddeIMevaluateUsername($row->toname, $row->toid, $row->toid ? null : $row->publicname),
				'replyid'  => (int)$row->replyid,
				'date'     => (int)$row->datum - (int)((float)$this->config->timezone * 3600),		// Unix time
				'text'     => $readable ? stripslashes((string)$text) : null,						// null = needs a password or key
				'read'     => (bool)$row->toread,
				'archived' => (bool)$row->archived,
				'held'     => (bool)$row->delayed,
				'origin'   => (string)$row->origin,
			];
		}
		return $messages;
	}
	
	function sendNewMessageDelayed($fromid, $toid, $message, $sendnotification=0, $updatelastsent=0) {
		return $this->sendNewMessage($fromid, $toid, $message, $sendnotification, $updatelastsent, 1);		// https://github.com/slabbi/uddeIM/issues/130
	}
	
	// $delayed=1 holds the message for approval: it is not delivered, forwarded or announced by email yet
	// Returns the ID of the message, or 0 when the recipient does not exist
	function sendNewMessage($fromid, $toid, $message, $sendnotification=0, $updatelastsent=0, $delayed=0) {
		if (!uddeIMgetUserExists($toid))
			return 0;
		$config = $this->storageConfig((string)$message, (int)$toid);
		$savemessage = uddeIMprepareMessage($message, $config);
		return $this->storeMessage($config, $fromid, $toid, $savemessage, $sendnotification, $updatelastsent, $delayed ? 2 : 0);	// 2 = held without an automatic reply
	}

	// A forwarded copy also contains the name of the recipient
	private function storageConfig(string $message, int $toid) {
		return uddeIMstorageConfig($this->config, $message, (string)uddeIMgetNameFromID($toid, $this->config));
	}

	// $delayed: 0 = deliver, 1 = hold, 2 = hold without an automatic reply. $asuser: follow all rules for messages of users.
	private function storeMessage($config, $fromid, $toid, $savemessage, $sendnotification, $updatelastsent, $delayed, $replyid=0, $asuser=false, $signals=0, ?string $origin=null) {
		$item_id = (int) uddeIMgetItemid($config);		// https://github.com/slabbi/uddeIM/issues/134
		$date  = uddetime($config->timezone);
		$insID = uddeIMstoreMessage(array('delayed' => (int)$delayed, 'fromid' => (int)$fromid, 'toid' => (int)$toid, 'replyid' => (int)$replyid, 'datum' => $date, 'origin' => $origin), $savemessage, $config, "", $storedCryptmode);
		if ($signals)
			\Uddeim\Component\Uddeim\Administrator\Helper\MessageFilter::report((int)$insID, $signals, $config);
		uddeIMemitAfterSave($insID, $fromid, $toid, $replyid, $delayed);

		if ($updatelastsent) {
			if (!uddeIMexistsEMN((int)$fromid))
				uddeIMinsertEMNdefaults((int)$fromid, $config);
			uddeIMupdateEMNlastsent($fromid, $date);
		}

		if ($sendnotification || $asuser) {
			// Check if E-Mail notification or popups are enabled by default, if so create a record for the receiver.
			// Note: Not necessary for "copy to myself" sind the record for the current user has been set at the very beginning...
			if ($config->notifydefault>0 || $config->popupdefault>0 || $config->pubfrontenddefault>0 || $config->autoresponder>0 || $config->autoforward>0) {
				if (!uddeIMexistsEMN($toid))
					uddeIMinsertEMNdefaults($toid, $config);
			}
		}

		// get the group ID of the recipient
		$gid = uddeIMgetGID((int)$toid);

		// ##################################################################################################
		// autoforward code
		// ##################################################################################################
		if ($config->autoforward==1 || 
		   ($config->autoforward==2 && (uddeIMisAdmin($gid)   || uddeIMisAdmin2($gid, $config))) ||
		   ($config->autoforward==3 && (uddeIMisSpecial($gid) || uddeIMisSpecial2($gid, $config))) ) {			// https://github.com/slabbi/uddeIM/issues/135
			$ison = uddeIMgetEMNautoforward($toid);						// recipient has autoforward enabled
			if ($ison==1) {
				$autoforwardid = uddeIMgetEMNautoforwardid($toid);	// new recipient

				if ($autoforwardid != $toid && uddeIMgetUserExists($autoforwardid)) {
					// a message of a user does not go to somebody who cannot get messages from this user
					if ($asuser ? uddeIMcanForward((int)$autoforwardid, (int)$fromid, $config) : !uddeIMgetUserBlock($autoforwardid)) {
						$temp = uddeIMgetNameFromID($toid, $config);
						if ($config->allowbb)
							$forwardheader="\n\n[i]("._UDDEIM_THISISAFORWARD.$temp.")[/i]";
						else
							$forwardheader="\n\n("._UDDEIM_THISISAFORWARD.$temp.")";
						$savemessagecopy = $savemessage.$forwardheader;
						$insIDforward = uddeIMstoreMessage(array('delayed' => $delayed ? 2 : 0, 'fromid' => (int)$fromid, 'toid' => (int)$autoforwardid, 'replyid' => 0, 'datum' => $date, 'origin' => $origin), $savemessagecopy, $config);
						if ($signals)
							\Uddeim\Component\Uddeim\Administrator\Helper\MessageFilter::report((int)$insIDforward, $signals, $config);
					}
				}
			}
		}

		// ##################################################################################################
		// copy to myself?
		// ##################################################################################################

		// nothing to do

		// ##################################################################################################
		// autoresponder
		// ##################################################################################################
		if ($asuser && !$delayed)
			uddeIMautorespond($toid, $fromid, $date, $config);

		// ##################################################################################################
		// email notification
		// ##################################################################################################

		if ($sendnotification && !$delayed) {		// a held message is announced when it is approved
			$currentlyonline = uddeIMisOnline($toid);

			$email = stripslashes($savemessage);
			
			if($config->allowemailnotify==1) {
				$ison = uddeIMgetEMNstatus($toid);
				if (($ison==1) || ($ison==2 && !$currentlyonline) || (!$replyid && ($ison==10 || ($ison==20 && !$currentlyonline)))) {
					uddeIMdispatchEMN($insID, $item_id, $storedCryptmode, $fromid, $toid, $email, 0, $config);
				}
			} elseif($config->allowemailnotify==2) {
				if (uddeIMisAdmin($gid) || uddeIMisAdmin2($gid, $config)) {
					$ison = uddeIMgetEMNstatus($toid);
					if (($ison==1) || ($ison==2 && !$currentlyonline) || (!$replyid && ($ison==10 || ($ison==20 && !$currentlyonline)))) {
						uddeIMdispatchEMN($insID, $item_id, $storedCryptmode, $fromid, $toid, $email, 0, $config);
					}
				}
			}
		}
		return $insID;
	}
	
	// Returns false when the message or the file does not exist
	function appendAttachment($messageID, $filename, $originalname, $id) {
		$file = \Uddeim\Component\Uddeim\Administrator\Helper\Attachments::path((string)$filename);
		if (!uddeIMexistsMessage($messageID) || !is_file($file))
			return false;
		$uploadfile_temppathname[] = $file;
		$uploadfile_original[] = $originalname;
		$uploadfile_id[] = $id;
		$uploadfile_size[] = filesize($file);
		$savedatum = uddetime($this->config->timezone);			// https://github.com/slabbi/uddeIM/issues/133 Issue 1
		uddeIMsaveAttachments($messageID, $uploadfile_temppathname, $uploadfile_original, $uploadfile_id, $uploadfile_size, $savedatum, NULL);
		return true;
	}

	function isAttachmentAvailable() {
		$plugin_attachment = 0;
		if (uddeIMcheckPlugin('attachment'))
			$plugin_attachment = 1;
		return $plugin_attachment;
	}

		
	// Puts a system message in the inbox of one user, with your own sender name, without an e-mail from uddeIM.
	// $causedby: the user who is the reason for the notice. If the recipient blocks this user, there is no notice.
	// $validfor: number of hours before the unread notice expires, 0 = does not expire
	// $once: part of the text. If an unread notice from this sender has it already, there is no second one.
	// $isuseful: function that gets the text of such an unread notice. If it returns false, the notice does not count,
	// for example because its link leads to a page that is gone.
	// The same text is never stored twice. Returns true if the user has the notice.
	function sendNotice($toid, $sender, $message, $causedby=0, $validfor=0, $once='', ?\Closure $isuseful=null) {
		return (bool)$this->sendNotices([$toid], $sender, $message, $causedby, $validfor, $once, $isuseful);
	}

	// The same notice for many users, see sendNotice(). They are handled together, so this needs only a few queries more than
	// for one user. Returns the IDs of the users who have the notice.
	function sendNotices(array $toids, $sender, $message, $causedby=0, $validfor=0, $once='', ?\Closure $isuseful=null): array {
		$database = uddeIMgetDatabase();
		$sender = (string)$sender;
		$message = (string)$message;
		$config = uddeIMstorageConfig($this->config, $message);
		$savemessage = uddeIMprepareMessage($message, $config);
		$now = uddetime($this->config->timezone);
		$blocks = $causedby && $this->config->blocksystem
			? " AND NOT EXISTS (SELECT 1 FROM `#__uddeim_blocks` AS b WHERE b.blocker=u.id AND b.blocked=".(int)$causedby.")" : "";
		$told = [];

		foreach (array_chunk(array_filter(array_unique(array_map('intval', $toids))), 500) as $ids) {
			$database->setQuery("SELECT u.id FROM `#__users` AS u WHERE u.block=0 AND u.id IN (".implode(',', $ids).")".$blocks);
			$ids = array_filter(array_map('intval', $database->loadColumn()), fn(int $id): bool => !$this->isInboxLimitReached($id));
			if (!$ids)
				continue;
			$having = $this->findNotices($ids, $sender, $message, (string)$once, $isuseful);
			$stored = [];

			// One transaction for all users: InnoDB writes to the disk after each one.
			$database->transactionStart(true);
			try {
				foreach (array_diff($ids, $having) as $id)
					$stored[$id] = uddeIMstoreMessage(array(
						'fromid' => 0, 'toid' => $id, 'datum' => $now, 'expires' => $validfor > 0 ? $now + (int)$validfor*3600 : 0,
						'systemmessage' => $sender, 'systemflag' => 1, 'disablereply' => 1, 'totrashoutbox' => 1, 'totrashdateoutbox' => $now
					), $savemessage, $config);
				$database->transactionCommit(true);
			} catch (\Throwable $e) {
				$database->transactionRollback(true);
				throw $e;
			}

			foreach ($stored as $id => $messageid)
				uddeIMemitAfterSave($messageid, 0, $id, 0, false, true);
			$told = array_merge($told, $having, array_keys($stored));
		}
		return $told;
	}

	// The users who have this notice, see sendNotice(). The database skips the other messages, but it cannot read encrypted ones.
	private function findNotices(array $ids, string $sender, string $message, string $once, ?\Closure $isuseful): array {
		$database = uddeIMgetDatabase();
		$message = uddeIMstripTags($message);
		$stored = static fn(string $text): string => $database->quote(str_replace('\\', '\\\\', $text));	// as uddeIMprepareMessage() does
		$same = "message=".$stored($message);
		if ($once !== '')
			$same .= " OR (toread=0 AND totrash=0 AND LOCATE(".$stored($once).", message)>0)";
		$database->setQuery("SELECT toid, message, cryptmode, crypthash, toread, totrash FROM `#__uddeim` WHERE toid IN (".implode(',', $ids).")"
			." AND fromid=0 AND systemflag=1 AND systemmessage=".$database->quote(uddeIMsystemName($sender)).uddeIMnotExpired()
			." AND (cryptmode<>0 OR ".$same.")");

		$found = [];
		foreach ($database->loadObjectList() as $row) {
			$toid = (int)$row->toid;
			if (isset($found[$toid]))
				continue;
			$text = stripslashes((string)uddeIMgetMessage($row->message, '', $row->cryptmode, $row->crypthash, $this->config->cryptkey));
			if ($text === $message || ($once !== '' && !$row->toread && !$row->totrash && str_contains($text, $once) && (!$isuseful || $isuseful($text))))
				$found[$toid] = $toid;
		}
		return array_values($found);
	}

	function sendNewSysMessage($fromid, $recipients, $message, $systemmsg=0, $validfor=0, $sendnotification=0, $forceembedded=0, $onerecipient=0) {
		$database = uddeIMgetDatabase();
		$item_id = (int) uddeIMgetItemid($this->config);		// https://github.com/slabbi/uddeIM/issues/131

		if ($systemmsg) {		// system message
			$sendername = $this->config->sysm_username;
			$savesysflag = $sendername; 			// system message
			$savedisablereply = 1; 								// and users can't reply to them
			$emn_fromid = 0;									// for email notifications set userid 0
		} else {
			$sendername = uddeIMgetNameFromID($fromid, $this->config);
			$savesysflag = $sendername;
			$savedisablereply = 0;
			$emn_fromid = $fromid;
		}

		$savedatum = uddetime($this->config->timezone);
		if ($validfor>0) {
			$now = uddetime($this->config->timezone);
			$validuntil = $now+($validfor*3600);
		} else {
			$validuntil = 0;
		}

		$config = uddeIMstorageConfig($this->config, (string)$message);
		$savemessage = uddeIMprepareMessage($message, $config);

		getAdditonalGroups($add_special, $add_admin, $this->config);		// https://github.com/slabbi/uddeIM/issues/132 Issue 1
		if ($recipients=="all") {
			$sql="SELECT id FROM `#__users` WHERE block=0";
		} elseif ($recipients=="one") {
			$sql="SELECT id FROM `#__users` WHERE id=".(int)$onerecipient;	// hack to select one user only with the same ID - https://github.com/slabbi/uddeIM/issues/132 Issue 2
		} elseif($recipients=="online") {
			$sql="SELECT DISTINCT a.id FROM `#__users` AS a, `#__session` AS b WHERE block=0 AND a.id=b.userid";
		} elseif($recipients=="special") {
			$sql="SELECT DISTINCT u.id FROM (#__users AS u INNER JOIN `#__user_usergroup_map` AS um ON u.id=um.user_id) 
						INNER JOIN `#__usergroups` AS g ON um.group_id=g.id 
						WHERE u.block=0 AND g.id IN (".uddeIMwithSubGroups("3,4,5,6,7,8".$add_admin.$add_special).")";
		} elseif($recipients=="admins") {
			$sql="SELECT DISTINCT u.id FROM (#__users AS u INNER JOIN `#__user_usergroup_map` AS um ON u.id=um.user_id) 
						INNER JOIN `#__usergroups` AS g ON um.group_id=g.id 
						WHERE u.block=0 AND g.id IN (".uddeIMwithSubGroups("7,8".$add_admin).")";
		} else {
			$sql="SELECT DISTINCT u.id FROM (#__users AS u INNER JOIN `#__user_usergroup_map` AS um ON u.id=um.user_id) 
						INNER JOIN `#__usergroups` AS g ON um.group_id=g.id 
						WHERE u.block=0 AND g.id=".(int)$recipients;
		}
		$database->setQuery($sql);
		$receivers=$database->loadObjectList();

		if (!count($receivers)) {
			return 1;
		}

		foreach($receivers as $receiver) {
			$toid = $receiver->id;

			$insID = uddeIMstoreMessage(array(
				'fromid' => (int)$fromid, 'toid' => (int)$toid, 'datum' => $savedatum, 'expires' => $validuntil,
				'systemmessage' => $savesysflag, 'systemflag' => 1, 'disablereply' => $savedisablereply,
				'totrashoutbox' => 1, 'totrashdateoutbox' => $savedatum
			), $savemessage, $config, "", $themode);
			uddeIMemitAfterSave($insID, $fromid, $toid, 0, false, true);

			if ($sendnotification) {
				// Check if E-Mail notification or popups are enabled by default, if so create a record for the receiver.
				if ($this->config->notifydefault>0 || $this->config->popupdefault>0 || $this->config->pubfrontenddefault>0 || $this->config->autoresponder>0 || $this->config->autoforward>0) {
					if (!uddeIMexistsEMN($toid))
						uddeIMinsertEMNdefaults($toid, $this->config);
				}
			}

			// ##################################################################################################
			// email notification
			// ##################################################################################################

			if ($sendnotification) {
				$currentlyonline = uddeIMisOnline($toid);

				$email = stripslashes($savemessage);

				$type = 0;
				if ($forceembedded)
					$type = 2;
				if ($this->config->allowemailnotify==1) {
					$ison = uddeIMgetEMNstatus($toid);
					if (($ison==1) || ($ison==2 && !$currentlyonline) || $ison==10 || ($ison==20 && !$currentlyonline)) {
						uddeIMdispatchEMN($insID, $item_id, $themode, $emn_fromid, $toid, $email, $type, $this->config);
					}
				} elseif($this->config->allowemailnotify==2) {
					$gid = uddeIMgetGID((int)$toid);
					if (uddeIMisAdmin($gid) || uddeIMisAdmin2($gid, $this->config)) {
						$ison = uddeIMgetEMNstatus($toid);
						if (($ison==1) || ($ison==2 && !$currentlyonline) || $ison==10 || ($ison==20 && !$currentlyonline)) {
							uddeIMdispatchEMN($insID, $item_id, $themode, $emn_fromid, $toid, $email, $type, $this->config);
						}
					}
				}
			}
		}
		return 0;
	}
}
