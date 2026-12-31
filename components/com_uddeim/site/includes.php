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

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\Event;
use Joomla\Registry\Registry;
use Joomla\Utilities\IpHelper;
use Kunena\Forum\Libraries\Access\KunenaAccess;
use Kunena\Forum\Libraries\User\KunenaUserHelper;
use Uddeim\Component\Uddeim\Administrator\Helper\Actions;
use Uddeim\Component\Uddeim\Administrator\Helper\GroupRules;
use Uddeim\Component\Uddeim\Administrator\Helper\Reports;
use Uddeim\Component\Uddeim\Site\Service\Fault;
use Uddeim\Component\Uddeim\Site\Service\MailLayout;
use Uddeim\Component\Uddeim\Site\Service\MessageSearch;

function uddeIMloadAttachments($config): bool {
	// attachment.php ships with the component. Keep the legacy compatibility checks.
	$plugin = uddeIMcheckPlugin('attachment');
	if (!$plugin || !$config->enableattachment)
		return false;

	include_once $plugin;
	return uddeIMcheckVersionPlugin('attachment');
}

function uddeIMloadPostbox($config): bool {
	$plugin = uddeIMcheckPlugin('postbox');
	if (!$plugin || !$config->enablepostbox)
		return false;

	include_once $plugin;
	return uddeIMcheckVersionPlugin('postbox');
}

function uddeIMcheckMailboxAccess($userid, $config): ?string {
	if (!$userid)
		return _UDDEIM_NOTLOGGEDIN;

	// Outside the component, for example in a module, nobody has filled in the groups yet.
	if (uddeIMisReggedOnly($config->usergid ?: uddeIMgetGID((int)$userid), $config) && uddeIMisBanned($userid, $config))
		return _UDDEIM_YOUAREBANNED;

	if (!uddeIMexistsEMN((int)$userid))
		uddeIMinsertEMNdefaults((int)$userid, $config);

	if (uddeIMgetEMNlocked($userid))
		return _UDDEIM_ACCOUNTLOCKED;

	return null;
}

/** Is this user locked by an administrator, or banned in Community Builder? For any user, not only the current one. */
function uddeIMisKeptOut(int $userid, $config): bool {
	return uddeIMgetEMNlocked($userid) || (uddeIMisReggedOnly(uddeIMgetGID($userid), $config) && uddeIMisBanned($userid, $config));
}

function uddeIMinitMailboxIcons($task, $config) {
	if ($task === 'postbox') {
		$unflagtitle = _UDDEIM_STATUS_UNFLAGGED_POSTBOX;
		$flagtitle  = _UDDEIM_STATUS_FLAGGED_POSTBOX;
		$unreadstr  = _UDDEIM_STATUS_UNREAD_POSTBOX;
	} else {
		$unflagtitle = _UDDEIM_STATUS_UNFLAGGED;
		$flagtitle  = _UDDEIM_STATUS_FLAGGED;
		$unreadstr  = _UDDEIM_STATUS_UNREAD;
	}

	// change image config values to image links
	$uddeicons_flagged    = "<img class ='flagp' alt='"._UDDEIM_STATUS_FLAGGED  ."' title='".$flagtitle."' src='".uddeIMimageUrl('staron.gif', $config)."' />";
	$uddeicons_unflagged  = "<img class ='flagp' alt='"._UDDEIM_STATUS_UNFLAGGED."' title='".$unflagtitle."' src='".uddeIMimageUrl('staroff.gif', $config)."' />";
	$uddeicons_readpic    = "<img class ='readp' alt='"._UDDEIM_STATUS_READ     ."' title='"._UDDEIM_STATUS_READ     ."' src='".uddeIMimageUrl('nonew_im.gif', $config)."' border='0' />";
	$uddeicons_unreadpic  = "<img class ='readp' alt='"._UDDEIM_STATUS_UNREAD   ."' title='".$unreadstr ."' src='".uddeIMimageUrl('new_im.gif', $config)."' border='0' />";
	$uddeicons_sentunread = "<img class ='readp' alt='"._UDDEIM_STATUS_SENT  . "' title='"._UDDEIM_STATUS_SENT_UNREAD ."' src='".uddeIMimageUrl('outnew_im.gif', $config)."' border='0' />";
	$uddeicons_sentpic    = "<img class ='readp' alt='"._UDDEIM_STATUS_SENT  . "' title='"._UDDEIM_STATUS_SENT ."' src='".uddeIMimageUrl('nonew_im.gif', $config)."' border='0' />";
	$uddeicons_delayedpic = "<img alt='"._UDDEIM_STATUS_DELAYED  ."' title='"._UDDEIM_STATUS_DELAYED  ."' src='".uddeIMimageUrl('delayed_im.gif', $config)."' border='0' />";
	$uddeicons_onlinepic  = "<img alt='"._UDDEIM_STATUS_ONLINE   ."' title='"._UDDEIM_STATUS_ONLINE   ."' src='".uddeIMimageUrl('icon_online.gif', $config)."' />";
	$uddeicons_offlinepic = "<img alt='"._UDDEIM_STATUS_OFFLINE  ."' title='"._UDDEIM_STATUS_OFFLINE  ."' src='".uddeIMimageUrl('icon_offline.gif', $config)."' />";
	$GLOBALS['uddeicons_flagged']    = $uddeicons_flagged;
	$GLOBALS['uddeicons_unflagged']  = $uddeicons_unflagged;
	$GLOBALS['uddeicons_onlinepic']  = $uddeicons_onlinepic;
	$GLOBALS['uddeicons_offlinepic'] = $uddeicons_offlinepic;
	$GLOBALS['uddeicons_readpic']    = $uddeicons_readpic;
	$GLOBALS['uddeicons_unreadpic']  = $uddeicons_unreadpic;
	$GLOBALS['uddeicons_delayedpic'] = $uddeicons_delayedpic;
	$GLOBALS['uddeicons_sentunread'] = $uddeicons_sentunread;
	$GLOBALS['uddeicons_sentpic'] = $uddeicons_sentpic;
}

// *****************************************************************************************

function uddeIMsaveEMN($myself, $item_id, $emailradio, $emailreplycheck, $config) {
	if ($emailradio==0 || $emailradio==1 || $emailradio==2) {
		$emn_setstatus=$emailradio;
		if ($emailradio==1 && $emailreplycheck) {
			$emn_setstatus=10;
		}
		if ($emailradio==2 && $emailreplycheck) {
			$emn_setstatus=20;
		}
		if (!uddeIMexistsEMN($myself))
			uddeIMinsertEMNdefaults($myself, $config);
		uddeIMupdateEMNstatus($myself, $emn_setstatus);
	}
	uddeJSEFredirect("index.php?option=com_uddeim&task=settings&Itemid=".$item_id."&part=notification", Text::_('COM_UDDEIM_SETTINGS_SAVED'));
}

function uddeIMsaveAutoresponderEMN($myself, $item_id, $autorespondertext, $autorespondercheck, $config) {
	// $autorespondercheck contains "on"
	$valueautoresponder = 0;
	if ($autorespondercheck)
		$valueautoresponder=1;
	if ($config->maxlength>0)		// because if 0 do not use any maxlength
		$autorespondertext = uddeIM_utf8_substr($config->languagecharset, $autorespondertext, 0, $config->maxlength);
	if (!uddeIMexistsEMN($myself))
		uddeIMinsertEMNdefaults($myself, $config);
	if (uddeIMgetEMNautoresponder($myself) != $valueautoresponder)
		Actions::tell($valueautoresponder ? 'responder.on' : 'responder.off', [], [], (int)$myself);
	uddeIMupdateEMNautoresponder($myself, $valueautoresponder);
	if ($valueautoresponder)
		uddeIMupdateEMNautorespondertext($myself, $autorespondertext);
	uddeJSEFredirect("index.php?option=com_uddeim&task=settings&Itemid=".$item_id."&part=responder", Text::_('COM_UDDEIM_SETTINGS_SAVED'));
}

function uddeIMsaveAutoforwardEMN($myself, $item_id, $autoforwardid, $autoforwardcheck, $config) {
	// $autorespondercheck contains "on"
	$valueautoforward = 0;
	if ($autoforwardcheck)
		$valueautoforward=1;
	// The same rule as for administrators: only to an existing, unblocked other user.
	$autoforwardid = (int) $autoforwardid;
	if ($valueautoforward && ($autoforwardid <= 0 || $autoforwardid == $myself || !uddeIMgetUserExists($autoforwardid) || uddeIMgetUserBlock($autoforwardid)))
		uddeJSEFredirect("index.php?option=com_uddeim&task=settings&Itemid=".$item_id."&part=forward", _UDDEIM_NOSUCHUSER, '', 'warning');
	if (!uddeIMexistsEMN($myself))
		uddeIMinsertEMNdefaults($myself, $config);

	$was = uddeIMgetEMNautoforward($myself) ? uddeIMgetEMNautoforwardid($myself) : 0;
	uddeIMupdateEMNautoforward($myself, $valueautoforward);
	if ($valueautoforward)
		uddeIMupdateEMNautoforwardid($myself, $autoforwardid);
	if ($valueautoforward && $was != $autoforwardid)
		Actions::tell('forward.on', [$autoforwardid], [], (int)$myself);
	elseif (!$valueautoforward && $was)
		Actions::tell('forward.off', [], [], (int)$myself);
	uddeJSEFredirect("index.php?option=com_uddeim&task=settings&Itemid=".$item_id."&part=forward", Text::_('COM_UDDEIM_SETTINGS_SAVED'));
}

// $overviewcheck: 1 or 0, or -1 when the page did not ask, for example in an older override of the template
function uddeIMsaveUserEMN ($myself, $item_id, $popupcheck, $publiccheck, $config, int $overviewcheck = -1) {
	// $popupcheck and $publiccheck contain "on"
	$valuepopup = 0;
	if ($popupcheck)
		$valuepopup=1;
	$valuepublic = 0;
	if ($publiccheck)
		$valuepublic=1;

	if (!uddeIMexistsEMN($myself))
		uddeIMinsertEMNdefaults($myself, $config);
	uddeIMupdateEMNpopup($myself, $valuepopup);
	uddeIMupdateEMNpublic($myself, $valuepublic);
	if ($config->showoverview && $overviewcheck >= 0)
		uddeIMupdateEMNshowoverview($myself, $overviewcheck ? 1 : 0);

	uddeJSEFredirect("index.php?option=com_uddeim&task=settings&Itemid=".$item_id."&part=options", Text::_('COM_UDDEIM_SETTINGS_SAVED'));
}

// $email: 1 or 0, or -1 when the page did not ask, for example in an older override of the template
function uddeIMsaveForumNoticesEMN($myself, $item_id, $forumnotices, array $kinds, $config, int $email = -1) {
	if (uddeIMhasForumNotices()) {
		if (!uddeIMexistsEMN($myself))
			uddeIMinsertEMNdefaults($myself, $config);

		$shown = array_keys(uddeIMgetForumNoticeKinds());
		$isOn  = $forumnotices && (count($shown) < 2 || array_intersect($shown, $kinds));
		// Without any kind, the notices are off. The kinds stay as they were, for when the user switches the notices on again.
		if ($isOn && count($shown) > 1) {
			// A kind that the page does not show, for example because the administrator switched it off, keeps its value.
			$hidden = array_diff(uddeIMgetEMNforumnoticesoff($myself), $shown);
			uddeIMupdateEMNforumnoticesoff($myself, array_merge($hidden, array_diff($shown, $kinds)));
		}
		uddeIMupdateEMNforumnotices($myself, $isOn ? 1 : 0);

		// Without a change, the user keeps following the default of the administrator.
		$wants = uddeIMwantsForumEmail((int)$myself);
		if ($email >= 0 && $wants !== null && $wants !== (bool)$email)
			KunenaUserHelper::setJoomlaParam((int)$myself, 'kunena_inbox_email', $email ? 1 : 0);
	}

	uddeJSEFredirect("index.php?option=com_uddeim&task=settings&Itemid=".$item_id."&part=forumnotices", Text::_('COM_UDDEIM_SETTINGS_SAVED'));
}

