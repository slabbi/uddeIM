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
// version 5.1
// ****************************************************************************
defined('_JEXEC') or die( 'Direct Access to this location is not allowed.' );


// for the public frontend we have
// all libs
// the configuration file
// the language file
//
// Note: $my->id is ZERO
//
// The site controller (DisplayController) reads and checks the request, and calls these functions.

use Joomla\CMS\Factory;
use Joomla\CMS\Mail\MailHelper;
use Joomla\CMS\Router\Route;
use Joomla\Utilities\IpHelper;
use Uddeim\Component\Uddeim\Administrator\Helper\GuestLimit;
use Uddeim\Component\Uddeim\Administrator\Helper\MessageFilter;
use Uddeim\Component\Uddeim\Site\Service\GuestForm;
use Uddeim\Component\Uddeim\Site\Service\MailLayout;

function uddeIMcheckPluginPF() {
	return 7;
}

function uddeIMstartPublicOutput($config, $versionstring) {
	echo "\n<!-- ".$versionstring." output below -->\n";

	uddeIMaddFrontendStyles($config);

	echo "<div id='uddeim'><div id='uddeim-topborder'></div>\n";
}

// *****************************************************************************************

/**
 * Check the message of a guest. A fault is stored in the form, with the name of the recipient to show again.
 *
 * @return int id of the recipient, 0 after a fault
 */
function uddeIMcheckPublicMessage(GuestForm $form, $to_id, $showallusers, $config): int {
	$typed_name = $form->recipient;

	if (!$to_id && !$typed_name && $showallusers!=2) {
		$form->error = 5;
		return 0;
	}
	if ($showallusers) {	// =2, click on button / =1, keep on showing
		$form->error = 1;
		return 0;
	}

	// do not allow multiple recipients from public frontend
	$to_name = trim($typed_name);
	$form->recipient = $to_name;
	$form->senderName = trim($form->senderName);
	$form->senderEmail = trim($form->senderEmail);
	$email = $form->senderEmail;

	if (!$form->senderName) {
		$form->error = 12;
		return 0;
	}

	// The email address can be required. When there is one, it must be valid.
	if ($email ? (!MailHelper::isEmailAddress($email) || !str_contains((string) strrchr($email, '@'), '.')) : $config->pubemail) {
		$form->error = 13;
		return 0;
	}

	$to_id = (int) uddeIMgetIDfromNamePublic($to_name, $config, true, $ambiguous);	// add "AND block=0"
	if ($ambiguous) { // several users match, never guess the recipient
		$form->error = 22;
		return 0;
	}

	if (!$to_id) {
		$form->error = 3;		// no user with this username found
	} elseif (uddeIMisBanned($to_id, $config)) {
		$form->error = 17;
	} elseif (uddeIMisRecipientBlockedPublic($to_id, $config)) {
		$form->error = 10;
	}
	if ($form->error) {
		// the wrong name is displayed in brackets (add brackets only once)
		if ($to_name !== '' && $to_name[0] !== '(') {
			$form->recipient = '('.$to_name.')';
		}
		return 0;
	}

	$filtered = uddeIMreplaceBadwords((string) $form->text, $config);
	$limit = new GuestLimit($config);

	if (!$form->text) {
		$form->error = 4;
	} elseif ($filtered !== $form->text && !$config->badwordshold) {
		$form->text = $filtered;
		$form->error = 21;
	} elseif (!(uddeIMexistsEMN($to_id) ? uddeIMgetEMNpublic($to_id) : $config->pubfrontenddefault)) {
		// this check must be done after group blocking, because the admin can block a certain group
		// and the user cannot longer decide if he allows the public frontend or not
		$form->error = 8;
	} elseif ($form->isRobot()) {
		// a person who is refused by mistake gets the form back and can send it a few seconds later
		$form->error = GuestForm::ROBOT;
	} elseif ($error = $limit->check()) {
		$form->error = $error;
	} elseif ($config->usecaptcha>=1 && !uddeIMisPublicCaptchaCorrect($config)) {
		// first check for all other errors and then the CAPTCHA
		$form->error = 7;
	} else {
		$form->error = $limit->add();
	}

	return $form->error ? 0 : $to_id;
}