/** Does the plugin "uddeIM Kunena" put notices of the forum in the inbox? Kunena has them since version 7. */
function uddeIMhasForumNotices(): bool {
	$plugin = PluginHelper::getPlugin('kunena', 'uddeim_kunena');
	if (!$plugin || !(new Registry($plugin->params))->get('notices', 1) || !ComponentHelper::isEnabled('com_kunena'))
		return false;

	return version_compare(uddeIMgetKunenaVersion(), '7.0', '>=');
}

/**
 * The kind of messages that the inbox opens with, see uddeIMkindFilterSQL(). It is 1, without the notices of the forum,
 * when the plugin "uddeIM Kunena" hides them outside the forum. The numbers of unread messages of uddeIM follow it.
 */
function uddeIMgetInboxKind(): int {
	static $kind = null;
	if ($kind !== null)
		return $kind;

	// Also the answer for a plugin that asks for it during the event below.
	$kind = 0;
	if (!uddeIMhasForumNotices() || !(new Registry(PluginHelper::getPlugin('kunena', 'uddeim_kunena')->params))->get('hide_outside', 0))
		return $kind;

	// In the list of conversations, all notices together are one line.
	require_once(uddeIMgetPath('admin').'/config.class.php');
	if ((new uddeimconfigclass())->enablepostbox)
		return $kind;

	$event = Factory::getApplication()->getDispatcher()->dispatch('onUddeimIsInForum', new Event('onUddeimIsInForum', ['inForum' => false]));
	return $kind = $event->getArgument('inForum') ? 0 : 1;
}

/** Does the user want the e-mail of Kunena as well as the notice? Null before Kunena 8, which does not ask. "Kunena - Inbox" has the same choice. */
function uddeIMwantsForumEmail(int $userid): ?bool {
	if (!uddeIMhasForumNotices() || !class_exists(KunenaUserHelper::class) || !method_exists(KunenaUserHelper::class, 'setJoomlaParam'))
		return null;

	$default = (new Registry(PluginHelper::getPlugin('kunena', 'uddeim_kunena')->params))->get('email_default', 1);
	return (int)KunenaUserHelper::getJoomlaParam($userid, 'kunena_inbox_email', (int)$default) === 1;
}

/** The installed version of Kunena, 0 without Kunena. */
function uddeIMgetKunenaVersion(): string {
	static $version = null;
	if ($version === null) {
		$manifest = JPATH_ADMINISTRATOR.'/components/com_kunena/kunena.xml';
		$kunena   = is_file($manifest) ? simplexml_load_file($manifest) : false;
		$version  = $kunena ? (string)$kunena->version : '0';
	}
	return $version;
}

/**
 * The kinds of notices that the current user can get, with their label: those that the administrator allows in the
 * plugin "uddeIM Kunena" and that this version of Kunena has. Some are for moderators only.
 */
function uddeIMgetForumNoticeKinds(): array {
	$kinds = ['mention', 'thanks', 'subscription'];
	$isNew = version_compare(uddeIMgetKunenaVersion(), '8.0-dev', '>=');

	if ($isNew)
		$kinds[] = 'follow';
	// isModerator() is about the whole forum, a moderator of one category is in the status.
	$member = class_exists(KunenaUserHelper::class) ? KunenaUserHelper::getMyself() : null;
	if ($member && ($member->isModerator() || KunenaAccess::getInstance()->getModeratorStatus($member))) {
		$kinds[] = 'moderation';
		if ($isNew)
			$kinds[] = 'report';
	}

	$plugin  = PluginHelper::getPlugin('kunena', 'uddeim_kunena');
	$allowed = $plugin ? (array)(new Registry($plugin->params))->get('notice_types') : [];
	$labels  = [];
	foreach ($allowed ? array_intersect($kinds, $allowed) : $kinds as $kind)
		$labels[$kind] = Text::_('COM_UDDEIM_FORUM_NOTICES_'.strtoupper($kind));
	return $labels;
}

// Does a user of this group have to solve a CAPTCHA for a new message?
function uddeIMneedsCAPTCHA($my_gid, $config): bool {
	return $config->usecaptcha>=4 ||													// all users (incl. admins)
		($config->usecaptcha==3 && !uddeIMisAdmin($my_gid) && !uddeIMisAdmin2($my_gid, $config)) ||						// CAPTCHA enabled for public frontend, registered and special users
		($config->usecaptcha==2 && !uddeIMisSpecial($my_gid) && !uddeIMisSpecial2($my_gid, $config));					// CAPTCHA enabled for public frontend and registered users (note: 0 is not required since this is done in public.php)
}

function uddeIMcheckCAPTCHA($my_gid, $config) {
	// CAPTCHA (first check for all other errors and then the CAPTCHA)
	if (uddeIMneedsCAPTCHA($my_gid, $config)) {

		if ($config->captchatype==0) {			
				$session = Factory::getApplication()->getSession(); 
				$securityCode = (string) $session->get('security_code', '');
				$submittedCode = strtolower(Factory::getApplication()->getInput()->post->getString('security_code', ''));

			// A code can be used once, also when the answer is wrong. The form loads a new image.
			$session->set('security_code', null);
			if ($securityCode === '' || strtolower($securityCode) !== $submittedCode) {
				return false;
			}
		} 
		elseif ($config->captchatype==1) {
			$capinput = Factory::getApplication()->getInput()->get('eccl', '', 'RAW');
            			if (!CheckCaptcha($capinput, 0))	// the pause between messages is checked apart from this
                		return false;
		} 
		elseif ($config->captchatype==2) {
			$response = Factory::getApplication()->getInput()->post->getString('g-recaptcha-response', '');
			if ($response !== '') {
				$pathtouser  = uddeIMgetPath('user');
				require_once($pathtouser."/autoload.php");
				$recaptcha = new \ReCaptcha\ReCaptcha($config->recaptchaprv);
				// If file_get_contents() is locked down on your PHP installation to disallow
				// its use with URLs, then you can use the alternative request method instead.
				// This makes use of fsockopen() instead.
				//  $recaptcha = new \ReCaptcha\ReCaptcha($secret, new \ReCaptcha\RequestMethod\SocketPost());
				// Make the call to verify the response and also pass the user's IP address
				$resp = $recaptcha->verify($response, IpHelper::getIp());
				if (!$resp->isSuccess())
					return false;
			} else {
				return false;		// no answer counts as a wrong answer
			}
		} else {
			// Reject unsupported CAPTCHA types.
			return false;
		}
	}
	return true;
}

function uddeIMmb_mime_header($string, $config, $encoding='UTF-8') {
	$encoded = "=?$encoding?B?". base64_encode($string) ."?=";
	return $encoded;
}

// $html is the same e-mail with a layout, see MailLayout. The recipient gets both, and the mail program chooses.
function uddeIMsendmail($fromname, $frommail, $toname, $tomail, $subject, $message, $replyto, $replytoname, $addheaders, $config, $html = '') {
	$mosConfig_sitename = uddeIMgetSitename();
	$ret = false;
	$temp = $fromname;				// was '"'.$fromname.'"';
	if ($config->encodeheader)
		$temp = uddeIMmb_mime_header($temp, $config);

	$header  = "From: ".$temp." <".$frommail.">\n";
	$header .= "Organization: ".$mosConfig_sitename."\n";
	$header .= "User-Agent: uddeIM PMS\n";
	$header .= "MIME-Version: 1.0\n";
	$body = $message;
	if ($html !== '') {
		$boundary = 'uddeim-'.bin2hex(random_bytes(16));
		$header .= "Content-Type: multipart/alternative; boundary=\"".$boundary."\"\n";
		$body = '';
		foreach (['text/plain' => $message, 'text/html' => $html] as $type => $content)
			$body .= "--".$boundary."\nContent-Type: ".$type."; charset=UTF-8\nContent-Transfer-Encoding: base64\n\n".chunk_split(base64_encode($content), 76, "\n")."\n";
		$body .= "--".$boundary."--\n";
	} else {
		$header .= "Content-type: text/plain; charset=UTF-8\n";
		$header .= "Content-Transfer-Encoding: 8bit\n";
	}

	if ($config->encodeheader)
		$subject = uddeIMmb_mime_header($subject, $config);

	$header .= $addheaders;

	$e = null;
	if ($config->mailsystem==1) {			// mosMail
		try {
			$ret = uddeIMmosMail($frommail, $fromname, $tomail, $subject, $html !== '' ? $html : $message, $html !== '', NULL, NULL, NULL, $replyto, NULL, $message);
		} catch (\Throwable $e) {
			// Notification failure must not abort a successfully stored internal message.
			$ret = false;
		}
	} else {								//php mail
		if ($replyto)
			$header .= "Reply-To: ".$replyto."\n";
        if ($config->mailsystem ==4) { //force \r\n
            $header = str_replace("\n","\r\n",$header);
            if ($html !== '')
                $body = str_replace("\n","\r\n",$body);
        }

		// The visitor must not see a warning of PHP.
		error_clear_last();
		try {
			$ret = @mail($tomail,$subject,$body,$header);
		} catch (\Throwable $e) {
			$ret = false;
		}
		if (!$ret && !$e && error_get_last())
			$e = new \RuntimeException(error_get_last()['message']);
	}
	// The sender of a message does not see that an e-mail failed, so the log tells which one and why.
	if (!$ret)
		Fault::log(new \RuntimeException('The e-mail to '.$tomail.' could not be sent', 0, $e), 'e-mail');
	return $ret.' - (1 =sent, 0 =error)&emsp;to:&emsp;'.$tomail.'<br><b>subject:</b>&emsp;'.$subject.'<br>full text:&emsp;'.$message.'<br><b>Header:</b>&emsp;'.$header;  //debug line;
}

/** Autoresponder is available for this user (admin setting) and switched on by the user, who is not locked. */
function uddeIMisAutoresponderOn($userid, $config) {
	$gid = uddeIMgetGID((int)$userid);
	if ($config->autoresponder==1 ||
	   ($config->autoresponder==2 && (uddeIMisAdmin($gid) || uddeIMisAdmin2($gid, $config))))
		return uddeIMgetEMNautoresponder($userid)==1 && !uddeIMgetEMNlocked($userid);
	return false;
}

/** Autoresponder of $savetoid answers a message from the registered user $savefromid. */
function uddeIMautorespond($savetoid, $savefromid, $savedatum, $config) {
	if (!uddeIMisAutoresponderOn($savetoid, $config))
		return;

	// NOTE: An autoresponder message is created and the outbox message is marked deleted.
	// This is not a bug since in my opinion it does not make sense to store autoresponder messages AND the received message.
	$autorespondertext = uddeIMgetEMNautorespondertext($savetoid) ?: _UDDEIM_AUTORESPONDER_DEFAULT;
	$config = uddeIMstorageConfig($config, $autorespondertext);
	uddeIMstoreMessage(array(
		'fromid' => (int)$savetoid, 'toid' => (int)$savefromid, 'datum' => $savedatum, 'totrashoutbox' => 1, 'totrashdateoutbox' => $savedatum
	), uddeIMprepareMessage($autorespondertext, $config), $config);
}

/** Autoresponder of $savetoid answers a message from a public user by e-mail. */
function uddeIMautorespondPublic($savetoid, $mailname, $mailaddress, $config) {
	if (!$config->emailtrafficenabled || !$mailaddress || !uddeIMisAutoresponderOn($savetoid, $config))
		return;

	// NOTE: The reply is sent by e-mail only, no message is stored in the outbox.
	$mosConfig_sitename = uddeIMgetSitename();
	$pathtosite = uddeIMgetPath('live_site');

	$autorespondertext = uddeIMgetEMNautorespondertext($savetoid) ?: _UDDEIM_AUTORESPONDER_DEFAULT;
	$autorespondertext = str_replace(chr(13).chr(10), "\n", $autorespondertext);

	$var_fromname = uddeIMgetNameFromID($savetoid, $config);
	if (!$var_fromname)
		$var_fromname = $config->sysm_username;

	$var_body = _UDDEIM_EMN_BODY_PUBLICWITHMESSAGE;
	$var_body = str_replace("%livesite%", $pathtosite, $var_body);
	$var_body = str_replace("%user%", $var_fromname, $var_body);
	$var_body = str_replace("%site%", $mosConfig_sitename, $var_body);
	$var_body = str_replace("%you%", $mailname, $var_body);
	$var_body = str_replace("%pmessage%", uddeIMgetPlainMailText($autorespondertext), $var_body);

	$subject = _UDDEIM_EMN_SUBJECT;
	$subject = str_replace("%livesite%", $pathtosite, $subject);
	$subject = str_replace("%site%", $mosConfig_sitename, $subject);
	$subject = str_replace("%you%", $mailname, $subject);
	$subject = str_replace("%user%", $var_fromname, $subject);

	$values = ['%you%' => $mailname, '%user%' => $var_fromname, '%site%' => $mosConfig_sitename, '%pmessage%' => uddeIMgetPlainMailText($autorespondertext)];
	[$subject, $var_body, $html] = MailLayout::compose('guest', $values, ['userId' => $savetoid], $subject, $var_body, $config);

	uddeIMsendmail($config->emn_sendername, $config->emn_sendermail, $mailname, $mailaddress, $subject, $var_body, $mailaddress, "", "", $config, $html);
}