function uddeIMisPublicCaptchaCorrect($config): bool {
	$input = Factory::getApplication()->getInput();

	if ($config->captchatype==0) {
		$session = Factory::getApplication()->getSession();
		$securityCode = (string) $session->get('security_code', '');

		if ($securityCode === '' || $securityCode !== strtolower($input->post->getString('security_code', ''))) {
			return false;
		}
		// a code can be used once
		$session->set('security_code', null);
	} elseif ($config->captchatype==1) {
		return (bool) CheckCaptcha($input->get('eccl', '', 'RAW'), 0);
	} elseif ($config->captchatype==2) {
		$response = $input->post->getString('g-recaptcha-response', '');
		if ($response === '') {		// no answer counts as a wrong answer
			return false;
		}
		require_once(uddeIMgetPath('user')."/autoload.php");
		$recaptcha = new \ReCaptcha\ReCaptcha($config->recaptchaprv);
		return $recaptcha->verify($response, IpHelper::getIp())->isSuccess();
	} else {
		// Reject unsupported CAPTCHA types.
		return false;
	}

	return true;
}

/** Send the message of a guest and go to the next page. Returns only after a fault, the form then contains it. */
function uddeIMpublicSaveMessage(GuestForm $form, $to_id, $showallusers, $item_id, $config): void {
	$database = uddeIMgetDatabase();
	$to_id = uddeIMcheckPublicMessage($form, $to_id, $showallusers, $config);
	if (!$to_id) {
		return;
	}

	$fromname = $form->senderName;
	$fromemail = $form->senderEmail;
	$pmessage = $form->text;

	$savedatum  = uddetime($config->timezone);
	$savetoid   = $to_id;
	$savefromid = 0;			// This is '0' in public frontend
	$signals    = MessageFilter::check($pmessage, 0, [(int) $savetoid], $config);		// a suspicious message waits for approval

	$config = uddeIMstorageConfig($config, $pmessage, (string) uddeIMgetNameFromID($savetoid, $config));
	$savemessage=uddeIMstripTags($pmessage);

	// strip bbcodes
	if (!$config->allowbb) {
		$savemessage=uddeIMbbcode_strip($savemessage);
	}

	// set message max length
	if ($config->maxlength>0) { // because if 0 do not use any maxlength
		$savemessage=uddeIM_utf8_substr($config->languagecharset, $savemessage, 0, $config->maxlength);
	}

	// The e-mail needs the text without extra slashes; every view removes one level
	$email=$savemessage;
	$savemessage=str_replace('\\', '\\\\', $savemessage);

	$fromname=strip_tags($fromname);
	$fromemail=strip_tags($fromemail);
	// The e-mails need the values without SQL escaping
	$mailname=$fromname;
	$mailaddress=$fromemail;
	$fromname=addslashes(uddeIMcolumnText($fromname, '#__uddeim', 'publicname'));
	$fromemail=addslashes($fromemail);

	$delayed = 0;
	if ($config->modpubusers || $signals)
		$delayed = 1;
	
	// we have all we need, now save it
	// no replyid can be set here, since public users cannot reply to a message, replyid = 0
	// CRYPT
	if ($config->cryptmode==1 || $config->cryptmode==2 || $config->cryptmode==4) {		// do not allow individual encryption
		$cm = uddeIMencrypt($savemessage,$config->cryptkey,CRYPT_MODE_BASE64);
		$sql="INSERT INTO `#__uddeim` (`delayed`, publicname, publicemail, fromid, toid, message, datum, totrashoutbox, totrashdateoutbox, cryptmode, crypthash) VALUES (".(int)$delayed.", '".$fromname."', '".$fromemail."', ".(int)$savefromid.", ".(int)$savetoid.", '".$cm."', ".$savedatum.",1,".$savedatum.",1,'".md5($config->cryptkey)."')";
	} elseif ($config->cryptmode==5) {
		$cm = uddeIMsiteKeyEncrypt($savemessage);
		$sql="INSERT INTO `#__uddeim` (`delayed`, publicname, publicemail, fromid, toid, message, datum, totrashoutbox, totrashdateoutbox, cryptmode, crypthash) VALUES (".(int)$delayed.", '".$fromname."', '".$fromemail."', ".(int)$savefromid.", ".(int)$savetoid.", '".$cm."', ".$savedatum.",1,".$savedatum.",5,'".uddeIMsiteKeyId()."')";
	} elseif ($config->cryptmode==3) {
		$cm = uddeIMencrypt($savemessage,"",CRYPT_MODE_STOREBASE64);
		$sql="INSERT INTO `#__uddeim` (`delayed`, publicname, publicemail, fromid, toid, message, datum, totrashoutbox, totrashdateoutbox, cryptmode) VALUES (".(int)$delayed.", '".$fromname."', '".$fromemail."', ".(int)$savefromid.", ".(int)$savetoid.", '".$cm."', ".$savedatum.",1,".$savedatum.",3)";
	} else {
		$sql="INSERT INTO `#__uddeim` (`delayed`, publicname, publicemail, fromid, toid, message, datum, totrashoutbox, totrashdateoutbox) VALUES (".(int)$delayed.", '".$fromname."', '".$fromemail."', ".(int)$savefromid.", ".(int)$savetoid.", ".$database->quote($savemessage).", ".$savedatum.",1,".$savedatum.")";
	}
	$database->setQuery($sql);
	$database->execute();
	$insID = $database->insertid();
	if ($signals)
		MessageFilter::report((int) $insID, $signals, $config);
	uddeIMemitAfterSave($insID, $savefromid, $savetoid, 0, $delayed);

	// When public users are moderated, delay the message
	// if (uddeIMgetEMNmoderated($savefromid) ) { // && uddeIMisReggedOnly($my_gid)) {
	// 	uddeIMupdateDelayed($savefromid, $insID, 1);
	// }

	// Check if E-Mail notification or popups are enabled by default, if so create a record for the receiver.
	// Note: Not necessary for "copy to myself" sind the record for the current user has been set at the very beginning...
	if ($config->notifydefault>0 || $config->popupdefault>0 || $config->pubfrontenddefault>0 || $config->autoresponder>0 || $config->autoforward>0) {
		if (!uddeIMexistsEMN($savetoid))
			uddeIMinsertEMNdefaults($savetoid, $config);
	}

	$rec_gid = uddeIMgetGID((int)$savetoid);

	
	// ##################################################################################################
	// autoforward code
	// ##################################################################################################
	if ($config->autoforward==1 ||
	   ($config->autoforward==2 && (uddeIMisAdmin($rec_gid)   || uddeIMisAdmin2($rec_gid, $config))) ||
	   ($config->autoforward==3 && (uddeIMisSpecial($rec_gid) || uddeIMisSpecial2($rec_gid, $config)))) {
		$ison = uddeIMgetEMNautoforward($savetoid);						// recipient has autoforward enabled
		$autoforwardid = uddeIMgetEMNautoforwardid($savetoid);			// new recipient
		// Like regular messages: no copy for a deleted or blocked user
		if ($ison==1 && $autoforwardid != $savetoid && uddeIMgetUserExists($autoforwardid) && !uddeIMgetUserBlock($autoforwardid)) {
			$forwardheader = _UDDEIM_THISISAFORWARD.uddeIMgetNameFromID($savetoid, $config);
			if ($config->allowbb)
				$forwardheader = "\n\n[i](".$forwardheader.")[/i]";
			else
				$forwardheader = "\n\n(".$forwardheader.")";
			$savemessagecopy = $savemessage.$forwardheader;
			$themode = 0;
			// When public users are moderated, hold the forwarded copy like the original (2 = held copy)
			$delayedcopy = $delayed ? 2 : 0;
			if ($config->cryptmode==1 || $config->cryptmode==2 || $config->cryptmode==4) {		// do not allow individual encryption
				$themode = 1;
				$cm = uddeIMencrypt($savemessagecopy,$config->cryptkey,CRYPT_MODE_BASE64);
				$sql  = "INSERT INTO `#__uddeim` (`delayed`, publicname, publicemail, fromid, toid, message, datum, totrashoutbox, totrashdateoutbox, cryptmode, crypthash) VALUES (".(int)$delayedcopy.", '".$fromname."', '".$fromemail."', ".(int)$savefromid.", ".(int)$autoforwardid.", '".$cm."', ".$savedatum.",1,".$savedatum.",1,'".md5($config->cryptkey)."')";
			} elseif ($config->cryptmode==5) {
				$themode = 5;
				$cm = uddeIMsiteKeyEncrypt($savemessagecopy);
				$sql  = "INSERT INTO `#__uddeim` (`delayed`, publicname, publicemail, fromid, toid, message, datum, totrashoutbox, totrashdateoutbox, cryptmode, crypthash) VALUES (".(int)$delayedcopy.", '".$fromname."', '".$fromemail."', ".(int)$savefromid.", ".(int)$autoforwardid.", '".$cm."', ".$savedatum.",1,".$savedatum.",5,'".uddeIMsiteKeyId()."')";
			} elseif ($config->cryptmode==3) {
				$themode = 3;
				$cm = uddeIMencrypt($savemessagecopy,"",CRYPT_MODE_STOREBASE64);
				$sql  = "INSERT INTO `#__uddeim` (`delayed`, publicname, publicemail, fromid, toid, message, datum, totrashoutbox, totrashdateoutbox, cryptmode) VALUES (".(int)$delayedcopy.", '".$fromname."', '".$fromemail."', ".(int)$savefromid.", ".(int)$autoforwardid.", '".$cm."', ".$savedatum.",1,".$savedatum.",3)";
			} else {
				$sql  = "INSERT INTO `#__uddeim` (`delayed`, publicname, publicemail, fromid, toid, message, datum, totrashoutbox, totrashdateoutbox) VALUES (".(int)$delayedcopy.", '".$fromname."', '".$fromemail."', ".(int)$savefromid.", ".(int)$autoforwardid.", ".$database->quote($savemessagecopy).", ".$savedatum.",1,".$savedatum.")";
			}
			$database->setQuery($sql);
			$database->execute();
			$insIDforward = $database->insertid();
			if ($signals)
				MessageFilter::report((int) $insIDforward, $signals, $config);
		}
	}

	// ##################################################################################################
	// autoresponder
	// ##################################################################################################
	// When the message waits for approval, the reply is sent when it is delivered.
	if (!$delayed)
		uddeIMautorespondPublic($savetoid, $mailname, $mailaddress, $config);

	// ##################################################################################################
	// email notification
	// ##################################################################################################

	// is the receiver currently online?
	$currentlyonline = uddeIMisOnline($savetoid);

	if ($delayed) {
		// The message waits for approval, the notification is sent when it is delivered.
	} elseif($config->allowemailnotify==1) {
		$ison = uddeIMgetEMNstatus($savetoid);
		if (($ison==1) || ($ison==2 && !$currentlyonline) || ($ison==10) || ($ison==20 && !$currentlyonline))  {
			uddeIMpublicDispatchEMN($insID, $item_id, $mailname, $savetoid, $email, 0, $config);
			// 0 stands for normal (not forgetmenot)
		}
	} elseif($config->allowemailnotify==2) {
		$my_gid = uddeIMgetGID((int)$savetoid);
		if (uddeIMisAdmin($my_gid) || uddeIMisAdmin2($my_gid, $config)) {
			$ison = uddeIMgetEMNstatus($savetoid);
			if (($ison==1) || ($ison==2 && !$currentlyonline) || ($ison==10) || ($ison==20 && !$currentlyonline))  {
				uddeIMpublicDispatchEMN($insID, $item_id, $mailname, $savetoid, $email, 0, $config);
				// 0 stands for normal (not forgetmenot)
			}
		}
	}

	$mosmsg="";		// _UDDEIM_MESSAGE_SENT
	uddeJSEFredirect("index.php?option=com_uddeim&task=publicsent&Itemid=".$item_id, $mosmsg);
}