function uddeIMisPublicUser($name, $id) {
	if ($name==NULL && !$id)
		return 1;
	return 0;
}

function uddeIMisDeletedUser($name, $id) {
	if ($name==NULL && $id)
		return 1;
	return 0;
}

function uddeIMevaluateUsername($fromname, $fromid, $publicname) {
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

function uddeIMisRecipientBlockedPublic($toid, $config) {
	$togid = Array(-1);		// default group (uddeim intern) for public users
	if ($toid)				// we have an id, so get group for this user
		$togid = uddeIMgetGID($toid);
	//if (!is_array($togid))
	//	$togid = -1;	// we could not find a group, so assume it is a Public user
	$acl = explode(",",$config->pubblockgroups ?? '');
	if (!is_array($acl))
		$acl = array();

	$blocked = 0;
	$new = array_intersect($togid, $acl);	// either we have a recipient GID or recipient is a Public user (GID=-1), so we check if this user is blocked
	if (!empty($new))
		$blocked = 1;				// yes, it is
	return $blocked;
}

/**
 * Does this user exist, and may and does the user want to get messages from guests?
 *
 * @param bool $isAssigned an administrator chose the user for a contact form, then the choice of the user does not count
 */
function uddeIMcanGetGuestMessages(int $userid, $config, bool $isAssigned = false): bool {
	return uddeIMgetUserExists($userid) && !uddeIMgetUserBlock($userid) && !uddeIMisRecipientBlockedPublic($userid, $config)
		&& ($isAssigned || (uddeIMexistsEMN($userid) ? uddeIMgetEMNpublic($userid) : $config->pubfrontenddefault));
}

/**
 * May an automatically forwarded copy go to this user? The user must be allowed to get messages from the sender.
 *
 * @param int $fromid sender, 0 for a guest
 */
function uddeIMcanForward(int $toid, int $fromid, $config): bool {
	if (!$fromid)
		return uddeIMcanGetGuestMessages($toid, $config);
	if (!uddeIMgetUserExists($toid) || uddeIMgetUserBlock($toid))
		return false;
	if ($config->blocksystem && uddeIMcheckBlockerBlocked($toid, $fromid))
		return false;
	return !uddeIMisReggedOnly(uddeIMgetGID($fromid), $config) || !uddeIMisRecipientBlockedReg($fromid, $toid, $config);
}

/**
 * May this user not write to the group of the recipient? See the settings "Blocked groups" and "Rules per user group".
 *
 * @param int $replyid message that this one answers, 0 for a new message
 */
function uddeIMisRecipientBlockedReg($myself, $toid, $config, $replyid=0) {
	$database = uddeIMgetDatabase();
	$togid = Array(-1);		// default group (uddeim intern) for public users
	if ($toid)				// we have an id, so get group for this user
		$togid = uddeIMgetGID($toid);
	// if (!$togid)
	// 	$togid = -1;	// we could not find a group, so assume it is a Public user
	$acl = explode(",",$config->blockgroups ?? '');
	if (!is_array($acl))
		$acl = array();

	$blocked = 0;
	$new = array_intersect($togid, $acl);	// either we have a recipient GID or recipient is a Public user (GID=-1), so we check if this user is blocked
	if (!empty($new))
		$blocked = 1;				// yes, it is

	if ($blocked && $config->unblockCBconnections) {	// unblock CB connections?
		if (uddeIMcheckCB()) {							// do we have CB installed?
			// Am I on the recipients user list?
			$sql = "SELECT count(m.memberid) FROM `#__comprofiler_members` AS m, `#__users` AS u WHERE m.memberid=u.id AND u.block=0 AND m.accepted=1 AND m.pending=0 AND m.referenceid=".(int)$toid." AND m.memberid=".(int)$myself;
			$database->setQuery($sql);
			$friends=(int)$database->loadResult();	// this person might be on the connections list
			if (!$friends) { 					// not on CB, maybe on CBE?
				if (uddeIMcheckCBE()) {
					$sql="SELECT count(m.buddyid) FROM `#__comprofiler_buddylist` AS m, `#__users` AS u WHERE m.buddyid=u.id AND u.block=0 AND m.userid=".(int)$toid." AND m.buddyid=".(int)$myself." AND buddy='1'";
					$database->setQuery($sql);
					$friends=(int)$database->loadResult();
				}
			}
			if ($friends>0)						// yes, its on the list, so allow as recipient
				$blocked = 0;
		} elseif (uddeIMcheckCBE2()) {
			$sql="SELECT count(m.buddyid) FROM `#__cbe_buddylist` AS m, `#__users` AS u WHERE m.buddyid=u.id AND u.block=0 AND m.userid=".(int)$toid." AND m.buddyid=".(int)$myself." AND buddy='1'";
			$database->setQuery($sql);
			$friends=(int)$database->loadResult();
			if ($friends>0)						// yes, its on the list, so allow as recipient
				$blocked = 0;
		}
	}

	// A connection does not lift the rules per user group: in Community Builder members can make one without approval.
	if (!$blocked && !(new GroupRules($config, (int)$myself))->allows($togid) && !($config->groupreplies && uddeIMisReplyTo($myself, $toid, $replyid)))
		$blocked = 1;

	return $blocked;
}

/** Tells a user that the maximum number of messages for today has been sent. */
function uddeIMgetDayLimitText($userid, $config): string {
	return Text::sprintf('COM_UDDEIM_DAYLIMIT_REACHED', (new GroupRules($config, (int)$userid))->getMaximum());
}

/** Did this user get the message to answer from the recipient? The number comes from the form, so it can be any message. */
function uddeIMisReplyTo($myself, $toid, $replyid): bool {
	if (!$replyid || !$toid)
		return false;
	$database = uddeIMgetDatabase();
	$database->setQuery("SELECT COUNT(*) FROM `#__uddeim` WHERE id=".(int)$replyid." AND fromid=".(int)$toid." AND toid=".(int)$myself." AND `delayed`=0 AND disablereply=0");
	return (bool)$database->loadResult();
}

function uddeIMisAttachmentAllowed($mygid, $config) {
	$acl = explode(",",$config->attachmentgroups);
	if (!is_array($acl))
		$acl = array();
	$allowed = 0;
	$new = array_intersect($mygid, $acl);
	if (!empty($new))
		$allowed = 1;
	return $allowed;
}

/** The number of days that a new member still has to wait before sending messages, or 0. */
function uddeIMgetWaitingDays($userid, $gid, $config): float {
	if (!$config->waitdays || !uddeIMisReggedOnly($gid, $config))
		return 0;
	$end = uddeIMgetRegisterDate($userid, $config) + (float)$config->waitdays * 86400;
	return max(0, ($end - uddetime()) / 86400);
}

function uddeIMisBanned($userid, $config) {
	$database = uddeIMgetDatabase();

	$is_banned = 0;
	if ($config->checkbanned) {
		if (uddeIMcheckCB()) {		// this is for CB and CBE (old), etxra check for CBE (old) is not required
			$sql = "SELECT banned FROM `#__comprofiler` WHERE user_id=".(int)$userid;
			$database->setQuery($sql);
			$is_banned=(int)$database->loadResult();
		} elseif (uddeIMcheckCBE2()) {
			$sql = "SELECT banned FROM `#__cbe` WHERE user_id=".(int)$userid;
			$database->setQuery($sql);
			$is_banned=(int)$database->loadResult();
		}
	}
	return $is_banned;
}

function uddeIMblockUserUdde($myself, $item_id, $recip, $ret, $config) {

    $task = ($ret=="postboxuser" && $config->enablepostbox)
		    ? "postboxuser"
            : "inbox";

    $addlink = $recip ? "&recip=".(int)$recip : "";

	if (!$config->blocksystem) {
		$mosmsg = _UDDEIM_BLOCKSDISABLED;
		uddeJSEFredirect("index.php?option=com_uddeim&task=".$task."&Itemid=".$item_id.$addlink, $mosmsg, '', 'warning');
	}

	// is this user already blocked?
	$isblocked = uddeIMcheckBlockerBlocked($myself, $recip);
	if ($isblocked)
		uddeJSEFredirect("index.php?option=com_uddeim&task=settings&Itemid=".$item_id."&part=blocked");

	$recip_gid = uddeIMgetGID($recip);
	if (uddeIMisAdmin($recip_gid) || uddeIMisAdmin2($recip_gid, $config)) {	
		$mosmsg = _UDDEIM_CANTBLOCKADMINS;
		uddeJSEFredirect("index.php?option=com_uddeim&task=".$task."&Itemid=".$item_id.$addlink, $mosmsg, '', 'warning');
	}

	uddeIMinsertBlockerBlocked($myself, $recip);
	uddeJSEFredirect("index.php?option=com_uddeim&task=settings&Itemid=".$item_id."&part=blocked");
}

function uddeIMunblockUserUdde($myself, $item_id, $recip, $ret, $config) {

    $task = ($ret=="postboxuser" && $config->enablepostbox)
		    ? "postboxuser"
            : "inbox";

    $addlink = $recip ? "&recip=".(int)$recip : "";

	if (!$config->blocksystem) {
		$mosmsg = _UDDEIM_BLOCKSDISABLED;
		uddeJSEFredirect("index.php?option=com_uddeim&task=".$task."&Itemid=".$item_id.$addlink, $mosmsg, '', 'warning');
	}
	uddeIMpurgeBlockerBlocked($myself, $recip);
	uddeJSEFredirect("index.php?option=com_uddeim&task=settings&Itemid=".$item_id."&part=blocked");
}

function uddeIMreadStatusLink(int $messageId, bool $read, int $itemId): string {
    global $uddeicons_readpic, $uddeicons_unreadpic;

    // Match the site's base path without turning this raw action into a page route.
    $endpoint = Uri::root(true).'/index.php?option=com_uddeim';
    $query = "&format=raw&ret=postboxclick&Itemid=$itemId&messageid=$messageId";
    $readUrl = $endpoint.'&task=markread'.$query;
    $unreadUrl = $endpoint.'&task=markunread'.$query;
    return "<a href='#' id='uddeim-read-$messageId' onclick='uddeIMchangeReadStatus(this); return false;'"
        ." data-read='".(int)$read."'"
        ." data-token='".Session::getFormToken()."'"
        ." data-mark-read='".htmlspecialchars($readUrl, ENT_QUOTES, 'UTF-8', false)."'"
        ." data-mark-unread='".htmlspecialchars($unreadUrl, ENT_QUOTES, 'UTF-8', false)."'>"
        .($read ? $uddeicons_readpic : $uddeicons_unreadpic)."</a><br />";
}

function uddeIMmarkUnread($myself, $messageid, $limit, $limitstart, $item_id, $recip, $ret, $config) {

    uddeIMupdateToread($myself, $messageid, 0);		// previously it set also "totrash=0" which is not required

    if ($ret=="postboxclick")
    return;

    $task = ($ret == 'postboxuser' && $config->enablepostbox)
            ? 'postboxuser'
            : 'inbox';

    $addlink = $recip ? "&recip=".(int)$recip : "";

	if(!$limit && !$limitstart) {
		$redirecturl="index.php?option=com_uddeim&task=".$task."&Itemid=".$item_id.$addlink;
	} else {
		$redirecturl="index.php?option=com_uddeim&task=".$task."&Itemid=".$item_id.$addlink."&limit=".$limit."&limitstart=".$limitstart;
	}
	uddeJSEFredirect($redirecturl);
}

function uddeIMmarkRead($myself, $messageid, $limit, $limitstart, $item_id, $recip, $ret, $config) {

    uddeIMupdateToread($myself, $messageid, 1);

    if ($ret=="postboxclick")
    return;

	$task = ($ret == 'postboxuser' && $config->enablepostbox)
            ? 'postboxuser'
            : 'inbox';

    $addlink = $recip ? "&recip=".(int)$recip : "";

	if(!$limit && !$limitstart) {
		$redirecturl="index.php?option=com_uddeim&task=".$task."&Itemid=".$item_id.$addlink;
	} else {
		$redirecturl="index.php?option=com_uddeim&task=".$task."&Itemid=".$item_id.$addlink."&limit=".$limit."&limitstart=".$limitstart;
	}
	uddeJSEFredirect($redirecturl);
}

function uddeIMmarkUnflagged($myself, $messageid, $limit, $limitstart, $item_id, $recip, $ret, $config) {

    uddeIMupdateFlagged($myself, $messageid, 0);

    if ($ret=="postboxclick")
    return;

	if ($ret=="postboxuser" && $config->enablepostbox)
		$task = "postboxuser";
	elseif($ret=='archive' && $config->allowarchive)
		$task = "archive";
    else
        $task="inbox";

    $addlink = $recip ? "&recip=".(int)$recip : "";

	if(!$limit && !$limitstart) {
		$redirecturl="index.php?option=com_uddeim&task=".$task."&Itemid=".$item_id.$addlink;
	} else {
		$redirecturl="index.php?option=com_uddeim&task=".$task."&Itemid=".$item_id.$addlink."&limit=".$limit."&limitstart=".$limitstart;
	}
	uddeJSEFredirect($redirecturl);
}

function uddeIMmarkFlagged($myself, $messageid, $limit, $limitstart, $item_id, $recip, $ret, $config) {

    uddeIMupdateFlagged($myself, $messageid, 1);

    if ($ret=="postboxclick")
    return;

	if ($ret=="postboxuser" && $config->enablepostbox)
		$task = "postboxuser";
	elseif($ret=='archive' && $config->allowarchive)
		$task = "archive";
    else
        $task="inbox";

    $addlink = $recip ? "&recip=".(int)$recip : "";

	if(!$limit && !$limitstart) {
		$redirecturl="index.php?option=com_uddeim&task=".$task."&Itemid=".$item_id.$addlink;
	} else {
		$redirecturl="index.php?option=com_uddeim&task=".$task."&Itemid=".$item_id.$addlink."&limit=".$limit."&limitstart=".$limitstart;
	}
	uddeJSEFredirect($redirecturl);
}

function uddeIMreportSpam($myself, $item_id, $messageid, $recip, $ret, $limit, $limitstart, $config, $reason = '') {
	// the link is hidden when reporting is switched off, but an old address can still be opened
	if (!$config->reportspam) {
		uddeIMshowNotice(_UDDEIM_VIOLATION);
		return;
	}

	// read message $messageid
	$displaymessages = uddeIMselectInboxMessage($myself, $messageid, $config);
	if (count($displaymessages)<1) {
		uddeIMshowNoMessageAccess((int) $item_id);
		return;
	}
	if (!uddeIMgetSpamStatus($messageid)) {
		$displaymessage = $displaymessages[0];
		Reports::add($displaymessage, (string)$reason, $config);
		uddeIMnotifySpam($myself, $item_id, $displaymessage->fromid, $displaymessage->toid, $config, $displaymessage->publicname, (string)$reason);
		Factory::getApplication()->enqueueMessage(Text::_('COM_UDDEIM_REPORT_SENT'));
	}

	$addlink = "";
	if ($recip)
		$addlink = "&recip=".(int)$recip;

	$task = "inbox";
	if ($ret=="postboxuser")
		$task = "postboxuser";

	if(!$limit && !$limitstart) {
		$redirecturl="index.php?option=com_uddeim&task=".$task."&Itemid=".$item_id.$addlink;
	} else {
		$redirecturl="index.php?option=com_uddeim&task=".$task."&Itemid=".$item_id.$addlink."&limit=".$limit."&limitstart=".$limitstart;
	}
	uddeJSEFredirect($redirecturl);
}

function uddeIMunreportSpam($myself, $item_id, $messageid, $recip, $ret, $limit, $limitstart, $config) {
	uddeIMdeleteReport($myself, $messageid);
	Factory::getApplication()->enqueueMessage(Text::_('COM_UDDEIM_REPORT_RECALLED'));

	$addlink = "";
	if ($recip)
		$addlink = "&recip=".(int)$recip;

	$task = "inbox";
	if ($ret=="postboxuser")
		$task = "postboxuser";

	if(!$limit && !$limitstart) {
		$redirecturl="index.php?option=com_uddeim&task=".$task."&Itemid=".$item_id.$addlink;
	} else {
		$redirecturl="index.php?option=com_uddeim&task=".$task."&Itemid=".$item_id."&limit=".$limit."&limitstart=".$limitstart.$addlink;
	}
	uddeJSEFredirect($redirecturl);
}



function uddeIMnotifySpam($myself, $item_id, $fromid, $toid, $config, $publicname = '', $reason = 0) {
	$db = uddeIMgetDatabase();
	$mosConfig_sitename = uddeIMgetSitename();
	$pathtosite  = uddeIMgetPath('live_site');

	if(!$config->emailtrafficenabled) {
		return;
	}
	if(!$config->allowemailnotify) {
		return;
	}

	getAdditonalGroups($add_special, $add_admin, $config);
	$sql="SELECT DISTINCT u.id FROM (`#__users` AS u INNER JOIN `#__user_usergroup_map` AS um ON u.id=um.user_id)
			INNER JOIN `#__usergroups` AS g ON um.group_id=g.id
			WHERE u.block=0 AND g.id IN (".uddeIMwithSubGroups("7,8".$add_admin).")";
	$db->setQuery($sql);
	$receivers = $db->loadObjectList();
	// no e-mail to the person who is reported
	$receivers = array_filter($receivers, static function ($receiver) use ($fromid) { return (int)$receiver->id !== (int)$fromid; });
	if (!count($receivers) || !Reports::countMail((int)$toid)) {
		return;
	}
	$reasontext = $reason !== '' ? Reports::reasonText($reason) : '-';

	foreach($receivers as $receiver) {
		// the admin
		$var_toid = $receiver->id;
		$var_toname = uddeIMgetNameFromID($var_toid, $config);
		$var_tomail = uddeIMgetEMailFromID($var_toid, $config);
		if(!$var_tomail)
			continue;
		if (!$var_toname)
			$var_toname = "Anonymous";

		// a guest or a deleted user has no name in the user table
		$sname = uddeIMevaluateUsername(uddeIMgetNameFromID($fromid, $config), $fromid, $publicname);
		$dname = uddeIMgetNameFromID($toid, $config);

		$var_body = _UDDEIM_BODY_SPAMREPORT;
		$var_body = str_replace("%livesite%", $pathtosite, $var_body);
		$var_body = str_replace("%you%", $var_toname, $var_body);
		$var_body = str_replace("%fromuser%", $sname, $var_body);
		$var_body = str_replace("%touser%", $dname, $var_body);
		$var_body = str_replace("%reason%", $reasontext, $var_body);
		$var_body = str_replace("%site%", $mosConfig_sitename, $var_body);

		$subject = _UDDEIM_SUBJECT_SPAMREPORT;
		$subject = str_replace("%livesite%", $pathtosite, $subject);
		$subject = str_replace("%you%", $var_toname, $subject);
		$subject = str_replace("%fromuser%", (string)$sname, $subject);
		$subject = str_replace("%touser%", (string)$dname, $subject);
		$subject = str_replace("%reason%", $reasontext, $subject);
		$subject = str_replace("%site%", $mosConfig_sitename, $subject);

		$replyto = $var_tomail;
		$replytoname = "";

		$values = ['%you%' => $var_toname, '%fromuser%' => (string)$sname, '%touser%' => (string)$dname, '%reason%' => (string)$reasontext, '%site%' => $mosConfig_sitename];
		[$subject, $var_body, $html] = MailLayout::compose('report', $values, ['url' => $pathtosite."/administrator/index.php?option=com_uddeim&view=reports"], $subject, $var_body, $config);

		if(uddeIMsendmail($config->emn_sendername, $config->emn_sendermail, $var_toname, $var_tomail, $subject, $var_body, $replyto, $replytoname, "", $config, $html)) {
			//
		}
	}
}

/** The search of the current user, or null when searching is switched off. */
function uddeIMgetSearch($myself, $config): ?MessageSearch {
	if (!$config->enablesearch || !$myself)
		return null;

	return new MessageSearch(uddeIMgetDatabase(), (int)$myself, $config, (string)Factory::getApplication()->getUserState('com_uddeim.search', ''));
}

/** Search bar above a message list. $link holds the other parameters of the list, $boxes the boxes it shows. */
function uddeIMprintSearch(?MessageSearch $search, $task, $item_id, $count, $link, array $boxes, ?int $partner, $config) {
	if (!$search || (!$count && !$search->isActive()))
		return;

	Factory::getApplication()->getLanguage()->load('com_uddeim', JPATH_SITE.'/components/com_uddeim');
	Factory::getApplication()->getDocument()->getWebAssetManager()->addInlineStyle(
		'#uddeim-search { margin: 0.5em 0; } #uddeim-search form { display: flex; flex-wrap: wrap; gap: 0.5em; margin: 0 0 0.5em; }'
		.' #uddeim-search .input-group { width: auto; flex: 0 1 22em; }');

	echo uddeIMrenderLayout('search.bar', [
		'search' => $search,
		'action' => uddeIMsefRelToAbs("index.php?option=com_uddeim&task=".$task."&Itemid=".$item_id.$link),
		'count'  => (int)$count,
		'result' => $task == 'postbox' ? 'COM_UDDEIM_SEARCH_N_CONVERSATIONS' : 'COM_UDDEIM_SEARCH_N_RESULTS',
		'locked' => $search->isActive() ? $search->countLocked($boxes, $partner) : 0,
	], $config);
}

function uddeIMshowNoMessage($type, $filter_user, $filter_unread, $filter_flagged) {
	if ($filter_user || $filter_unread || $filter_flagged) {
		echo "<div id='uddeim-overview'><p><b>";
		switch($type) {
			case 'postbox':	// $user = ($filter_unread ? _UDDEIM_NOMESSAGES2_UNFR_FILTERED : _UDDEIM_NOMESSAGES2_FR_FILTERED);
							$user = _UDDEIM_NOMESSAGES3_FILTERED;
							$box  = _UDDEIM_NOMESSAGES_FILTERED_POSTBOX;
							break;
			case 'inbox':	// $user = ($filter_unread ? _UDDEIM_NOMESSAGES2_UNFR_FILTERED : _UDDEIM_NOMESSAGES2_FR_FILTERED);
							$user = _UDDEIM_NOMESSAGES3_FILTERED;
							$box  = _UDDEIM_NOMESSAGES_FILTERED_INBOX;
							break;
			case 'outbox':	// $user = ($filter_unread ? _UDDEIM_NOMESSAGES2_UNTO_FILTERED : _UDDEIM_NOMESSAGES2_TO_FILTERED);
							$user = _UDDEIM_NOMESSAGES3_FILTERED;
							$box  = _UDDEIM_NOMESSAGES_FILTERED_OUTBOX;
							break;
			case 'archive':	// $user = ($filter_unread ? _UDDEIM_NOMESSAGES2_UNFR_FILTERED : _UDDEIM_NOMESSAGES2_FR_FILTERED);
							$user = _UDDEIM_NOMESSAGES3_FILTERED;
							$box  = _UDDEIM_NOMESSAGES_FILTERED_ARCHIVE;
							break;
		}
		$text = sprintf($user, $box);
		echo $text;
		echo "</b></p></div>\n";
	} else {
		switch($type) {
			case 'postbox':	$text = _UDDEIM_NOMESSAGES_POSTBOX;
							break;
			case 'inbox':	$text = _UDDEIM_NOMESSAGES_INBOX;
							break;
			case 'outbox':	$text = _UDDEIM_NOMESSAGES_OUTBOX;
							break;
			case 'archive':	$text = _UDDEIM_ARC_SAVED_NONE_2;
							break;
		}
		echo "<div id='uddeim-overview'><p><b>".$text."</b></p></div>\n";
	}
}

// *****************************************************************************************

// Opening the inbox only cleans up when no scheduled task does it, and at most once an hour. The cache of Joomla
// remembers the last time, also when caching is switched off. When nothing can be stored, there is no pause.
function uddeIMisCleanupDue(string $part): bool {
	try {
		$cache = Factory::getContainer()->get(\Joomla\CMS\Cache\CacheControllerFactoryInterface::class)
			->createCacheController('output', ['defaultgroup' => 'com_uddeim', 'caching' => true, 'lifetime' => 60]);
		if ($cache->get('cleanup.'.$part) !== false)
			return false;
		$cache->store(time(), 'cleanup.'.$part);
	} catch (\Throwable $e) {
		// Without a cache the clean-up is not limited to once an hour.
	}
	return !uddeIMhasCleanupTask($part);
}

// Is there a Joomla scheduled task that does this clean-up? A task that failed, or that is more than a day late, does not
// count: the scheduler of the site is then not working, and the inbox has to take over.
function uddeIMhasCleanupTask(string $part): bool {
	if (!\Joomla\CMS\Plugin\PluginHelper::isEnabled('task', 'uddeim'))
		return false;
	try {
		$db = uddeIMgetDatabase();
		$db->setQuery("SELECT COUNT(*) FROM `#__scheduler_tasks` WHERE type=".$db->quote('uddeim.'.$part)
			." AND state=1 AND last_exit_code=0 AND next_execution>".$db->quote(gmdate('Y-m-d H:i:s', time()-86400)));
		return (int)$db->loadResult()>0;
	} catch (\Throwable $e) {
		return false;
	}
}

function uddeIMpruneMessages($myself, $item_id, $my_gid, $task, $config) {
	$my_gid = $config->usergid;
	if ($config->adminignitiononly>0) {
		if (!uddeIMisAdmin($my_gid) && !uddeIMisAdmin2($my_gid, $config)) {
			uddeIMshowNotice(_UDDEIM_VIOLATION);
			return;
		}
	}
	// Finding the reminders takes long with many messages, so not at every visit to the inbox.
	if ($task=="prune" || uddeIMisCleanupDue("messages")) {
		uddeIMdoPrune($config);
		uddeIMreminderDispatch($item_id, $config);		// process forgetmenot emails
	}

	if ($task=="prune") {
		$mosmsg=_UDDEIM_PRUNED;
		uddeJSEFredirect("index.php?option=com_uddeim&task=inbox&Itemid=".$item_id, $mosmsg);
	}
}

function uddeIMpruneFiles($myself, $item_id, $my_gid, $task, $config) {
	$my_gid = $config->usergid;
	if ($config->fileadminignitiononly>0) {
		if (!uddeIMisAdmin($my_gid) && !uddeIMisAdmin2($my_gid, $config)) {
			uddeIMshowNotice(_UDDEIM_VIOLATION);
			return;
		}
	}
	if ($task=="fileprune" || uddeIMisCleanupDue("files"))
		uddeIMdoFilePrune($config);

	if ($task=="fileprune") {
		$mosmsg=_UDDEIM_PRUNED;
		uddeJSEFredirect("index.php?option=com_uddeim&task=inbox&Itemid=".$item_id, $mosmsg);
	}
}

// *****************************************************************************************

/**
 * Sends the forgetmenot e-mails, not too many at once. The users who waited longest come first, so that the others
 * get their e-mail in the next runs.
 *
 * @param int $max most e-mails in one run
 */
function uddeIMreminderDispatch($item_id, $config, int $max = 25) {
	if (!$config->emailtrafficenabled || !$config->longwaitingemail || $config->longwaitingdays<=0)
		return;

	$database = uddeIMgetDatabase();
	$rightnow = uddetime($config->timezone);
	$next = (int)$config->longwaitingdays*86400;
	// Only messages before "$sincewhen", to users that still exist. A user who never opened uddeIM may have
	// no record in #__uddeim_emn yet, so no reminder was sent.
	$sincewhen = $rightnow-$next;
	$sql = "SELECT r.mid, r.toid, m.cryptmode FROM ("
		 . "SELECT min(a.id) AS mid, a.toid, COALESCE(min(c.remindersent),0) AS remindersent "
		 . "FROM `#__uddeim` AS a "
		 . "INNER JOIN `#__users` AS b ON a.toid=b.id "
		 . "LEFT JOIN `#__uddeim_emn` AS c ON a.toid=c.userid "
		 . "WHERE "
		 . "a.toread=0 AND a.totrash=0 AND a.`delayed`=0 AND b.block=0 AND COALESCE(c.locked,0)=0".uddeIMnotExpired('a.')." AND "
		 // automatic messages, such as the notices of the forum: nobody waits for an answer
		 . "NOT (a.fromid=0 AND a.systemflag=1) AND "
		 . "a.datum<".$sincewhen." AND a.datum>".(int)$config->forgetmenotstart." AND "
		 . "COALESCE(c.remindersent,0)<".$sincewhen." "
		 . "GROUP BY a.toid) AS r "
		 // the link in the e-mail depends on the encryption of this message
		 . "INNER JOIN `#__uddeim` AS m ON m.id=r.mid "
		 . "ORDER BY r.remindersent, r.mid";
	$database->setQuery($sql, 0, $max);
	$castaways = $database->loadObjectList() ?: [];

	// A slow mail server must not keep a visitor waiting, or stop the scheduled task halfway.
	$stop = microtime(true)+15;
	foreach($castaways as $castaway) {
		// =1 means: send forgetmenot message, fromid=0 uses sysmessage as sender name
		$mailed = uddeIMdispatchEMN($castaway->mid, $item_id, $castaway->cryptmode, 0, $castaway->toid, "", 1, $config);
		// Try a failed address again after a day. Without this, the same users would come first
		// every time, and the others would never get a reminder.
		if (!intval($mailed)) {
			if (!uddeIMexistsEMN($castaway->toid))
				uddeIMinsertEMNdefaults($castaway->toid, $config);
			uddeIMupdateEMNreminder($castaway->toid, $rightnow - $next + 86400);
		}
		if (microtime(true)>$stop)
			break;
	}
}

/** The text of a message for an e-mail, which is plain text: without BB codes, a link keeps its address. */
function uddeIMgetPlainMailText(string $text): string {
	require_once(uddeIMgetPath('user').'/bbparser.php');
	$text = \Uddeim\Component\Uddeim\Site\Service\MessageReference::quoteToPlainText($text);
	// An e-mail needs the full address of a page of this site.
	$text = preg_replace('/\A\[topurl=(?=index\.php\?)/', '[topurl='.\Joomla\CMS\Uri\Uri::root(), $text);
	$text = preg_replace('/\[(top|)url=([^\]]*)\](.*?)\[\/\1url\]/si', '$3 ($2)', $text);
	return (string) uddeIMbbcode_strip($text);
}

// $emn_option = 1 : forgotmenot message
// $emn_option = 2 : force include message text into message
function uddeIMdispatchEMN($var_msgid, $item_id, $cryptmode, $var_fromid, $var_toid, $var_message, $emn_option, $config, $publicname = "") {
	$mosConfig_sitename = uddeIMgetSitename();
	$pathtosite  = uddeIMgetPath('live_site');

	// if e-mail traffic stopped, don't send.
	if(!$config->emailtrafficenabled) {
		return;
	}
	// This user cannot open the message, so no e-mail about it and certainly not its text.
	if (uddeIMisKeptOut((int)$var_toid, $config)) {
		return;
	}

	if ($var_fromid>0) {
		$var_fromname = uddeIMgetNameFromID($var_fromid, $config);
		if (!$var_fromname)
			$var_fromname=$config->sysm_username;
	} else {
		$var_fromname = $publicname ? $publicname : $config->sysm_username;
	}

	$var_toname = uddeIMgetNameFromID($var_toid, $config);
	$var_tomail = uddeIMgetEMailFromID($var_toid, $config);

	if(!$var_tomail)
		return;
	if (!$var_toname)
		$var_toname = "Anonymous";

	// Absolute site link for plain text, also when a held message is delivered from the administrator.
	$msglink = "";
	if ($cryptmode==2 || $cryptmode==4) {			// Message is encrypted, so go to enter password page
		if ($config->dontsefmsglink)
			$msglink = $pathtosite."/index.php?option=com_uddeim&task=showpass&Itemid=".$item_id."&messageid=".$var_msgid;
		else
			$msglink = Route::link("site", "index.php?option=com_uddeim&task=showpass&Itemid=".$item_id."&messageid=".$var_msgid, false, Route::TLS_IGNORE, true);
	} else {							// normal message
		if ($config->dontsefmsglink)
			$msglink = $pathtosite."/index.php?option=com_uddeim&task=show&Itemid=".$item_id."&messageid=".$var_msgid;
		else
			$msglink = Route::link("site", "index.php?option=com_uddeim&task=show&Itemid=".$item_id."&messageid=".$var_msgid, false, Route::TLS_IGNORE, true);
	}

	$values = ['%you%' => $var_toname, '%user%' => $var_fromname, '%site%' => $mosConfig_sitename];
	if($emn_option==1) {
		$mailtype = 'reminder';
		$var_body = _UDDEIM_EMN_FORGETMENOT;
		$var_body = str_replace("%livesite%", $pathtosite, $var_body);
		$var_body = str_replace("%you%", $var_toname, $var_body);
		$var_body = str_replace("%site%", $mosConfig_sitename, $var_body);
		$var_body = str_replace("%msglink%", $msglink, $var_body);
	} else {
		// The text of a message with a password is only shown after entering the password, so never in an e-mail.
		$haspassword = $cryptmode==2 || $cryptmode==4;
		if (!$haspassword && ($config->emailwithmessage==1 || $emn_option==2)) {
			$var_message = uddeIMgetPlainMailText($var_message);
			$mailtype = 'message';
			$values['%pmessage%'] = $var_message;
			$var_body = _UDDEIM_EMN_BODY_WITHMESSAGE;
			$var_body = str_replace("%livesite%", $pathtosite, $var_body);
			$var_body = str_replace("%you%", $var_toname, $var_body);
			$var_body = str_replace("%site%", $mosConfig_sitename, $var_body);
			$var_body = str_replace("%msglink%", $msglink, $var_body);
			$var_body = str_replace("%user%", $var_fromname, $var_body);
			$var_body = str_replace("%pmessage%", $var_message, $var_body);
		} else {
			$mailtype = 'notice';
			$var_body = _UDDEIM_EMN_BODY_NOMESSAGE;
			$var_body = str_replace("%livesite%", $pathtosite, $var_body);
			$var_body = str_replace("%you%", $var_toname, $var_body);
			$var_body = str_replace("%site%", $mosConfig_sitename, $var_body);
			$var_body = str_replace("%msglink%", $msglink, $var_body);
			$var_body = str_replace("%user%", $var_fromname, $var_body);
		}
	}

	$subject = _UDDEIM_EMN_SUBJECT;
	$subject = str_replace("%livesite%", $pathtosite, $subject);
	$subject = str_replace("%site%", $mosConfig_sitename, $subject);
	$subject = str_replace("%you%", $var_toname, $subject);
	$subject = str_replace("%user%", $var_fromname, $subject);

	$replyto = $var_tomail;
	$replytoname = "";

	[$subject, $var_body, $html] = MailLayout::compose($mailtype, $values, ['url' => $msglink, 'userId' => $var_fromid, 'itemId' => $item_id], $subject, $var_body, $config);

    $mailphp=uddeIMsendmail($config->emn_sendername,$config->emn_sendermail,$var_toname,$var_tomail,$subject,$var_body,$replyto,$replytoname,"", $config, $html);

    if(substr($mailphp,0,1) == '1'){  //sent is ok
       	// set the remindersent status of this user to true
		if(!uddeIMexistsEMN($var_toid))
			uddeIMinsertEMNdefaults($var_toid, $config);
		uddeIMupdateEMNreminder($var_toid, uddetime($config->timezone));
        return $mailphp;
	}
    else {
        return $mailphp; // Propagate failure status to the message sender UI.
        }
}

// *****************************************************************************************

function uddeIMreplyquoteMarkup($string, $quotedivider) {
	if (stristr($string, $quotedivider)) {
		$msgparts = explode($quotedivider, $string, 2);
		if($msgparts[1]) {
			$string=$msgparts[0]."<div class='uddeim-replyquote'>".$quotedivider.$msgparts[1]."</div>";
		}
	}
	return $string;
}

function uddeIMteaser($ofwhat, $howlong, $quotedivider, $utf8) {
	$msgparts=explode($quotedivider, $ofwhat, 2);
	// An answer written below the quote: show that text instead of nothing.
	if (trim($msgparts[0]) === '' && isset($msgparts[1])) {
		$msgparts[0] = trim(str_replace($quotedivider, '', $msgparts[1]));
	}
	$words=explode(" ", $msgparts[0]);
	$howmanywords=count($words);
	$x=0;
	if (!$howlong)
		$howlong=10;
	$trailstring="";
	if (uddeIM_utf8_strlen($utf8,$msgparts[0])>$howlong) {
		$howlong = $howlong-3;
		$trailstring = "...";
	}
	$construct="";
	if (uddeIM_utf8_strlen($utf8,$words[0])>$howlong) {
		$construct = uddeIM_utf8_substr($utf8, $words[0], 0, $howlong);
	} else {
		for($x=0; $x < $howmanywords; $x++) {
			$posslen = uddeIM_utf8_strlen($utf8,$construct) + uddeIM_utf8_strlen($utf8,$words[$x]);
			if ($posslen<=$howlong) {
				$construct .= " ".$words[$x];
			} else {
				break;
			}
		}
	}
	$construct .= $trailstring;
	$construct = ltrim($construct);
	if (empty($construct))
		$construct="...";
	return $construct;
}

function uddeIMarrowReplace($shownav, $config) {
	$icons = [
		'icon_end.gif'   => ['&raquo;', '&gt;&gt;'],
		'icon_start.gif' => ['&laquo;', '&lt;&lt;'],
		'icon_prev.gif'  => ['&lt;'],
		'icon_next.gif'  => ['&gt;'],
	];
	foreach ($icons as $file => $arrows) {
		if (uddeIMimageOverride($file) || uddeIMfileExists('/components/com_uddeim/templates/'.$config->templatedir.'/images/'.$file)) {
			$shownav = str_replace($arrows, "<img src='".uddeIMimageUrl($file, $config)."' border='0' alt='' />", $shownav);
		}
	}
	return $shownav;
}

/** Replace every entry of the badwords list with "***". The entries are plain text, separated by ";". */
function uddeIMreplaceBadwords(string $text, $config): string {
	$patterns = [];
	foreach (explode(';', (string) $config->badwords) as $word) {
		$word = trim($word);
		if ($word !== '')		// an empty entry (e.g. a trailing semicolon) would match every message
			$patterns[] = $config->badwordswhole ? '/(?<![\p{L}\p{N}])'.preg_quote($word, '/').'(?![\p{L}\p{N}])/iu' : '/'.preg_quote($word, '/').'/i';
	}
	return $patterns ? (string) (preg_replace($patterns, '***', $text) ?? $text) : $text;
}

function uddeIMRemoveXSS($val) {
//	$aAllowedTags = array();
//	$aDisabledAttributes = array('onclick', 'ondblclick', 'onkeydown', 'onkeypress', 'onkeyup', 'onload', 'onmousedown', 'onmousemove', 'onmouseout', 'onmouseover', 'onmouseup', 'onunload');
	// remove tags
//    $val = strip_tags($val, implode('', $aAllowedTags));
	// remove events
//	$val = preg_replace('/<(.*?)>/ie', "'<' . preg_replace(array('/javascript:[^\"\']*/i', '/(" . implode('|', $aDisabledAttributes) . ")=[\"\'][^\"\']*[\"\']/i', '/\s+/'), array('', '', ' '), stripslashes('\\1')) . '>'", $val);

	// Actually this function does nothing. I added it to add some special anti XSS code later...
	return $val;
}

/**
 * Returns a value as a JavaScript string literal, quotes included.
 * It is safe inside a script element; inside an HTML attribute it also needs htmlspecialchars().
 */
function uddeIMjsString($value) {
	return json_encode((string)$value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}

/**
 * Names for the suggestions while typing: at most 20 that contain, or start with, the typed text.
 * Hidden users and members of blocked groups are left out.
 *
 * @param int $myself id of the user. Guests get no names.
 */
function uddeIMcompleteUserName($myself, $config, string $term): array {
	if (!$myself)
		return [];

	$db = uddeIMgetDatabase();
	$my_gid = $config->usergid;
	// The "light" script is case sensitive.
	$like = ($config->autocompleter==2 ? " COLLATE utf8mb4_bin" : "")
		." LIKE ".$db->quote(($config->searchinstring ? '%' : '').addcslashes($term, '\\%_').'%');
	$name = uddeIMrecipientNameSQL('u', $config);
	$where = " AND ".$name.$like;

	// Looking for users with the same name is slow, so first leave out the users who cannot match.
	if ($config->realnames)
		$where = " AND CONCAT(u.name, ' (', u.username, ')')".$like.$where;

	if ($config->hideusers && !uddeIMisAdmin($my_gid) && !uddeIMisAdmin2($my_gid, $config))
		$where .= " AND u.id NOT IN (".uddeIMquoteSmart($config->hideusers).")";

	if ($config->blockgroups && uddeIMisReggedOnly($my_gid, $config))
		$where .= " AND NOT EXISTS (SELECT 1 FROM `#__user_usergroup_map` AS x WHERE x.user_id=u.id AND x.group_id IN (".uddeIMquoteSmart($config->blockgroups)."))";

	$rule = (new GroupRules($config, (int)$myself, $my_gid))->condition('u.id');
	if ($rule)
		$where .= " AND ".$rule;

	$sql = "SELECT DISTINCT u.id, ".$name." AS displayname FROM (`#__users` AS u INNER JOIN `#__user_usergroup_map` AS um ON u.id=um.user_id)
			INNER JOIN `#__usergroups` AS g ON um.group_id=g.id
			WHERE u.block=0 AND u.id<>".(int)$myself.$where." ORDER BY displayname";

	$db->setQuery($sql, 0, 20);
	return array_column($db->loadAssocList(), 'displayname');
}

function uddeIMdoAutocomplete($config,$myself) {
	$pathtosite  = uddeIMgetPath('live_site');
	$sep = $config->separator==1 ? ";" : ",";
	$start = max(1, (int)$config->autocompletestart);

	if ($config->autocompleter!=1 && $config->autocompleter!=2)    // set to not use
		return;

	// The names are not in the page. The server looks for them while the user types.
	?>
	<script>
	const uddeIMfindNames = (function () {
		const input = document.getElementById("input_to_name");
		const url = <?php echo uddeIMjsString($pathtosite."/index.php?option=com_uddeim&task=autocomplete&format=raw&term="); ?>;
		let timer, latest = 0;

		// Calls show(names) after a short pause in typing, unless the text changed or the user left the field. An empty text stops the search.
		return function (term, show) {
			const current = ++latest;
			clearTimeout(timer);
			if (term === "") return;
			timer = setTimeout(function () {
				fetch(url + encodeURIComponent(term), {credentials: "same-origin"})
					.then(response => response.ok ? response.json() : [])
					.then(names => { if (current === latest && document.activeElement === input) show(names); })
					.catch(() => {});
			}, 200);
		};
	})();
	</script>
	<?php

	if ($config->autocompleter==1) {  // case insensitive, multiple input, load js
		// The number makes the browser load the new file after an update.
		uddeIMaddScript($pathtosite."/components/com_uddeim/js/autocompleterW3.js?2");
	?>
	<script>
	autocomplete(document.getElementById("input_to_name"), uddeIMfindNames, <?php echo json_encode(_UDDEADM_SEPERROR.$sep.($config->separator ? _UDDEADM_SEP1 : _UDDEADM_SEP), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>, '<?php echo $sep; ?>', <?php echo $start; ?>);
	</script>
	<?php }

	if ($config->autocompleter==2) {   // light, but case sensitive, complete js here
	?>
	<ul id='autocompleter-choices' class='autocompleter-choices' style='width: 200px; z-index: 42; display:none; '></ul>
	<script>
	(function () {
		const input = document.getElementById("input_to_name");
		const list = document.getElementById("autocompleter-choices");

		function show(names) {
			list.replaceChildren(...names.map(function (name) {
				const item = document.createElement("li");
				item.textContent = name;
				return item;
			}));
			list.style.display = names.length ? "block" : "none";
		}

		input.addEventListener("input", function () {
			show([]);
			uddeIMfindNames(input.value.length >= <?php echo $start; ?> ? input.value : "", show);
		});
		list.addEventListener("click", function (event) {
			const item = event.target.closest("li");
			if (item) {
				input.value = item.textContent;
				show([]);
			}
		});
	})();
	</script>
	<?php }
}

function uddeIMdoSmileysExHeight($config) {
	$pathtouser  = uddeIMgetPath('user');
	$pathtosite  = uddeIMgetPath('live_site');
	$num = 0;
	if ($config->allowsmile) {
		$picfolder = "animated-extended";
		$testpath2 = $pathtouser."/templates/images/".$picfolder;
		if ($config->animated && $config->animatedex && is_dir($testpath2)) {
			$smileys = $testpath2."/";
			$folder=opendir ($smileys);
			while ($file = readdir ($folder))
				if($file != "." && $file != ".." && (substr($file, strrpos($file, '.'))=='.gif'))
					$num++;
			closedir($folder);
		}
	}
	$height = 44*($num/8);		// 8 smileys per line
	if ($height<160)
		$height=160;
	return $height;
}

function uddeIMdoSmileysEx($config) {
	$pathtouser  = uddeIMgetPath('user');
	$pathtosite  = uddeIMgetPath('live_site');
	$num = 0;
	if ($config->allowsmile) {
		$picfolder = "animated-extended";
		$testpath2 = $pathtouser."/templates/images/".$picfolder;
		if ($config->animated && $config->animatedex && is_dir($testpath2)) {
			// Extended Animated Emoticons
			$smileys   = $testpath2."/";

			echo("\n<script type=\"text/javascript\"><!--\n");
			echo("function uddeimWindowOpen (title, par) {\n");
			echo("  uddeimWindow = window.open(\"\", title, par);\n");
			echo("  uddeimWindow.document.writeln(\"<html><head><title>uddeIM<\/title>");

			$css = uddeIMstylesheetUrl($config);
			if ($css) {
				echo "<link rel='stylesheet' href='".$css."' type='text/css' />";
			}
			echo("<\/head><body>");
			echo("<div id='uddeim-smileybox-popup'>");
			echo("<table border='1' cellpadding='2' cellspacing='0'>");

			$maxcols = 8;
			unset($ff);
			$folder=opendir ($smileys);
			while ($file = readdir ($folder)) {
				if($file != "." && $file != ".." && (substr($file, strrpos($file, '.'))=='.gif')) {
					$ext = strrchr($file, '.');
					if($ext !== false) {
						$noextname = substr($file, 0, -strlen($ext));
					} else {
						$noextname = $file;
					}
					$ff[$noextname] = $file;
				}
			}
			closedir($folder);
			ksort($ff);
			reset($ff);
			foreach($ff as $key => $value){
				$name = ":".$key.": ";
				$file = $value;
				if (!($num % $maxcols)) {
					echo("<tr>");
				}
				$uc2 = ($config->showtextcounter && $config->maxlength) ? "window.opener.textCount(window.opener.document.sendeform.pmessage,window.opener.document.sendeform.characterstyped,".$config->maxlength.");" : "";
				echo ("<td><img style='cursor: pointer;' onclick='window.opener.emo(\\\"".$name."\\\"); ".$uc2." return false;' src='".$pathtosite."/components/com_uddeim/templates/images/".$picfolder."/".$file."' alt='".$file."' title='".$file."' /><\/td>");
				$num++;
				if (!($num % $maxcols)) {
					echo("<\/tr>");
				}
			}
			while ($num % $maxcols) {
				echo ("<td>&nbsp;<\/td>");
				$num++;
			}
			if ($num % $maxcols) {
				echo("<\/tr>");
			}
			echo("<\/table>");
			echo("<\/div>");
			echo("<\/body><\/html>\");\n");
			echo("uddeimWindow.document.close();\n");
			echo("uddeimWindow.focus();\n");
			echo("}\n");
			echo("-->\n");
			echo("</script>\n");
		}
	}
	return $num;
}

function uddeIMdoBB($config) {
	if ($config->allowbb) {
		$wa = Factory::getApplication()->getDocument()->getWebAssetManager();
		// Joomla registers the assets of a component only for pages in the format html.
		$wa->getRegistry()->addExtensionRegistryFile('com_uddeim');
		$wa->useScript('com_uddeim.formatting')->useStyle('com_uddeim.formatting');
		echo LayoutHelper::render('compose.formatting', [
			'links'     => $config->allowbb > 1,
			'maxLength' => max(0, (int) $config->maxlength),
			'theme'     => (string) $config->templatedir,
		], null, ['component' => 'com_uddeim', 'client' => 0]);
	}
}

function uddeIMdoSmileys($config, $num) {
	$pathtouser  = uddeIMgetPath('user');
	//$pathtosite  = uddeIMgetPath('live_site');
    $iconpath = uddeIMgetPath('live_site').'/components/com_uddeim/templates/';

	if ($config->allowsmile) {
		$uc = ($config->showtextcounter && $config->maxlength) ? "textCount(document.sendeform.pmessage,document.sendeform.characterstyped,".$config->maxlength.");" : "";
		$testpath1 = $pathtouser."/templates/images/animated";
		$picfolder = "animated-extended";
		$testpath2 = $pathtouser."/templates/images/".$picfolder;
		$icon_folder = "images";
		if ($config->animated && is_dir($testpath1))
			$icon_folder = "images/animated";
        $iconpath .= $icon_folder;
	?>
		<div id='uddeim-smileybox'>
			<table border='0' cellpadding='2' cellspacing='0'>
				<tr>
					<td><img style="cursor: pointer;" onclick="emo(':) '); <?php echo $uc; ?> return false;" src="<?php echo $iconpath; ?>/emoticon_smile.gif" alt=":)" title=":)" /></td>
					<td><img style="cursor: pointer;" onclick="emo(':( '); <?php echo $uc; ?> return false;"  src="<?php echo $iconpath; ?>/emoticon_sad.gif" alt=":(" title=":(" /></td>
					<td><img style="cursor: pointer;" onclick="emo(':P '); <?php echo $uc; ?> return false;"  src="<?php echo $iconpath; ?>/emoticon_tongue.gif" alt=":P" title=":P" /></td>
					<td><img style="cursor: pointer;" onclick="emo(':x '); <?php echo $uc; ?> return false;"  src="<?php echo $iconpath; ?>/emoticon_crossed.gif" alt=":x" title=":x" /></td>
					<td><img style="cursor: pointer;" onclick="emo(':angry: '); <?php echo $uc; ?> return false;"  src="<?php echo $iconpath; ?>/emoticon_angry.gif" alt=":angry:" title=":angry:" /></td>
					<td><img style="cursor: pointer;" onclick="emo(':blush: '); <?php echo $uc; ?> return false;"  src="<?php echo $iconpath; ?>/emoticon_blush.gif" alt=":blush:" title=":blush:" /></td>
					<td><img style="cursor: pointer;" onclick="emo('B) '); <?php echo $uc; ?> return false;"  src="<?php echo $iconpath; ?>/emoticon_cool.gif" alt="B)" title="B)" /></td>
					<td><img style="cursor: pointer;" onclick="emo(':* '); <?php echo $uc; ?> return false;"  src="<?php echo $iconpath; ?>/emoticon_heart.gif" alt=":*" title=":*" /></td>
					<td><img style="cursor: pointer;" onclick="emo(':kiss: '); <?php echo $uc; ?> return false;"  src="<?php echo $iconpath; ?>/emoticon_kiss.gif" alt=":kiss:" title=":kiss:" /></td>
					<td><img style="cursor: pointer;" onclick="emo(':laugh: '); <?php echo $uc; ?> return false;"  src="<?php echo $iconpath; ?>/emoticon_laughing.gif" alt=":laugh:" title=":laugh:" /></td>
					<td><img style="cursor: pointer;" onclick="emo(':ohmy: '); <?php echo $uc; ?> return false;"  src="<?php echo $iconpath; ?>/emoticon_shocked.gif" alt=":ohmy:" title=":ohmy:" /></td>
					<td><img style="cursor: pointer;" onclick="emo(';) '); <?php echo $uc; ?> return false;"  src="<?php echo $iconpath; ?>/emoticon_wink.gif" alt=";)" title=";)" /></td>
					<td><img style="cursor: pointer;" onclick="emo(':? '); <?php echo $uc; ?> return false;"  src="<?php echo $iconpath; ?>/emoticon_wondering.gif" alt=":?" title=":?" /></td>
					<?php
						if ($config->animated && $config->animatedex && is_dir($testpath2)) {
							$height=uddeIMdoSmileysExHeight($config);
							if ($num>0) {
					?>
								<td><a href="#" onclick="uddeimWindowOpen('uddeIM','width=464,height=<?php echo $height;?>,status=no,toolbar=no,scrollbars=no,dependent=yes,location=no,menubar=no,resizable=yes'); return false;"><?php echo _UDDEIM_MORE;?></a></td>
					<?php 
							}
						}
					?>
				</tr>
			</table>
		</div>
	<?php 
	}
}

function uddeIMdoShowConnections($myself, $my_gid, $config) {						
	$sep=",";
	if ($config->separator==1)
		$sep=";";

	$somanyfriends = 0;
	if ($config->showconnex) {
		if (uddeIMcheckCB()) {
			$rows = uddeIMselectCBbuddies($myself, $config);
			$somanyfriends = count($rows);
		}

		if (!$somanyfriends) { // no friends found, maybe there are some in CBE?
			if (uddeIMcheckCBE()) {
				$rows = uddeIMselectCBEbuddies($myself, $config);
				$somanyfriends = count($rows);
			}
			if (uddeIMcheckCBE2()) {
				$rows = uddeIMselectCBE2buddies($myself, $config);
				$somanyfriends = count($rows);
			}
		}

		if (!$somanyfriends) { // no friends found, maybe there are some in JS?
			if (uddeIMcheckJS()) {
				$rows = uddeIMselectJSbuddies($myself, $config);
				$somanyfriends = count($rows);
			}
		}
	}

	// collect lists
	$somanylists=0;
	if( ($config->enablelists==1) ||
	    ($config->enablelists==2 && (uddeIMisSpecial($my_gid) || uddeIMisSpecial2($my_gid, $config))) || 
	    ($config->enablelists==3 && (uddeIMisAdmin($my_gid)   || uddeIMisAdmin2($my_gid, $config))) ) {
		$my_lists = uddeIMselectAllUserlists($myself, $my_gid, $config, true); 		
		$somanylists = count($my_lists);
	}

	if ($somanyfriends>0 || $somanylists>0) {

		if ($somanyfriends>0 && $somanylists>0)
			$mycons = _UDDEIM_CONNECTIONS."/"._UDDEIM_LISTS."<br />";
		elseif ($somanyfriends>0)
			$mycons = _UDDEIM_CONNECTIONS."<br />";
		elseif ($somanylists>0)
			$mycons = _UDDEIM_LISTS."<br />";
		else
			$mycons = "";

		// a fixed recipient is shown as text beside the hidden field
		$show = "const display = document.querySelector('[data-uddeim-recipient-display]'); if (display) display.textContent = document.sendeform.to_name.value; ";
		if ($config->connex_listbox) {
			if ($config->connexallowmultipleuser)
				$mycons.="<select size=\"1\" class=\"inputbox\" onchange=\"document.sendeform.to_name.value=(document.sendeform.to_name.value.length>0 &amp;&amp; this.options[this.selectedIndex].value.length>0) ? document.sendeform.to_name.value+'".$sep."'+this.options[this.selectedIndex].value : this.options[this.selectedIndex].value; ".$show."return false;\" name=\"connexlistbox\" aria-label=\"".($somanyfriends>0 ? _UDDEIM_CONNECTIONS : _UDDEIM_LISTS)."\">";
			else
				$mycons.="<select size=\"1\" class=\"inputbox\" onchange=\"document.sendeform.to_name.value=this.options[this.selectedIndex].value; ".$show."return false;\" name=\"connexlistbox\" aria-label=\"".($somanyfriends>0 ? _UDDEIM_CONNECTIONS : _UDDEIM_LISTS)."\">";
			$mycons.="<option value=''>&nbsp;</option>";

			if ($somanyfriends>0)
				foreach ($rows as $row) {
					$displayname = htmlspecialchars($row->displayname, ENT_QUOTES | ENT_SUBSTITUTE, $config->charset);
					$mycons.="<option value=\"".$displayname."\">".$displayname."</option>";
				}
			if ($somanylists>0)
				foreach ($my_lists as $row)
					$mycons.="<option value=\"#".$row->name."\">#".$row->name."</option>";

			$mycons.="</select>";
		} else {
			if ($config->connexallowmultipleuser) {
				$mycons.="<ul>";
				$mycons.="<li><a href=\"#\" onclick=\"document.sendeform.to_name.value=''; ".$show."return false;\">"._UDDEIM_CLEAR."</a></li>&nbsp; ";
				if ($somanyfriends>0)
					foreach ($rows as $row) {
						$displayname = htmlspecialchars($row->displayname, ENT_QUOTES | ENT_SUBSTITUTE, $config->charset);
						$jsname = htmlspecialchars(uddeIMjsString($row->displayname), ENT_QUOTES | ENT_SUBSTITUTE, $config->charset);
						$mycons.="<li><a href=\"#\" onclick=\"document.sendeform.to_name.value=(document.sendeform.to_name.value.length>0) ? document.sendeform.to_name.value+'".$sep."'+".$jsname." : ".$jsname."; ".$show."return false;\">".$displayname."</a></li>&nbsp; ";
					}
				if ($somanylists>0)
					foreach ($my_lists as $row)
						$mycons.="<li><a href=\"#\" onclick=\"document.sendeform.to_name.value=(document.sendeform.to_name.value.length>0) ? document.sendeform.to_name.value+'".$sep."'+'#".$row->name."' : '#".$row->name."'; ".$show."return false;\">#".$row->name."</a></li>&nbsp; ";
				$mycons.="</ul>";
			} else {
				if ($somanyfriends>0)
					foreach ($rows as $row) {
						$displayname = htmlspecialchars($row->displayname, ENT_QUOTES | ENT_SUBSTITUTE, $config->charset);
						$jsname = htmlspecialchars(uddeIMjsString($row->displayname), ENT_QUOTES | ENT_SUBSTITUTE, $config->charset);
						$mycons.="<a href=\"#\" onclick=\"document.sendeform.to_name.value=".$jsname."; ".$show."return false;\">".$displayname."</a>&nbsp; ";
					}
				if ($somanylists>0)
					foreach ($my_lists as $row)
						$mycons.="<a href=\"#\" onclick=\"document.sendeform.to_name.value='#".$row->name."'; ".$show."return false;\">#".$row->name."</a>&nbsp; ";
			}
		}

// START THIRD LINE IN TABLE (when connections exist)
		if ($config->connex_listbox) {
			echo "<tr><td valign='top'>&nbsp;</td><td valign='top' align='right'>".$mycons."</td></tr>";
		} else {
			echo "<tr><td colspan='2'>".$mycons."</td></tr>";
		}
	}
}

function uddeIMreplaceListsWithNames(&$thelist, $myself, $config) {
	$database = uddeIMgetDatabase();

	$ok = 1;
	$objs = uddeIMsplitRecipientNames($thelist, $config);

	foreach ($objs as $key => $obj) {
		$obj = trim($obj);                 //remove any leading whitespace
        $objs[$key] = $obj;
		if (substr($obj,0,1)=="#") {				// its a list
			$listname = substr($obj,1);				// remove leading "#"
			// also show global lists
			$this_lists = uddeIMselectUserlistsListFromName($myself, $listname, true);
//			$this_lists = uddeIMselectUserlistsListFromName($myself, $listname);
			if (!empty($this_lists)) {				// we have a list with that name
				$lids = "";
				$ltype = 0;
				$luser = 0;
				foreach($this_lists as $this_list) {
					$lids = trim($this_list->userids);
					$ltype = $this_list->global;
					$luser = $this_list->userid;
					break;	// the own list comes first
				}
				// remove lists if required (1: global list => do not remove; 2: restricted list => remove if not on list or creator)
				if ($ltype==2) {
					$ar_ids = explode(",",$lids);
					$ar_ids[] = $luser;				// the creator of the list is always allowed to access the list
					if (!in_array($myself,$ar_ids))
						$lids = "";
				}
				if ($lids) {
					$obj_new = Array();
					// $database->setQuery( "SELECT id,name,username FROM `#__users` WHERE block=0 AND id IN (".$lids.") ORDER BY ".($config->realnames ? "name" : "username") );
					// New behavior: Remove myself from the list
					$database->setQuery( "SELECT ".uddeIMrecipientNameSQL("u", $config)." AS displayname FROM `#__users` AS u WHERE u.block=0 AND u.id IN (".$lids.") AND u.id<>".$myself." ORDER BY displayname" );
					$users = $database->loadObjectList();
					if ( count( $users ) )  {
						foreach ( $users as $user )
							array_push($obj_new, $user->displayname);
						if ($config->separator==1)
							$obj = implode(";", $obj_new);
						else
							$obj = implode(",", $obj_new);
					}
					$objs[$key] = $obj;
				} else {
					$objs[$key] = "(".$obj.")";
					$ok = 0;	// error
				}
			} else {
				// we have no list, so check if we have a user with this name
				$ret = uddeIMgetIDfromName($obj, $config, true, $ambiguous);
				if (!$ret && !$ambiguous) {	// no there is no user with that name or user is blocked
					$objs[$key] = "(".$obj.")";
					$ok = 0;	// error
				}
			}
		}	// when it is not a list, do nothing
	}
	if ($config->separator==1)
		$thelist = implode(";", $objs);					// now return the complete list
	else
		$thelist = implode(",", $objs);					// now return the complete list
	return $ok;
}

/** 1 = administrators can send system messages, 2 = managers too */
function uddeIMcanSendSystemMessage($config): bool {
	$my_gid = $config->usergid;

	return ($config->allowsysgm==1 && (uddeIMisAdmin($my_gid) || uddeIMisAdmin2($my_gid, $config)))
		|| ($config->allowsysgm==2 && uddeIMisManager($my_gid));
}

// Question for the CAPTCHA in a form, only for users who have to solve one. The Community Builder plugin uses it too.
function uddeIMshowCAPTCHA($my_gid, $config, $dwf_errorcode = 0) {
	if (uddeIMneedsCAPTCHA($my_gid, $config)) {
		uddeIMprintCaptcha($config, $dwf_errorcode);
	}
}

/** The code of the language for reCAPTCHA, see https://docs.cloud.google.com/recaptcha/docs/language */
function uddeIMgetReCaptchaLang(): string {
	$tag = Factory::getApplication()->getLanguage()->getTag();
	if (in_array($tag, ['de-AT', 'de-CH', 'en-GB', 'fr-CA', 'pt-BR', 'pt-PT', 'zh-CN', 'zh-HK', 'zh-TW'], true))
		return $tag;

	$code = explode('-', $tag)[0];
	return ['nb' => 'no', 'nn' => 'no', 'he' => 'iw'][$code] ?? $code;
}

// also used by the form for guests
function uddeIMprintCaptcha($config, $dwf_errorcode = 0) {
	// CAPTCHA
	if ($config->captchatype==0) {			
		// The code is in the session of one guest.
		\Uddeim\Component\Uddeim\Site\Service\PageCache::exclude();
		\Uddeim\Component\Uddeim\Site\Service\CaptchaImage::prepare(Factory::getApplication()->getSession(), (int) $config->captchalen);
		$errorstyle= $dwf_errorcode==7 ? 'style="border: 2px solid #c52827;height:30px;" ' : 'style="height:30px;"';
		$captchaUrl = json_encode(Uri::root(true) . '/index.php?option=com_uddeim&task=captcha.image&format=raw', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
		
		echo "<div class='uddeim-captcha'>";
		echo "<label for='security_code'>"._UDDEIM_SECURITYCODE." </label>&nbsp;
   				<input id='security_code' name='security_code' type='text' ".$errorstyle." />&nbsp;";

		echo "<img id='capimg' alt='' style='vertical-align:bottom;' src='' /> <i class='fas fa-lg fa-rotate' style='color:#777;' onclick='newcapimg(true)'></i><br />";
		
            		echo "<script type='text/javascript'>
    window.onload = newcapimg();
    function newcapimg(renew) {
        fetch(" . $captchaUrl . " + (renew ? '&renew=1' : '')).then(response => response.text()).then(text => {document.getElementById('capimg').src='data:image/jpg;base64,' + text;}).catch(error => console.error(error));
    }
</script>";
		
		echo "</div>";
	} 
	elseif ($config->captchatype==1) {
		// The answer to the question is in the session of one guest.
		\Uddeim\Component\Uddeim\Site\Service\PageCache::exclude();
		echo "<div class='uddeim-captcha alert alert-link alert-light' style='display:inline-block;'>"._UDDEIM_SECURITYCODE."*&nbsp;&nbsp;";
	        echo numericcaptcha($dwf_errorcode);
		echo "</div>";
	} 
	elseif ($config->captchatype==2) {
		echo "<div class='uddeim-captcha'>";
            echo '<div class="g-recaptcha" data-sitekey="'. $config->recaptchapub .'"></div>';
            echo '<script type="text/javascript"';
            echo ' src="https://www.google.com/recaptcha/api.js?hl='. uddeIMgetReCaptchaLang() .'">';
            echo '</script>';
		echo "</div>";
	}
}

function uddeIMreplySuggestion($decryptedmessage, $displaymessage, $fromname, $toname, $isforward, $box, $config) {
	$replysuggest = stripslashes($decryptedmessage);
	// if allowed to contain bbcodes they should be stripped for the reply quote
	if ($displaymessage->systemflag || $config->allowbb)
		$replysuggest = uddeIMbbcode_strip($replysuggest);

	if ($box=="outbox") {
		if ($isforward && $config->allowforwards) {
			$fromname = uddeIMgetNameFromID($displaymessage->fromid, $config);
			if ($config->allowbb)
				$replysuggest="[i]"._UDDEIM_FWDFROM." ".$fromname." "._UDDEIM_FWDTO." ".$toname." (".uddeLdate($displaymessage->datum, $config, uddeIMgetUserTZ())."):[/i]\n\n".$replysuggest;
			else
				$replysuggest=""._UDDEIM_FWDFROM." ".$fromname." "._UDDEIM_FWDTO." ".$toname." (".uddeLdate($displaymessage->datum, $config, uddeIMgetUserTZ())."):\n\n".$replysuggest;
		}
	} else {
		if ($isforward && $config->allowforwards) {
			if ($displaymessage->toid!=$displaymessage->fromid) { 		// not a copy to myself
				$toname = uddeIMgetNameFromID($displaymessage->toid, $config);
				if ($config->allowbb)
					$replysuggest="[i]"._UDDEIM_FWDFROM." ".$fromname." "._UDDEIM_FWDTO." ".$toname." (".uddeLdate($displaymessage->datum, $config, uddeIMgetUserTZ())."):[/i]\n\n".$replysuggest;
				else
					$replysuggest=""._UDDEIM_FWDFROM." ".$fromname." "._UDDEIM_FWDTO." ".$toname." (".uddeLdate($displaymessage->datum, $config, uddeIMgetUserTZ())."):\n\n".$replysuggest;
			} else {	// its a copy2me
				$toname = uddeIMgetNameFromID($displaymessage->toid, $config);
				if ($config->allowbb)
					$replysuggest="[i]"._UDDEIM_FWDFROM." ".$toname." ".$fromname." (".uddeLdate($displaymessage->datum, $config, uddeIMgetUserTZ())."):[/i]\n\n".$replysuggest;
				else
					$replysuggest=""._UDDEIM_FWDFROM." ".$toname." ".$fromname." (".uddeLdate($displaymessage->datum, $config, uddeIMgetUserTZ())."):\n\n".$replysuggest;
			}
		}
	}
	$replytomessage = "\n\n\n\n".$config->quotedivider."\n".$replysuggest;

	if ($config->maxlength) {
		if (uddeIM_utf8_strlen($config->languagecharset, $replytomessage)+3>=$config->maxlength) {
			$mlength = (int) ($config->maxlength * 2 / 3);
			$replytomessage = uddeIM_utf8_substr($config->languagecharset, $replytomessage,0,$mlength)."...";
		}
	}
	return $replytomessage;
}

/*
** numeric captcha solution and hidden field based on
** EasyCalcCheck Plus / Captcha - ECC © Viktor Vogel <admin@kubik-rubik.de>
*/

function numericcaptcha($errorcode){

    $session     = Factory::getApplication()->getSession();
    $maxValue    = 20; //may be set up to 50
    $hiddenId    = createRandomString();
    $id = $name = 'eccl';

$session->set('initTimeStamp', time(), 'eccl');
$session->set('spamCheckNumber1', mt_rand(0, $maxValue), 'eccl');
$session->set('spamCheckNumber2', mt_rand(0, $maxValue), 'eccl');    
$session->set('hiddenId', $hiddenId, 'eccl');

    Factory::getApplication()->getDocument()->getWebAssetManager()->addInlineStyle('#' . $hiddenId . ' {display: none;}');
    $hiddenFieldOutput = '<input type="text" name="' . $hiddenId . '" id="' . $hiddenId . '" size="3" class="inputbox" value="" placeholder="' . formatNumbersSpellout(mt_rand(0, $maxValue)) . ' + ' . formatNumbersSpellout(mt_rand(0, $maxValue)) . '"/>';

$spamCheckNumber1 = $session->get('spamCheckNumber1', 0, 'eccl');
$spamCheckNumber2 = $session->get('spamCheckNumber2', 0, 'eccl');
$random = random_int(1, 3);
$spamCheckNumber1 = $random > 1 ? formatNumbersSpellout($spamCheckNumber1) : (string)$spamCheckNumber1;
$random = random_int(1, 3);
$spamCheckNumber2 = $random > 1 ? formatNumbersSpellout($spamCheckNumber2) : (string)$spamCheckNumber2;

$inputstyle = $errorcode == 7 ? 'style="font-weight:bold;text-indent:.5em;border:2px solid #c52827;"' : 'style="font-weight:bold;text-indent:.5em;"';
$spamCheckField = '<input type="text" name="' . $name . '" id="' . $id . '" size="auto" '.$inputstyle.' class="inputbox validate-numeric required" value="" required="required" placeholder="' . $spamCheckNumber1 . ' + ' . $spamCheckNumber2 . '"/>';

return $spamCheckField.$hiddenFieldOutput;

}

function formatNumbersSpellout(int $number) {
        if (class_exists('NumberFormatter')) {
            $formatter = new NumberFormatter(Factory::getApplication()->getLanguage()->getTag(), NumberFormatter::SPELLOUT);
            return $formatter->format($number);
        }
        return $number;
    }

function createRandomString(): string {
        $charactersArray = array_merge(range('a', 'z'), range('A', 'Z'));
        $randomString = $charactersArray[mt_rand(0, count($charactersArray) - 1)];
        $randomString .= Joomla\CMS\User\UserHelper::genRandomPassword(mt_rand(6, 12));
        return $randomString;
    }

function CheckCaptcha($result = null,$timeLockSeconds = 5): bool {
        return performChecks($result,$timeLockSeconds);        // the form shows the text
    }
function performChecks($result,$timeLockSeconds): bool {

        if (is_null($result))
            return false;

        $session     = Factory::getApplication()->getSession();
        $initTimeStamp = $session->get('initTimeStamp', null, 'eccl');
        $session->clear('initTimeStamp', 'eccl');

        //check Timestamp
        if (is_null($initTimeStamp) || time() - $timeLockSeconds <= (int)$initTimeStamp)
            return false;

        //check hiddenfield
            $hiddenId = $session->get('hiddenId', false, 'eccl');
            $hiddenFieldValue = Factory::getApplication()->getInput()->get($hiddenId, '', 'RAW');

            if (!empty($hiddenFieldValue))
                return false;

        //check Captcha
        $spamCheckNumber1 = (int)$session->get('spamCheckNumber1', null, 'eccl');
        $spamCheckNumber2 = (int)$session->get('spamCheckNumber2', null, 'eccl');
        $session->clear('spamCheckNumber1', 'eccl');
        $session->clear('spamCheckNumber2', 'eccl');

        if (is_null($spamCheckNumber1) || is_null($spamCheckNumber2))
                return false;
        if ($spamCheckNumber1 + $spamCheckNumber2 !== (int)$result)
                return false;

        return true;
    }