// *****************************************************************************************

function uddeIMpublicDispatchEMN($var_msgid, $item_id, $var_fromname, $var_toid, $var_message, $emn_option, $config) {
	$mosConfig_sitename = uddeIMgetSitename();
	$pathtosite  = uddeIMgetPath('live_site');

	// if e-mail traffic stopped, don't send.
	if(!$config->emailtrafficenabled) {
		return;
	}

	$fromname = $var_fromname;
	if (!$fromname)
		$fromname = _UDDEIM_PUBLICUSER;

//	$ret = uddeIMgetNameEmailFromID($var_toid, $var_toname, $var_tomail, $config);
	$var_toname = uddeIMgetNameFromID($var_toid, $config);
	$var_tomail = uddeIMgetEMailFromID($var_toid, $config);

	if(!$var_tomail)
		return;
	if (!$var_toname)
		$var_toname = "Anonymous";

	// Public messages are never stored with an individual password, so no password page is needed.
	// The mail is plain text, so the absolute URL must not be XML-escaped.
	$msglink = Route::_("index.php?option=com_uddeim&task=show&Itemid=".(int)$item_id."&messageid=".(int)$var_msgid, false, Route::TLS_IGNORE, true);

	$values = ['%you%' => $var_toname, '%user%' => $fromname, '%site%' => $mosConfig_sitename];
	if($emn_option==1) {
		$mailtype = 'reminder';
		$var_body = _UDDEIM_EMN_FORGETMENOT;
		$var_body = str_replace("%livesite%", $pathtosite, $var_body);
		$var_body = str_replace("%you%", $var_toname, $var_body);
		$var_body = str_replace("%site%", $mosConfig_sitename, $var_body);
		$var_body = str_replace("%msglink%", $msglink, $var_body);
	} else {
		if($config->emailwithmessage==1 || $emn_option==2) {
			$mailtype = 'message';
			$values['%pmessage%'] = uddeIMgetPlainMailText((string) $var_message);
			$var_body = _UDDEIM_EMN_BODY_WITHMESSAGE;
			$var_body = str_replace("%livesite%", $pathtosite, $var_body);
			$var_body = str_replace("%you%", $var_toname, $var_body);
			$var_body = str_replace("%site%", $mosConfig_sitename, $var_body);
			$var_body = str_replace("%msglink%", $msglink, $var_body);
			$var_body = str_replace("%user%", $var_fromname, $var_body);
			$var_body = str_replace("%pmessage%", $values['%pmessage%'], $var_body);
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

	$html = MailLayout::render($mailtype, $values, ['url' => $msglink, 'itemId' => $item_id], $config);
	$subject = MailLayout::subject($mailtype, $values, $subject, $config);

	if(intval(uddeIMsendmail($config->emn_sendername, $config->emn_sendermail, $var_toname, $var_tomail, $subject, $var_body, $replyto, $replytoname, "", $config, $html))) {
		// set the remindersent status of this user to true
		if(!uddeIMexistsEMN($var_toid))
			uddeIMinsertEMNdefaults($var_toid, $config);
		uddeIMupdateEMNreminder($var_toid, uddetime($config->timezone));
	}
}

// *****************************************************************************************

/** Names for the list of all users: users who allow messages of guests. */
function uddeIMgetPublicUserNames($config): array {
	$database = uddeIMgetDatabase();

	$hide = "";
	if ($config->pubhideusers)
		$hide = "AND a.id NOT IN (".uddeIMquoteSmart($config->pubhideusers).") ";

	$hide2 = uddeIMpublicGroupExclusion($config->pubblockgroups);

	// These settings hide names in the public All users list only.
	// Use the same Joomla group categories as the registered user list.
	switch ($config->pubhideallusers) {
		case 3: // special users
			$hide2 .= uddeIMpublicGroupExclusion(uddeIMwithSubGroups('3,4,5,6,7,8,'.$config->groupsadmin.','.$config->groupsspecial));
			break;
		case 2: // admins
			$hide2 .= uddeIMpublicGroupExclusion(uddeIMwithSubGroups('7,8,'.$config->groupsadmin));
			break;
		case 1: // superadmins
			$hide2 .= uddeIMpublicGroupExclusion(uddeIMwithSubGroups('8'));
			break;
	}

	$sql="SELECT a.".($config->pubrealnames ? "name" : "username")." AS displayname FROM `#__users` AS a LEFT JOIN `#__uddeim_emn` AS b ON a.id=b.userid WHERE COALESCE(b.public, ".(int)$config->pubfrontenddefault.")=1 AND a.block=0 ".$hide.$hide2."ORDER BY a.".($config->pubrealnames ? "name" : "username");

	$database->setQuery($sql);

	return $database->loadColumn() ?: [];
}
