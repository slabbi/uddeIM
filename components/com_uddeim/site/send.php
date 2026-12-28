<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Sending a message and a system message from the frontend form.

defined('_JEXEC') or die( 'Direct Access to this location is not allowed.' );

use Joomla\CMS\Factory;
use Uddeim\Component\Uddeim\Administrator\Helper\MessageFilter;
use Uddeim\Component\Uddeim\Administrator\Helper\Reports;
use Uddeim\Component\Uddeim\Site\Service\MailLayout;
use Uddeim\Component\Uddeim\Site\Service\MessageForm;

// *****************************************************************************************

/**
 * True for an answer to a message of a guest. That form has a message, but no recipient. The form for a new message in a
 * conversation has a message as well, so a name, or a message of a member, means that it is not for a guest.
 */
function uddeIMisReplyToGuest($myself, $to_name, $to_id, $messageid, $config): bool {
	if (!$config->pubfrontend || !$messageid || $to_id || trim((string) $to_name) !== '')
		return false;
	$messages = uddeIMselectInboxMessage($myself, $messageid, $config);
	return !$messages || !$messages[0]->fromid;
}

/** The form with the text of the user, to show it again after an error. For $error see MessageForm::getErrorText(). */
function uddeIMgetFormAgain($myself, $item_id, $to_name, $pmessage, $error, $config, $rejectedRecipient = ''): MessageForm {
	// A reply has a fixed recipient (to_id) and no name. Show the reply form again, so that it stays linked to the message.
	$post    = Factory::getApplication()->getInput()->post;
	$replyto = $post->getInt('to_id');
	$replyid = $post->getInt('messageid');
	// An answer to a guest has no recipient at all, uddeIMsaveMessage() uses the same rule.
	$toguest = $error === MessageForm::EXPIRED && uddeIMisReplyToGuest($myself, uddeIMinputString($post, 'to_name'), $replyto, $replyid, $config);
	if (($replyto || $toguest) && $replyid && !uddeIMinputString($post, 'to_name'))
		return uddeIMgetReplyForm($myself, $item_id, $replyto ?: '', $replyid, $pmessage, $error, $config);

	$form = new MessageForm($config, $myself, $item_id);
	$form->recipient = stripslashes($to_name);
	$form->text = $pmessage;
	$form->error = $error;
	$form->rejectedRecipient = stripslashes($rejectedRecipient);
	return $form;
}

/** The same for an answer. $to_id is empty when the recipient is a public user. */
function uddeIMgetReplyForm($myself, $item_id, $to_id, $messageid, $pmessage, $error, $config): MessageForm {
	$form = new MessageForm($config, $myself, $item_id);
	$form->recipient = $to_id;
	$form->messageId = $messageid;
	$form->isReply = true;
	$form->text = $pmessage;
	$form->error = $error;
	return $form;
}

/** Sends the message and shows another page, or returns the form when something is wrong. */
function uddeIMsaveMessage($myself, $to_name, $to_id, $pmessage, $tobedeleted, $tobedeletedsent, $forceembedded, $item_id, $messageid, $copytome, $addccinfo, $sendeform_showallusers, $cryptpass, $backto, $config) {
	$database = uddeIMgetDatabase();

	$to_name = stripslashes($to_name ?? '');

	// a new member has to wait: the form shows how long
	if (uddeIMgetWaitingDays($myself, $config->usergid, $config)>0) {
		return uddeIMgetFormAgain($myself, $item_id, $to_name, $pmessage, 0, $config);
	}

	// I could have modified this function to process mails to public users but instead of adding
	// several exceptions it is better to have an own function for this purpose.
	// Everything we need is available here, so we can use this for the new function.
	// When we have the public frontend enabled and the user saves a REPLY (=$messageid exists) and the receiver is a public user then do it...
	if (!$sendeform_showallusers && uddeIMisReplyToGuest($myself, $to_name, $to_id, $messageid, $config)) {
		return uddeIMtoPublicSaveMessage($myself, $pmessage, $tobedeleted, $tobedeletedsent, $forceembedded, $item_id, $messageid, $copytome, $cryptpass, $backto, $config);
	}

	$my_gid = $config->usergid;
	$to_name_bak = $to_name;				// save all already typed in names

	if($config->inboxlimit) {
		if ($config->allowarchive) {		// have an archive and an "archive and inbox" limit, so get number of messages in inbox and archive
			$total = uddeIMgetInboxArchiveCount($myself);
		} else {							// user has switched of archive but there is an limit for "inbox and archive", so count inbox messages only
			$total = uddeIMgetInboxCount($myself);
		}
		if($total>$config->maxarchive && !uddeIMisAdmin($my_gid) && !uddeIMisAdmin2($my_gid, $config)) {
			$mosmsg=_UDDEIM_MSGLIMITREACHED;
			uddeJSEFredirect("index.php?option=com_uddeim&task=inbox&Itemid=".$item_id, $mosmsg, '', 'warning');
		}
	}
	
	// link to drop down box with names of connected users, value is 2 since it is shown the first time (so selecting the link does not show an error message because of an empty recipient field)
	if(!$to_id && !$to_name && $sendeform_showallusers!=2) {
		return uddeIMgetFormAgain($myself, $item_id, $to_name, $pmessage, 5, $config);
	}

	if($sendeform_showallusers) {	// =2, click on button / =1, keep on showing
		return uddeIMgetFormAgain($myself, $item_id, $to_name, $pmessage, 1, $config);
	}

	$lastsent = uddeIMgetEMNlastsent($myself);
	$flooding = 0;
	if ($config->timedelay>0) {
		if (uddeIMisReggedOnly($config->usergid, $config)) {
			if ($lastsent) {
				$delay = uddetime($config->timezone) - $lastsent;
				if ($delay <= $config->timedelay)
					$flooding = 1;
			}
		}
	}
	if($flooding) {
		return uddeIMgetFormAgain($myself, $item_id, $to_name, $pmessage, 14, $config);
	}
	
	if( ($config->enablelists==1) ||
	    ($config->enablelists==2 && (uddeIMisSpecial($my_gid) || uddeIMisSpecial2($my_gid, $config))) ||
	    ($config->enablelists==3 && (uddeIMisAdmin($my_gid)   || uddeIMisAdmin2($my_gid, $config))) ) {
		// when userlists are not enabled, then "#listname" is treated as "normal" username
		$ok = uddeIMreplaceListsWithNames($to_name, $myself, $config);
		if (!$ok) {
			return uddeIMgetFormAgain($myself, $item_id, $to_name, $pmessage, 11, $config);
		}
		// the list is ok, so we work with the expanded names from now
		$to_name_bak = $to_name;					// save all expanded names, we do not want to work with lists because this minimizes db queries
	}

	// A reply has no name, only $to_id. Show the recipient when the form is displayed again.
	if (!$to_name && $to_id)
		$to_name_bak = uddeIMgetRecipientNameFromID($to_id, $config);

	$anames = uddeIMsplitRecipientNames($to_name, $config);

	// Deduplicate by the resolved Joomla user ID, not by a display-name string.
	// A list recipient may also have been entered explicitly as a second name.
	// Preserve unresolved names so the existing recipient error is still shown.
	$uniqueNames = array();
	$seenRecipientIDs = array();
	foreach ($anames as $nameCandidate) {
		$nameCandidateTrimmed = trim($nameCandidate);
		// Keep the empty name only for replies with a fixed recipient ID.
		if ($nameCandidateTrimmed === '' && !($to_name === '' && $to_id))
			continue;
		if ($nameCandidateTrimmed !== '') {
			$foundRecipientID = uddeIMgetIDfromName($nameCandidateTrimmed, $config, true);
			if ($foundRecipientID) {
				if (isset($seenRecipientIDs[(int)$foundRecipientID]))
					continue;
				$seenRecipientIDs[(int)$foundRecipientID] = true;
			}
		}
		$uniqueNames[] = $nameCandidate;
	}
	$anames = $uniqueNames;

	if (!$anames)
		return uddeIMgetFormAgain($myself, $item_id, $to_name_bak, $pmessage, 5, $config);

	// expand always, so the next condition may be fulfilled
	if( ( $config->allowmultiplerecipients && count($anames)>$config->maxrecipients && $config->maxrecipients>0) ||
		(!$config->allowmultiplerecipients && count($anames)>1)	) { // too many recipients
		return uddeIMgetFormAgain($myself, $item_id, $to_name, $pmessage, 6, $config);
	}

	// FIRST ROUND: Check all names that were typed in (lists have been replaced by the corresponding names)
	// ATTENTION: $to_name contains one name only below this line, to restore what the user typed in use $to_name_bak

	// NOTE: A reply contains a valid $to_id and an emtpy string in $to_name, so the array contains an empty entry here.
	foreach ($anames as $value) {

		$to_name = trim($value);

		// when we have a name, then resolve the name
		// remember that replies provide $to_id only and $to_name is empty, so do not try to resolve names when it is empty
		if ($to_name) {
			$to_id = uddeIMgetIDfromName($to_name, $config, true, $ambiguous);		// add "AND block=0"

			if ($ambiguous) { // several users match, never guess the recipient
				return uddeIMgetFormAgain($myself, $item_id, $to_name_bak, $pmessage, 22, $config, $to_name);
			}

			if(!$to_id) { // no user with this username found
				// display to form again so that the user can correct his/her fault
				// the wrong name is displayed in brackets (add brackets only once)
				return uddeIMgetFormAgain($myself, $item_id, $to_name_bak, $pmessage, 3, $config, $to_name);
			} elseif ($to_id==$myself) { // don't send to yourself
				return uddeIMgetFormAgain($myself, $item_id, $to_name_bak, $pmessage, 2, $config, $to_name);
			}
		}

		// a reply has only an id: the account can be deleted or blocked after the original message
		if (!$to_name && (!uddeIMgetUserExists($to_id) || uddeIMgetUserBlock($to_id))) {
			return uddeIMgetFormAgain($myself, $item_id, $to_name_bak, $pmessage, 3, $config, $to_name);
		}

		// now check banning
		if (uddeIMisAllNotAdmin($my_gid) && !uddeIMisAdmin2($my_gid, $config)) {	// I am not an admin, so check if the recipient has been banned
			$is_banned = uddeIMisBanned($to_id, $config);
			if ($is_banned) {
				return uddeIMgetFormAgain($myself, $item_id, $to_name_bak, $pmessage, 17, $config, $to_name);
			}
		}

		// now check blocking
		$isblocked = uddeIMcheckBlockerBlocked($to_id, $myself);
		// well, should be changed in a way that the user can change his input again
		if ($isblocked && $config->blocksystem) { // must not send message to to_id
			if ($config->blockalert) { // sending user shall be informed that (s)he's been blocked
				return uddeIMgetFormAgain($myself, $item_id, $to_name_bak, $pmessage, 9, $config, $to_name);
			}
		}

		// now check group blocking
		 if (uddeIMisReggedOnly($my_gid, $config)) {	// I am a registered user, so check if I am allowed to send to this group
			$is_group_blocked = uddeIMisRecipientBlockedReg($myself, $to_id, $config);
			if ($is_group_blocked) {
				return uddeIMgetFormAgain($myself, $item_id, $to_name_bak, $pmessage, 10, $config, $to_name);
			}
		}
	}

	if(!$pmessage) {
		// write the uddeim menu
		$to_name = $to_name_bak;
		return uddeIMgetFormAgain($myself, $item_id, $to_name, $pmessage, 4, $config);
	}

	// BADWORDFILTER
	$filtered = uddeIMreplaceBadwords($pmessage, $config);
	if ($filtered !== $pmessage && !$config->badwordshold) {
		$to_name = $to_name_bak;
		return uddeIMgetFormAgain($myself, $item_id, $to_name, $filtered, 21, $config);
	}

	// A suspicious message waits for approval. An administrator cannot read it when it has a password.
	$recipients = array_map(static fn ($name) => trim($name) === '' ? (int) $to_id : (int) uddeIMgetIDfromName(trim($name), $config, true), $anames);
	$signals = MessageFilter::check($pmessage, (int) $myself, $recipients, $config);
	if ($signals && (string) $cryptpass !== '' && !Reports::isReadable($config->cryptmode)) {
		return uddeIMgetFormAgain($myself, $item_id, $to_name_bak, $pmessage, 23, $config);
	}

	// UDDEIMFILE
	// We have checked that everything is ok, now do the file uploads
	$uploadfile_temppathname = array();
	$uploadfile_original = array();
	$uploadfile_id = array(); 
	$uploadfile_size = array(); 
	$uploadfile_error = array();
	if( $config->enableattachment && uddeIMisAttachmentAllowed($my_gid, $config)) {
		$noerror = uddeIMhandleAttachments($uploadfile_temppathname, $uploadfile_original, $uploadfile_id, $uploadfile_size, $uploadfile_error, $config);
		if (!$noerror) { // something goes wrong
			// BUGBUG: that is not the best error handling possible but is will do the work
			// iterate through all errorcodes and show the first error found, rest of data will be lost
			// ==> delete all files that were uploaded ok
			foreach ($uploadfile_temppathname as $key => $value) {
				if (file_exists($value))
					unlink($value);
			}
			$to_name = $to_name_bak;
			foreach ($uploadfile_error as $key => $value) {
				if ($value==-1) {	// upload failed
					return uddeIMgetFormAgain($myself, $item_id, $to_name, $pmessage, 18, $config);
				}
				if ($value==-2) {	// file size exceeded
					return uddeIMgetFormAgain($myself, $item_id, $to_name, $pmessage, 19, $config);
				}
				if ($value==-3) {	// file type not allowed
					return uddeIMgetFormAgain($myself, $item_id, $to_name, $pmessage, 20, $config);
				}
				if ($value==-4) {	// empty file
					return uddeIMgetFormAgain($myself, $item_id, $to_name, $pmessage, 26, $config);
				}
				if ($value==-5) {	// too many files
					return uddeIMgetFormAgain($myself, $item_id, $to_name, $pmessage, 27, $config);
				}
			}
			$uploadfile_temppathname = array();		// should never been reached when an error occurs but neverthless destroy old arrays
			$uploadfile_original = array();
			$uploadfile_id = array(); 
			$uploadfile_size = array(); 
			$uploadfile_error = array();
		}
	}
	// The uploaded file is stored in "$uploadfile_tempname" (with path) ad the original name in "$uploadfile_original" (without path) and an Id for the file.
	// When we reach this line we can store these fileames in the DB.


	if(!$to_id) {					// this should never be reached
		$mosmsg = _UDDEIM_NOID;
		uddeJSEFredirect("index.php?option=com_uddeim&task=new&Itemid=".$item_id, $mosmsg, '', 'warning');
	}

	// CAPTCHA (first check for all other errors and then the CAPTCHA)
	if (!uddeIMcheckCAPTCHA($my_gid, $config)) {
		if ($uploadfile_temppathname)
			uddeIMunlinkTempfiles($uploadfile_temppathname, $config);
		$to_name = $to_name_bak;
		return uddeIMgetFormAgain($myself, $item_id, $to_name, $pmessage, 7, $config);
	}

	// stay like this when every recipient blocks the sender
	$emailallowed = false;
	$notify = '';
	$mailfailed = false;
	$messagesaved = false;
	foreach ($anames as $value) {

		$to_name = trim($value);

		if ($to_name) {
			$to_id = uddeIMgetIDfromName($to_name, $config, true);		// add "AND block=0"
		}
		if (!$to_id) {	// that should never happen, but you never know...
			$mosmsg=_UDDEIM_NOID;
			uddeJSEFredirect("index.php?option=com_uddeim&task=new&Itemid=".$item_id, $mosmsg, '', 'warning');
		}

		// now check blocking
		$isblocked = uddeIMcheckBlockerBlocked($to_id, $myself);
		if ($isblocked && $config->blocksystem) { // must not send message to to_id
			continue;
		}

		$savedatum  = uddetime($config->timezone);
		$savetoid   = $to_id;
		$savefromid = $myself;

		// CRYPT
		$config = uddeIMstorageConfig($config, $pmessage, implode(' ', $anames), (string) uddeIMgetNameFromID($savetoid, $config));
		$savemessage = uddeIMprepareMessage(uddeIMRemoveXSS($pmessage), $config, !$config->allowbb, (int) $config->maxlength);

		// add CC: information
		if ($config->allowmultipleuser && $addccinfo && count($anames)>1) {
			$ccinfo = implode(", ", $anames);
			if ($config->allowbb)
				$ccheader = "\n\n[i]"._UDDEIM_CC." ".(($config->cryptmode>=1) ? $ccinfo : addslashes($ccinfo))."[/i]";
			else
				$ccheader = "\n\n"._UDDEIM_CC." ".(($config->cryptmode>=1) ? $ccinfo : addslashes($ccinfo))."";
			$savemessage .= $ccheader;
		}

		// ##################################################################################################
		// SAVE MESSAGE
		// ##################################################################################################

		uddeIMemit("onSaveMessage", Array( "fromid" => $savefromid, "toid" => $savetoid, "replyid" => $messageid ) );
		$insID = uddeIMsaveRAWmessage($savefromid, $savetoid, $messageid, $savemessage, $savedatum, $config, $config->cryptmode, $cryptpass, $storedCryptmode);
		$messagesaved = true;

		// update lastsent field (record already exists since we check this at the very beginning of this component)
		uddeIMupdateEMNlastsent($myself, uddetime($config->timezone));

		// When the account is moderated, delay the message
		$ismoderated = uddeIMgetEMNmoderated($myself) || $signals;
		if ($ismoderated) { // && uddeIMisReggedOnly($my_gid)) {
			uddeIMupdateDelayed($myself, $insID, 1);
		}
		if ($signals) {
			MessageFilter::report((int) $insID, $signals, $config);
		}

		// Check if E-Mail notification or popups are enabled by default, if so create a record for the receiver.
		// Note: Not necessary for "copy to myself" sind the record for the current user has been set at the very beginning...
		if ($config->modnewusers>0 || $config->notifydefault>0 || $config->popupdefault>0 || $config->pubfrontenddefault>0 || $config->autoresponder>0 || $config->autoforward>0) {
			if (!uddeIMexistsEMN($savetoid))
				uddeIMinsertEMNdefaults($savetoid, $config);
		}

		// get the group ID of the recipient
		$rec_gid = uddeIMgetGID((int)$savetoid);
		
		// UDDEIMFILE
		// Now save the uploads
		if (count($uploadfile_temppathname)>=1) {
			$num = count($uploadfile_temppathname);
			uddeIMemit("onSaveMessageAttachment", Array( "num" => $num, "fromid" => $savefromid, "toid" => $savetoid, "replyid" => $messageid ) );
		}
		if( $config->enableattachment && uddeIMisAttachmentAllowed($my_gid, $config))
			uddeIMsaveAttachments($insID, $uploadfile_temppathname, $uploadfile_original, $uploadfile_id, $uploadfile_size, $savedatum, $config);

		uddeIMemitAfterSave($insID, $savefromid, $savetoid, $messageid, $ismoderated);
		
		// ##################################################################################################
		// autoforward code
		// ##################################################################################################
		if ($config->autoforward==1 || 
		   ($config->autoforward==2 && (uddeIMisAdmin($rec_gid)   || uddeIMisAdmin2($rec_gid, $config))) ||
		   ($config->autoforward==3 && (uddeIMisSpecial($rec_gid) || uddeIMisSpecial2($rec_gid, $config))) ) {

           $ison = uddeIMgetEMNautoforward($savetoid);						// recipient has autoforward enabled
			if ($ison==1) {
				$autoforwardid = uddeIMgetEMNautoforwardid($savetoid);	// new recipient

				if ($autoforwardid != $savetoid && uddeIMgetUserExists($autoforwardid)) {
					// not to a user who blocks the sender
					if (!uddeIMgetUserBlock($autoforwardid) && !($config->blocksystem && uddeIMcheckBlockerBlocked($autoforwardid, $myself))) {
						$temp = uddeIMgetNameFromID($savetoid, $config);
						$temp = (($config->cryptmode>=1) ? $temp : addslashes($temp));
						if ($config->allowbb)
							$forwardheader="\n\n[i]("._UDDEIM_THISISAFORWARD.$temp.")[/i]";
						else
							$forwardheader="\n\n("._UDDEIM_THISISAFORWARD.$temp.")";
						$savemessagecopy = $savemessage.$forwardheader;

						$insIDforward = uddeIMsaveRAWmessage($savefromid, $autoforwardid, 0, $savemessagecopy, $savedatum, $config, $config->cryptmode, $cryptpass);

						// When the account is moderated, delay also the forwarded message
						if ($ismoderated) { // && uddeIMisReggedOnly($my_gid)) {
							uddeIMupdateDelayed($myself, $insIDforward, 2);	// 2 = held copy
						}
						if ($signals) {
							MessageFilter::report((int) $insIDforward, $signals, $config);
						}

						// UDDEIMFILE
						if( $config->enableattachment && uddeIMisAttachmentAllowed($my_gid, $config))
							uddeIMsaveAttachments($insIDforward, $uploadfile_temppathname, $uploadfile_original, $uploadfile_id, $uploadfile_size, $savedatum, $config);
					}
				}
			}
		}

		// ##################################################################################################
		// copy to myself?
		// ##################################################################################################
		if($copytome && $config->allowcopytome) {
			$to_name = uddeIMgetNameFromID($savetoid, $config);
			// set reply id if necessary (also copy2me messages might be replies)
			$replyid = $messageid;

			$temp = (($config->cryptmode>=1) ? $to_name : addslashes($to_name));
			if ($config->allowbb)
				$copyheader="\n\n[i]("._UDDEIM_THISISACOPY.$temp.")[/i]";
			else
				$copyheader="\n\n("._UDDEIM_THISISACOPY.$temp.")";

			$savemessagecopy = $savemessage.$copyheader;
			$copyname = addslashes(uddeIMsystemName(_UDDEIM_TO_SMALL." ".$to_name));		// "to username" in systemmsg
			// if($config->allowarchive) { $archiveflag=1; }

			// it is a copy to myself, so assume that the message has already been trashed in the senders outbox (remember: system messages are not shown in the outbox)
			// so set totrashoutbox=1, totrashdateoutbox=uddetime($config->timezone)
			// CRYPT
			$themode=0;
			if ($config->cryptmode==1) {
				$cm = uddeIMencrypt($savemessagecopy,$config->cryptkey,CRYPT_MODE_BASE64);
				$sql="INSERT INTO `#__uddeim` (fromid, toid, replyid, toread, message, datum, disablereply, systemflag, systemmessage, totrashoutbox, totrashdateoutbox, cryptmode, crypthash) VALUES (".(int)$savefromid.", ".(int)$savefromid.", ".(int)$replyid.", 1, '".$cm."', ".$savedatum.", 1, 2, '".$copyname."', 1,".$savedatum.",1,'".md5($config->cryptkey)."')";
			} elseif ($config->cryptmode==5) {
				$cm = uddeIMsiteKeyEncrypt($savemessagecopy);
				$sql="INSERT INTO `#__uddeim` (fromid, toid, replyid, toread, message, datum, disablereply, systemflag, systemmessage, totrashoutbox, totrashdateoutbox, cryptmode, crypthash) VALUES (".(int)$savefromid.", ".(int)$savefromid.", ".(int)$replyid.", 1, '".$cm."', ".$savedatum.", 1, 2, '".$copyname."', 1,".$savedatum.",5,'".uddeIMsiteKeyId()."')";
			} elseif ($config->cryptmode==2) {
				$themode=2;
				$thepass=$cryptpass;
				if ((string) $thepass === '') {	// no password entered, then fallback to obfuscating
					$themode=1;
					$thepass=$config->cryptkey;
				}
				$cm = uddeIMencrypt($savemessagecopy,$thepass,CRYPT_MODE_BASE64);
				$sql="INSERT INTO `#__uddeim` (fromid, toid, replyid, toread, message, datum, disablereply, systemflag, systemmessage, totrashoutbox, totrashdateoutbox, cryptmode, crypthash) VALUES (".(int)$savefromid.", ".(int)$savefromid.", ".(int)$replyid.", 1, '".$cm.             "', ".$savedatum.", 1, 2, '".$copyname."', 1,".$savedatum.",".$themode.",'".md5($thepass)."')";
			} elseif ($config->cryptmode==3) {
				$cm = uddeIMencrypt($savemessagecopy,"",CRYPT_MODE_STOREBASE64);
				$sql="INSERT INTO `#__uddeim` (fromid, toid, replyid, toread, message, datum, disablereply, systemflag, systemmessage, totrashoutbox, totrashdateoutbox, cryptmode) VALUES (".(int)$savefromid.", ".(int)$savefromid.", ".(int)$replyid.", 1, '".$cm."', ".$savedatum.", 1, 2, '".$copyname."', 1,".$savedatum.",3)";
			} elseif ($config->cryptmode==4) {
				$themode=4;
				$thepass=$cryptpass;
				$cipher = CRYPT_MODE_OSSL_AES_256;
				if ((string) $thepass === '') {	// no password entered, then fallback to obfuscating
					$themode=1;
					$thepass=$config->cryptkey;
					$cipher = CRYPT_MODE_BASE64;
				}
				$cm = uddeIMencrypt($savemessagecopy,$thepass,$cipher);
				$sql="INSERT INTO `#__uddeim` (fromid, toid, replyid, toread, message, datum, disablereply, systemflag, systemmessage, totrashoutbox, totrashdateoutbox, cryptmode, crypthash) VALUES (".(int)$savefromid.", ".(int)$savefromid.", ".(int)$replyid.", 1, '".$cm.             "', ".$savedatum.", 1, 2, '".$copyname."', 1,".$savedatum.",".$themode.",'".md5($thepass)."')";
			} else {
				$sql="INSERT INTO `#__uddeim` (fromid, toid, replyid, toread, message, datum, disablereply, systemflag, systemmessage, totrashoutbox, totrashdateoutbox) VALUES (".(int)$savefromid.", ".(int)$savefromid.", ".(int)$replyid.", 1, '".$savemessagecopy."', ".$savedatum.", 1, 2, '".$copyname."', 1,".$savedatum.")";
			}
			$database->setQuery($sql);
			try {
				$database->execute();
			} catch(Exception $e) {
				throw new Exception("SQL error when attempting to save a message. " . get_class($e), 0, $e);
			}
			
			// UDDEIMFILE
			$insCopyID = $database->insertid();
			if( $config->enableattachment && uddeIMisAttachmentAllowed($my_gid, $config))
				uddeIMsaveAttachments($insCopyID, $uploadfile_temppathname, $uploadfile_original, $uploadfile_id, $uploadfile_size, $savedatum, $config);
			
		}

		// ##################################################################################################
		// autoresponder
		// ##################################################################################################
		// When the message waits for approval, the reply is sent when it is delivered.
		if (!$ismoderated)
			uddeIMautorespond($savetoid, $savefromid, $savedatum, $config);

		// ##################################################################################################
		// email notification
		// ##################################################################################################
		// is this a reply?
		$itisareply = $messageid > 0;
		// is the receiver currently online?
		$currentlyonline = uddeIMisOnline($savetoid);

		if ($config->cryptmode>=1) {
			$email=stripslashes($savemessage);
		} else {
			$email=stripslashes(stripslashes($savemessage));	// without encoding remove the safety slashes
		}

		if ($config->emailwithmessage==2 && !uddeIMisAdmin($my_gid) && !uddeIMisAdmin2($my_gid, $config) ||
			$config->emailwithmessage==1 ||
			$config->emailwithmessage==0)
			$forceembedded = 0;

		$type = $forceembedded ? 2 : 0;  // 0=normal, 1=forgetmenot, 2=admin forces text

        $ison = uddeIMgetEMNstatus($savetoid); //get user status setting
        $emailallowed = (($ison==1) || ($ison==10 && !$itisareply) ||
                        ($ison==20 && !$currentlyonline && !$itisareply) ||
                        ($ison==2 && !$currentlyonline)) ? true : false;

        $notify = '';

		// Use the actual stored mode, including the no-password fallback.
        if ($emailallowed && !$ismoderated) {     //send email if...
            if (($config->allowemailnotify==1) ||
                ($config->allowemailnotify==2 && (uddeIMisAdmin($rec_gid) || uddeIMisAdmin2($rec_gid, $config))))

        $notify = uddeIMdispatchEMN($insID, $item_id, $storedCryptmode, $savefromid, $savetoid, $email, $type, $config);
        if ($notify && !intval($notify))
            $mailfailed = true;
        }

		if ($tobedeletedsent) {
			$deletetime=uddetime($config->timezone);
			uddeIMdeleteMessageFromOutbox($myself, $insID, $deletetime);
		}
	}

	// nobody received the message, so the uploaded files are not needed
	if (!$messagesaved && $uploadfile_temppathname)
		uddeIMunlinkTempfiles($uploadfile_temppathname, $config);

	// delete original message?
	if ($tobedeleted) {
		$deletetime=uddetime($config->timezone);
		uddeIMdeleteMessageFromInbox($myself, $messageid, $deletetime);
	}

	$messageType = 'message';
	if ($mailfailed) {
		$mosmsg = _UDDEIM_MESSAGEINFO_ERROR;
		$messageType = 'warning';
	} elseif($messageid) {
		$mosmsg = _UDDEIM_MESSAGE_REPLIEDTO;
        if(intval($notify))
        $mosmsg .= _UDDEIM_MESSAGE_REPLY_INFO;
    } elseif (intval($notify)) {
        $mosmsg=_UDDEIM_MESSAGEINFO_SENT.htmlspecialchars((string)uddeIMgetNameFromID($savetoid, $config), ENT_QUOTES, 'UTF-8', false);
	} else {
		$mosmsg=_UDDEIM_MESSAGE_SENT.(!$emailallowed ? _UDDEIM_MESSAGE_NOINFOMAIL : '');
	}
	if ($signals) {
		$mosmsg = _UDDEIM_HELDFORAPPROVAL;
	}
	if ($tobedeleted) {
		$mosmsg.=_UDDEIM_MOVEDTOTRASH;
	}
  

	// An earlier search would hide the new message in the next list.
	Factory::getApplication()->setUserState('com_uddeim.search', '');

	if($backto) {
		uddeIMmosRedirect($backto, $mosmsg, $messageType);
	}
	uddeJSEFredirect("index.php?option=com_uddeim&task=inbox&Itemid=".$item_id, $mosmsg, '', $messageType);
}



// Sends a message to a "Public User"
// we need the email address here...
// instead of $to_name use the messageid and query the corresponding parameters with (messageid/toid=myself)
// $forceembedded has no function since messages TO PUBLIC USERS are always WITH full text
function uddeIMtoPublicSaveMessage($myself, $pmessage, $tobedeleted, $tobedeletedsent, $forceembedded, $item_id, $messageid, $copytome, $cryptpass, $backto, $config) {
	$mosConfig_sitename = uddeIMgetSitename();
	$pathtosite  = uddeIMgetPath('live_site');

	$database = uddeIMgetDatabase();
	$my_gid = $config->usergid;

	if($config->inboxlimit) {
		if ($config->allowarchive) {		// have an archive and an "archive and inbox" limit, so get number of messages in inbox and archive
			$total = uddeIMgetInboxArchiveCount($myself);
		} else {							// user has switched of archive but there is an limit for "inbox and archive", so count inbox messages only
			$total = uddeIMgetInboxCount($myself);
		}
		if($total>$config->maxarchive && !uddeIMisAdmin($my_gid) && !uddeIMisAdmin2($my_gid, $config)) {
			$mosmsg=_UDDEIM_MSGLIMITREACHED;
			uddeJSEFredirect("index.php?option=com_uddeim&task=inbox&Itemid=".$item_id, $mosmsg, '', 'warning');
		}
	}

	$lastsent = uddeIMgetEMNlastsent($myself);
	$flooding = 0;
	if ($config->timedelay>0) {
		if (uddeIMisReggedOnly($config->usergid, $config)) {
			if ($lastsent) {
				$delay = uddetime($config->timezone) - $lastsent;
				if ($delay <= $config->timedelay)
					$flooding = 1;
			}
		}
	}
	if($flooding) {
		return uddeIMgetReplyForm($myself, $item_id, '', $messageid, $pmessage, 14, $config);
	}
	
	// select the message I write a reply to
	// I need the email address and the sender name of the public user (the message id is $messageid and I am $myself)
	// das war vorher... a.toid=b.id??? richtig sollte a.fromid=b.id sein, also selectInboxMessage nehmen
	// $sql = "SELECT a.*, b.".($config->realnames ? "name" : "username")." AS fromname FROM `#__uddeim` AS a LEFT JOIN `#__users` AS b ON a.toid=b.id WHERE a.toid=".(int)$myself." AND a.id=".(int)$messageid;
	$displaymessages = 	uddeIMselectInboxMessage($myself, $messageid, $config);
	if (count($displaymessages)<1) {
		uddeIMshowNoMessageAccess((int) $item_id);
		return;
	}
	foreach($displaymessages as $displaymessage) {
		$var_toname = $displaymessage->publicname;
		$var_tomail = $displaymessage->publicemail;
	}
	if (!$var_toname || $var_toname==NULL)
		$var_toname = _UDDEIM_PUBLICUSER;
	
	if(!$pmessage) {
		return uddeIMgetReplyForm($myself, $item_id, '', $messageid, $pmessage, 4, $config);
	}

	// BADWORDFILTER: the answer is mailed at once, so it cannot wait for approval
	$filtered = uddeIMreplaceBadwords($pmessage, $config);
	if ($filtered !== $pmessage) {
		return uddeIMgetReplyForm($myself, $item_id, '', $messageid, $filtered, 21, $config);
	}

	// CAPTCHA (first check for all other errors and then the CAPTCHA)
	if (!uddeIMcheckCAPTCHA($my_gid, $config)) {
		return uddeIMgetReplyForm($myself, $item_id, '', $messageid, $pmessage, 7, $config);
	}

	$savedatum  = uddetime($config->timezone);
	$savetoid   = 0;			// reveiver is a public user

	// CRYPT
	$config = uddeIMstorageConfig($config, $pmessage);
	$savemessage = uddeIMprepareMessage(uddeIMRemoveXSS($pmessage), $config, !$config->allowbb, (int) $config->maxlength);

	// maybe its an reply to a message from a public user - https://github.com/slabbi/uddeIM/issues/128
	$replyid = $messageid;

	uddeIMemit("onSavePublicMessage", Array( "fromid" => $myself, "toid" => $savetoid, "replyid" => $replyid ) );
	// we have all we need, now save it
	// CRYPT
	$fromname=addslashes(strip_tags($var_toname));
	$fromemail=addslashes(strip_tags($var_tomail));
	if ($config->cryptmode==1) {
		$cm = uddeIMencrypt($savemessage,$config->cryptkey,CRYPT_MODE_BASE64);
		$sql="INSERT INTO `#__uddeim` (publicname, publicemail, fromid, toid, replyid, message, datum, totrash, totrashdate, toread, cryptmode, crypthash) VALUES ('".$fromname."', '".$fromemail."', ".(int)$myself.", ".(int)$savetoid.", ".(int)$replyid.", '".$cm."', ".$savedatum.",1,".$savedatum.",1,1,'".md5($config->cryptkey)."')";
	} elseif ($config->cryptmode==5) {
		$cm = uddeIMsiteKeyEncrypt($savemessage);
		$sql="INSERT INTO `#__uddeim` (publicname, publicemail, fromid, toid, replyid, message, datum, totrash, totrashdate, toread, cryptmode, crypthash) VALUES ('".$fromname."', '".$fromemail."', ".(int)$myself.", ".(int)$savetoid.", ".(int)$replyid.", '".$cm."', ".$savedatum.",1,".$savedatum.",1,5,'".uddeIMsiteKeyId()."')";
	} elseif ($config->cryptmode==2) {
		$themode=2;
		$thepass=$cryptpass;
		if ((string) $thepass === '') {	// no password entered, then fallback to obfuscating
			$themode=1;
			$thepass=$config->cryptkey;
		}
		$cm = uddeIMencrypt($savemessage,$thepass,CRYPT_MODE_BASE64);
		$sql="INSERT INTO `#__uddeim` (publicname, publicemail, fromid, toid, replyid, message, datum, totrash, totrashdate, toread, cryptmode, crypthash) VALUES ('".$fromname."', '".$fromemail."', ".(int)$myself.", ".(int)$savetoid.", ".(int)$replyid.", '".$cm."', ".$savedatum.",1,".$savedatum.",1,".$themode.",'".md5($thepass)."')";
	} elseif ($config->cryptmode==3) {
		$cm = uddeIMencrypt($savemessage,"",CRYPT_MODE_STOREBASE64);
		$sql="INSERT INTO `#__uddeim` (publicname, publicemail, fromid, toid, replyid, message, datum, totrash, totrashdate, toread, cryptmode) VALUES ('".$fromname."', '".$fromemail."', ".(int)$myself.", ".(int)$savetoid.", ".(int)$replyid.", '".$cm."', ".$savedatum.",1,".$savedatum.",1,3)";
	} elseif ($config->cryptmode==4) {
		$themode=4;
		$thepass=$cryptpass;
		$cipher = CRYPT_MODE_OSSL_AES_256;
		if ((string) $thepass === '') {	// no password entered, then fallback to obfuscating
			$themode=1;
			$thepass=$config->cryptkey;
			$cipher = CRYPT_MODE_BASE64;
		}
		$cm = uddeIMencrypt($savemessage,$thepass,$cipher);
		$sql="INSERT INTO `#__uddeim` (publicname, publicemail, fromid, toid, replyid, message, datum, totrash, totrashdate, toread, cryptmode, crypthash) VALUES ('".$fromname."', '".$fromemail."', ".(int)$myself.", ".(int)$savetoid.", ".(int)$replyid.", '".$cm."', ".$savedatum.",1,".$savedatum.",1,".$themode.",'".md5($thepass)."')";
	} else {
		$sql="INSERT INTO `#__uddeim` (publicname, publicemail, fromid, toid, replyid, message, datum, totrash, totrashdate, toread) VALUES ('".$fromname."', '".$fromemail."', ".(int)$myself.", ".(int)$savetoid.", ".(int)$replyid.", '".$savemessage."', ".$savedatum.",1,".$savedatum.",1)";
	}
	$database->setQuery($sql);
	try {
		$database->execute();
	} catch(Exception $e) {
		throw new Exception("SQL error when attempting to save a message. " . get_class($e), 0, $e);
	}
	$insID = $database->insertid();
	uddeIMemitAfterSave($insID, $myself, $savetoid, $replyid);

	// update lastsent field (record already exists since we check this at the very beginning of this component)
	uddeIMupdateEMNlastsent($myself, uddetime($config->timezone));

	// copy to myself?
	if($copytome && $config->allowcopytome) {

		$temp = (($config->cryptmode>=1) ? $var_toname : addslashes($var_toname));
		if ($config->allowbb)
			$copyheader="\n\n[i]("._UDDEIM_THISISACOPY.$temp.")[/i]";
		else
			$copyheader="\n\n("._UDDEIM_THISISACOPY.$temp.")";

		// also copy2me messages can be replies
		$replyid = $messageid;
		$savemessagecopy = $savemessage.$copyheader;
		$copyname = addslashes(uddeIMsystemName(_UDDEIM_TO_SMALL." ".$var_toname));			// "to username" in systemmsg
		// if($config->allowarchive) { $archiveflag=1; }

		// it is a copy to myself, so assume that the message has already been trashed in the senders outbox (remember: system messages are not shown in the outbox)
		// so set totrashoutbox=1, totrashdateoutbox=uddetime($config->timezone)
		// CRYPT
		if ($config->cryptmode==1) {
			$cm = uddeIMencrypt($savemessagecopy,$config->cryptkey,CRYPT_MODE_BASE64);
			$sql="INSERT INTO `#__uddeim` (fromid, toid, replyid, toread, message, datum, disablereply, systemflag, systemmessage, archived, totrashoutbox, totrashdateoutbox, cryptmode, crypthash) VALUES (".(int)$myself.", ".(int)$myself.", ".(int)$replyid.", 1, '".$cm."', ".$savedatum.", 1, 2, '".$copyname."', 0, 1,".$savedatum.",1,'".md5($config->cryptkey)."')";
		} elseif ($config->cryptmode==5) {
			$cm = uddeIMsiteKeyEncrypt($savemessagecopy);
			$sql="INSERT INTO `#__uddeim` (fromid, toid, replyid, toread, message, datum, disablereply, systemflag, systemmessage, archived, totrashoutbox, totrashdateoutbox, cryptmode, crypthash) VALUES (".(int)$myself.", ".(int)$myself.", ".(int)$replyid.", 1, '".$cm."', ".$savedatum.", 1, 2, '".$copyname."', 0, 1,".$savedatum.",5,'".uddeIMsiteKeyId()."')";
		} elseif ($config->cryptmode==2) {
			$themode=2;
			$thepass=$cryptpass;
			if ((string) $thepass === '') {	// no password entered, then fallback to obfuscating
				$themode=1;
				$thepass=$config->cryptkey;
			}
			$cm = uddeIMencrypt($savemessagecopy,$thepass,CRYPT_MODE_BASE64);
			$sql="INSERT INTO `#__uddeim` (fromid, toid, replyid, toread, message, datum, disablereply, systemflag, systemmessage, archived, totrashoutbox, totrashdateoutbox, cryptmode, crypthash) VALUES (".(int)$myself.", ".(int)$myself.", ".(int)$replyid.", 1, '".$cm.             "', ".$savedatum.", 1, 2, '".$copyname."', 0, 1,".$savedatum.",".$themode.",'".md5($thepass)."')";
		} elseif ($config->cryptmode==3) {
			$cm = uddeIMencrypt($savemessagecopy,"",CRYPT_MODE_STOREBASE64);
			$sql="INSERT INTO `#__uddeim` (fromid, toid, replyid, toread, message, datum, disablereply, systemflag, systemmessage, archived, totrashoutbox, totrashdateoutbox, cryptmode) VALUES (".(int)$myself.", ".(int)$myself.", ".(int)$replyid.", 1, '".$cm."', ".$savedatum.", 1, 2, '".$copyname."', 0, 1,".$savedatum.",3)";
		} elseif ($config->cryptmode==4) {
			$themode=4;
			$thepass=$cryptpass;
			$cipher = CRYPT_MODE_OSSL_AES_256;
			if ((string) $thepass === '') {	// no password entered, then fallback to obfuscating
				$themode=1;
				$thepass=$config->cryptkey;
				$cipher = CRYPT_MODE_BASE64;
			}
			$cm = uddeIMencrypt($savemessagecopy,$thepass,$cipher);
			$sql="INSERT INTO `#__uddeim` (fromid, toid, replyid, toread, message, datum, disablereply, systemflag, systemmessage, archived, totrashoutbox, totrashdateoutbox, cryptmode, crypthash) VALUES (".(int)$myself.", ".(int)$myself.", ".(int)$replyid.", 1, '".$cm.             "', ".$savedatum.", 1, 2, '".$copyname."', 0, 1,".$savedatum.",".$themode.",'".md5($thepass)."')";
		} else {
			$sql="INSERT INTO `#__uddeim` (fromid, toid, replyid, toread, message, datum, disablereply, systemflag, systemmessage, archived, totrashoutbox, totrashdateoutbox) VALUES (".(int)$myself.", ".(int)$myself.", ".(int)$replyid.", 1, '".$savemessagecopy."', ".$savedatum.", 1, 2, '".$copyname."', 0, 1,".$savedatum.")";
		}
		$database->setQuery($sql);
		try {
			$database->execute();
		} catch(Exception $e) {
			throw new Exception("SQL error when attempting to save a message. " . get_class($e), 0, $e);
		}
	}

	// send notification (message) to public user
	// check if we have an email address
	//	uddeIMdispatchEMN(msgid, $myself, 0, $savemessage, 0, $config);
	$notify = 0;
	// if e-mail traffic stopped, don't send.
	if($config->emailtrafficenabled && $var_tomail) {

		$var_fromname = uddeIMgetNameFromID($myself, $config);
		if (!$var_fromname)
			$var_fromname=$config->sysm_username;

		$var_body = _UDDEIM_EMN_BODY_PUBLICWITHMESSAGE;
		$var_body = str_replace("%livesite%", $pathtosite, $var_body);
		$var_body = str_replace("%you%", $var_toname, $var_body);
		$var_body = str_replace("%site%", $mosConfig_sitename, $var_body);
		$var_body = str_replace("%user%", $var_fromname, $var_body);
		$var_message = $config->cryptmode>=1 ? stripslashes($savemessage) : stripslashes(stripslashes($savemessage));
		$var_body = str_replace("%pmessage%", uddeIMgetPlainMailText($var_message), $var_body);

		$subject = _UDDEIM_EMN_SUBJECT;
		$subject = str_replace("%livesite%", $pathtosite, $subject);
		$subject = str_replace("%site%", $mosConfig_sitename, $subject);
		$subject = str_replace("%you%", $var_toname, $subject);
		$subject = str_replace("%user%", $var_fromname, $subject);

		$replyto = $var_tomail;
		$replytoname = "";
		$values = ['%you%' => $var_toname, '%user%' => $var_fromname, '%site%' => $mosConfig_sitename, '%pmessage%' => uddeIMgetPlainMailText($var_message)];
		$html = MailLayout::render('guest', $values, ['userId' => $myself], $config);
		$subject = MailLayout::subject('guest', $values, $subject, $config);
		$notify = uddeIMsendmail($config->emn_sendername, $config->emn_sendermail, $var_toname, $var_tomail, $subject, $var_body, $replyto, $replytoname, "", $config, $html);

		//if(uddeIMsendmail($config->emn_sendername, $config->emn_sendermail, $var_toname, $var_tomail, $subject, $var_body, $replyto, $replytoname, "", $config)) {
		//  	// maybe a code here that the email cound not have been sent
		//}
	}
    //else // just for testing to see if variables are correct
    //echo $var_tomail.'='.$config->emailtrafficenabled;

	if ($tobedeletedsent) {
		$deletetime=uddetime($config->timezone);
		uddeIMdeleteMessageFromOutbox($myself, $insID, $deletetime);
	}

	// A guest only gets the answer by e-mail.
	$mailed = (bool) intval($notify);

	// delete the original message? Not when the guest got no answer, the user has to try again.
	if ($tobedeleted && $mailed) {
		$deletetime=uddetime($config->timezone);
		uddeIMdeleteMessageFromInbox($myself, $messageid, $deletetime);
	}

	$mosmsg = $mailed ? _UDDEIM_MESSAGE_REPLIEDTO : _UDDEIM_REPLY_NOTMAILED;

	if ($mailed && $tobedeleted) {
		$mosmsg.=_UDDEIM_MOVEDTOTRASH;
	}

	if($backto) {
		uddeIMmosRedirect($backto, $mosmsg, $mailed ? 'message' : 'warning');
	}
	uddeJSEFredirect("index.php?option=com_uddeim&task=inbox&Itemid=".$item_id, $mosmsg, '', $mailed ? 'message' : 'warning');
}

// *****************************************************************************************

// BUGBUG: $tobedeleted and $tobedeletedsent, $to_id, $to_name not used here
/** The form for a system message, empty or after an error. */
function uddeIMgetSystemForm($myself, $item_id, $pmessage, $error, $config): MessageForm {
	$form = new MessageForm($config, $myself, $item_id);
	$form->isSystem = true;
	$form->text = $pmessage;
	$form->error = $error;
	return $form;
}

/** Users without the right to send system messages go to the inbox. */
function uddeIMrequireSystemMessageRight($item_id, $config) {
	if (!uddeIMcanSendSystemMessage($config))
		uddeJSEFredirect("index.php?option=com_uddeim&task=inbox&Itemid=".$item_id, _UDDEIM_NOTALLOWED_SYSM_GM, '', 'warning');
}

/**
 * Sends the system message when it is confirmed ($sysgm_really). Returns the form when something is wrong,
 * and otherwise the values for the page that asks to confirm: recipients (HTML), sender, group, system (users
 * cannot answer), quiet (no notification), embedded (e-mail with the text), hours (valid for), text, password, files.
 */
function uddeIMsaveSysgm($myself, $to_name, $to_id, $pmessage, $tobedeleted, $tobedeletedsent, $forceembedded, $item_id, $messageid, $sysgm_sys, $sysgm_nonotify, $sysgm_universe, $sysgm_validfor, $sysgm_really, $cryptpass, $config) {
	$database = uddeIMgetDatabase();

	$to_name = stripslashes($to_name ?? '');

	$my_gid = $config->usergid;
	uddeIMrequireSystemMessageRight($item_id, $config);

	// what is username of sender?
	$sendername = uddeIMgetNameFromID($myself, $config);
	if ($sysgm_sys)
		$sendername=$config->sysm_username;

	if (trim((string) $pmessage) === '')
		return uddeIMgetSystemForm($myself, $item_id, $pmessage, 4, $config);

	if (!$sysgm_really) {
		// send not confirmed. ask for confirmation

		// CAPTCHA (first check for all other errors and then the CAPTCHA)
		if (!uddeIMcheckCAPTCHA($my_gid, $config)) {
			return uddeIMgetSystemForm($myself, $item_id, $pmessage, 7, $config);
		}

		getAdditonalGroups($add_special, $add_admin, $config);

        $usql = 0;
        $universe = '';
		if (uddeIMcheckJversion()>=2) {		// J1.6
			if ($sysgm_universe=="sysgm_toall") {
				$universe=_UDDEIM_SYSGM_WILLSENDTOALL;
				$usql="SELECT count(id) FROM `#__users` WHERE block=0";
			} elseif ($sysgm_universe=="sysgm_toalllogged") {
				$universe=_UDDEIM_SYSGM_WILLSENDTOALLLOGGED;
				$usql="SELECT count(DISTINCT a.id) FROM `#__users` AS a, `#__session` AS b WHERE a.block=0 AND a.id=b.userid";
			} elseif ($sysgm_universe=="sysgm_toallspecial") {
				$universe=_UDDEIM_SYSGM_WILLSENDTOALLSPECIAL;
				$usql="SELECT count(*) FROM (SELECT DISTINCT u.id FROM (`#__users` AS u INNER JOIN `#__user_usergroup_map` AS um ON u.id=um.user_id) 
						INNER JOIN `#__usergroups` AS g ON um.group_id=g.id 
						WHERE u.block=0 AND g.id IN (".uddeIMwithSubGroups("3,4,5,6,7,8".$add_admin.$add_special).")) AS aTable";
			} elseif ($sysgm_universe=="sysgm_toalladmins") {
				$universe=_UDDEIM_SYSGM_WILLSENDTOALLADMINS;
				$usql="SELECT count(*) FROM (SELECT DISTINCT u.id FROM (`#__users` AS u INNER JOIN `#__user_usergroup_map` AS um ON u.id=um.user_id) 
						INNER JOIN `#__usergroups` AS g ON um.group_id=g.id 
						WHERE u.block=0 AND g.id IN (".uddeIMwithSubGroups("7,8".$add_admin).")) AS aTable";
			} elseif ($config->showgroups) {
				$aclsql = "SELECT title AS name FROM `#__usergroups` WHERE id=".(int)$sysgm_universe;
				$database->setQuery($aclsql);
				$universe=$database->loadResult();
				$usql="SELECT count(*) FROM (SELECT DISTINCT u.id
						FROM (`#__users` AS u INNER JOIN `#__user_usergroup_map` AS um ON u.id=um.user_id) 
						INNER JOIN `#__usergroups` AS g ON um.group_id=g.id 
						WHERE u.block=0 AND g.id=".(int)$sysgm_universe.") AS aTable";
			}
		}


		if (!$universe) {
			$mosmsg=_UDDEIM_SYSGM_ERRORNORECIPS;
			uddeJSEFredirect("index.php?option=com_uddeim&task=inbox&Itemid=".$item_id, $mosmsg, '', 'warning');
		}

		if ($usql) {
			$database->setQuery($usql);
			$rf = (int)$database->loadResult();
			$rft = ($rf==1) ? _UDDEIM_RECIPIENTFOUND : _UDDEIM_RECIPIENTSFOUND;
			$universe.=" (".$rf." ".$rft.")";
		}



		// UDDEIMFILE
		// We have checked that everything is ok, now do the file uploads
		$uploadfile_temppathname = array();
		$uploadfile_original = array();
		$uploadfile_id = array(); 
		$uploadfile_size = array(); 
		$uploadfile_error = array();
		if( $config->enableattachment && uddeIMisAttachmentAllowed($my_gid, $config)) {
			$noerror = uddeIMhandleAttachments($uploadfile_temppathname, $uploadfile_original, $uploadfile_id, $uploadfile_size, $uploadfile_error, $config);
			if (!$noerror) { // something goes wrong
				// BUGBUG: that is not the best error handling possible but is will do the work
				// iterate through all errorcodes and show the first error found, rest of data will be lost
				// ==> delete all files that were uploaded ok
				foreach ($uploadfile_temppathname as $key => $value) {
					if (file_exists($value))
						unlink($value);
				}
				foreach ($uploadfile_error as $key => $value) {
					if ($value==-1)	// upload failed
						return uddeIMgetSystemForm($myself, $item_id, $pmessage, 18, $config);
					if ($value==-2)	// file size exceeded
						return uddeIMgetSystemForm($myself, $item_id, $pmessage, 19, $config);
					if ($value==-3)	// file type not allowed
						return uddeIMgetSystemForm($myself, $item_id, $pmessage, 20, $config);
					if ($value==-4)	// empty file
						return uddeIMgetSystemForm($myself, $item_id, $pmessage, 26, $config);
					if ($value==-5)	// too many files
						return uddeIMgetSystemForm($myself, $item_id, $pmessage, 27, $config);
				}
				$uploadfile_temppathname = array();		// should never been reached when an error occurs but neverthless destroy old arrays
				$uploadfile_original = array();
				$uploadfile_id = array(); 
				$uploadfile_size = array(); 
				$uploadfile_error = array();
			} else {
				$savedatum=uddetime($config->timezone);
				uddeIMpreSaveAttachments($uploadfile_temppathname, $uploadfile_original, $uploadfile_id, $uploadfile_size, $savedatum, $config);
			}
		}
		// The uploaded file is stored in "$uploadfile_tempname" (with path) ad the original name in "$uploadfile_original" (without path) and an Id for the file.
		// When we reach this line we can store these fileames in the DB.

		return array(
			'recipients' => $universe,
			'sender'     => $sendername,
			'group'      => $sysgm_universe,
			'system'     => $sysgm_sys,
			'quiet'      => $sysgm_nonotify,
			'embedded'   => $forceembedded,
			'hours'      => $sysgm_validfor,
			'text'       => $pmessage,
			'password'   => $cryptpass,
			'files'      => $uploadfile_id,
		);

	} else { // sysgm_really is set to true, send is confirmed. Now send it.

		$input = Factory::getApplication()->getInput();
		$pendingfiles = (array) $input->post->get('uploadfile_id', [], 'string');
		$uploadfile_temppathname = array();
		$uploadfile_original = array();
		$uploadfile_id = array();
		$uploadfile_size = array();
		$attachmentallowed = $config->enableattachment && uddeIMisAttachmentAllowed($my_gid, $config);
		if ($attachmentallowed)
			uddeIMloadPendingAttachments($pendingfiles, $uploadfile_temppathname, $uploadfile_original, $uploadfile_id, $uploadfile_size);

		$savedatum=uddetime($config->timezone);
		if($sysgm_validfor>0) {
			$now=uddetime($config->timezone);
			$validuntil=$now+($sysgm_validfor*3600);
		} else {
			$validuntil=0;
		}
		$savefromid=$myself;
		$savedisablereply=0;
		$savesysflag="";
		if($sysgm_sys) {
			$savesysflag=addslashes(uddeIMsystemName($config->sysm_username)); 	// system message
			$savedisablereply=1; 								// and users can't reply to them
		} else {
			$savesysflag=addslashes(uddeIMsystemName($sendername));
			$savedisablereply=0;
		}

		$config = uddeIMstorageConfig($config, $pmessage);
		$savemessage = uddeIMprepareMessage(uddeIMRemoveXSS($pmessage), $config);

		getAdditonalGroups($add_special, $add_admin, $config);
		if (uddeIMcheckJversion()>=2) {		// J1.6
			// who shall get the message?
			if($sysgm_universe=="sysgm_toall") {
				$sql="SELECT id FROM `#__users` WHERE block=0";
			} elseif($sysgm_universe=="sysgm_toalllogged") {
				$sql="SELECT DISTINCT a.id FROM `#__users` AS a, `#__session` AS b WHERE block=0 AND a.id=b.userid";
			} elseif($sysgm_universe=="sysgm_toallspecial") {
				$sql="SELECT DISTINCT u.id FROM (`#__users` AS u INNER JOIN `#__user_usergroup_map` AS um ON u.id=um.user_id) 
							INNER JOIN `#__usergroups` AS g ON um.group_id=g.id 
							WHERE u.block=0 AND g.id IN (".uddeIMwithSubGroups("3,4,5,6,7,8".$add_admin.$add_special).")";
			} elseif($sysgm_universe=="sysgm_toalladmins") {
				$sql="SELECT DISTINCT u.id FROM (`#__users` AS u INNER JOIN `#__user_usergroup_map` AS um ON u.id=um.user_id) 
							INNER JOIN `#__usergroups` AS g ON um.group_id=g.id 
							WHERE u.block=0 AND g.id IN (".uddeIMwithSubGroups("7,8".$add_admin).")";
			} elseif ($config->showgroups) {
				$sql="SELECT DISTINCT u.id FROM (`#__users` AS u INNER JOIN `#__user_usergroup_map` AS um ON u.id=um.user_id) 
							INNER JOIN `#__usergroups` AS g ON um.group_id=g.id 
							WHERE u.block=0 AND g.id=".(int)$sysgm_universe;
			}
		} else {
			// who shall get the message?
			if($sysgm_universe=="sysgm_toall") {
				$sql="SELECT id FROM `#__users` WHERE block=0";
			} elseif($sysgm_universe=="sysgm_toalllogged") {
				$sql="SELECT DISTINCT a.id FROM `#__users` AS a, `#__session` AS b WHERE block=0 AND a.id=b.userid";
			} elseif($sysgm_universe=="sysgm_toallspecial") {
				$sql="SELECT id FROM `#__users` WHERE block=0 AND gid IN (19,20,21,23,24,25".$add_admin.")";
			} elseif($sysgm_universe=="sysgm_toalladmins") {
				$sql="SELECT id FROM `#__users` WHERE block=0 AND gid IN (24,25".$add_admin.")";
			} elseif ($config->showgroups) {
				$sql="SELECT id FROM `#__users` WHERE block=0 AND gid=".(int)$sysgm_universe;
			}
		}
		// query the database
		$database->setQuery($sql);
		$receivers=$database->loadObjectList();

		if (!count($receivers)) {
			// when there are temporary files, remove them and the markers
			uddeIMpreSaveAttachmentsRemove($config, $uploadfile_id);
			$mosmsg = _UDDEIM_SYSGM_ERRORNORECIPS;
			uddeJSEFredirect("index.php?option=com_uddeim&task=sysgm&Itemid=".$item_id, $mosmsg, '', 'warning');
		}
		// we have all we need, now save it


		// when we have reached that, we can remove the temporary attachment markers since the files will be referenced later
		if ($attachmentallowed)
			uddeIMpreSaveAttachmentsFinish($uploadfile_id, $config);


		foreach($receivers as $receiver) {
			$savetoid=$receiver->id;

			// it is a systemmsg to "toid", so assume that the message has already been trashed in the senders outbox (remember: system messages are not shown in the outbox)
			// so set totrashoutbox=1, totrashdateoutbox=uddetime($config->timezone)
			// CRYPT
			$themode = 0;
			if ($config->cryptmode==1) {
				$themode = 1;
				$cm = uddeIMencrypt($savemessage,$config->cryptkey,CRYPT_MODE_BASE64);
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, expires, systemmessage, systemflag, disablereply, totrashoutbox, totrashdateoutbox, cryptmode, crypthash) VALUES (".(int)$savefromid.", ".(int)$savetoid.", '".$cm."', ".$savedatum.", ".$validuntil.", '".$savesysflag."', 1,".$savedisablereply.", 1, ".$savedatum.",1,'".md5($config->cryptkey)."')";
			} elseif ($config->cryptmode==5) {
				$themode = 5;
				$cm = uddeIMsiteKeyEncrypt($savemessage);
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, expires, systemmessage, systemflag, disablereply, totrashoutbox, totrashdateoutbox, cryptmode, crypthash) VALUES (".(int)$savefromid.", ".(int)$savetoid.", '".$cm."', ".$savedatum.", ".$validuntil.", '".$savesysflag."', 1,".$savedisablereply.", 1, ".$savedatum.",5,'".uddeIMsiteKeyId()."')";
			} elseif ($config->cryptmode==2) {
				$themode = 2;
				$thepass=$cryptpass;
				if ((string) $thepass === '') {	// no password entered, then fallback to obfuscating
					$themode = 1;
					$thepass=$config->cryptkey;
				}
				$cm = uddeIMencrypt($savemessage,$thepass,CRYPT_MODE_BASE64);
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, expires, systemmessage, systemflag, disablereply, totrashoutbox, totrashdateoutbox, cryptmode, crypthash) VALUES (".(int)$savefromid.", ".(int)$savetoid.", '".$cm."', ".$savedatum.", ".$validuntil.", '".$savesysflag."', 1,".$savedisablereply.", 1, ".$savedatum.", ".$themode.",'".md5($thepass)."')";
			} elseif ($config->cryptmode==3) {
				$themode = 3;
				$cm = uddeIMencrypt($savemessage,"",CRYPT_MODE_STOREBASE64);
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, expires, systemmessage, systemflag, disablereply, totrashoutbox, totrashdateoutbox, cryptmode) VALUES (".(int)$savefromid.", ".(int)$savetoid.", '".$cm."', ".$savedatum.", ".$validuntil.", '".$savesysflag."', 1,".$savedisablereply.", 1, ".$savedatum.",3)";
			} elseif ($config->cryptmode==4) {
				$themode = 4;
				$thepass=$cryptpass;
				$cipher = CRYPT_MODE_OSSL_AES_256;
				if ((string) $thepass === '') {	// no password entered, then fallback to obfuscating
					$themode = 1;
					$thepass=$config->cryptkey;
					$cipher = CRYPT_MODE_BASE64;
				}
				$cm = uddeIMencrypt($savemessage,$thepass,$cipher);
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, expires, systemmessage, systemflag, disablereply, totrashoutbox, totrashdateoutbox, cryptmode, crypthash) VALUES (".(int)$savefromid.", ".(int)$savetoid.", '".$cm."', ".$savedatum.", ".$validuntil.", '".$savesysflag."', 1,".$savedisablereply.", 1, ".$savedatum.", ".$themode.",'".md5($thepass)."')";
			} else {
				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, expires, systemmessage, systemflag, disablereply, totrashoutbox, totrashdateoutbox) VALUES (".(int)$savefromid.", ".(int)$savetoid.", '".$savemessage."', ".$savedatum.", ".$validuntil.", '".$savesysflag."', 1,".$savedisablereply.", 1,".$savedatum.")";
			}
			$database->setQuery($sql);
			try {
				$database->execute();
			} catch(Exception $e) {
				throw new Exception("SQL error when attempting to save a message. " . get_class($e), 0, $e);
			}
			$insID = $database->insertid();



			// UDDEIMFILE
			// Now save the uploads
			if ($attachmentallowed)
				uddeIMsaveAttachments($insID, $uploadfile_temppathname, $uploadfile_original, $uploadfile_id, $uploadfile_size, $savedatum, $config);

			uddeIMemitAfterSave($insID, $savefromid, $savetoid, 0, false, true);

			// Check if E-Mail notification or popups are enabled by default, if so create a record for the receiver.
			if ($config->modnewusers>0 || $config->notifydefault>0 || $config->popupdefault>0 || $config->pubfrontenddefault>0 || $config->autoresponder>0 || $config->autoforward>0) {
				if (!uddeIMexistsEMN($savetoid))
					uddeIMinsertEMNdefaults($savetoid, $config);
			}

			// Check if notifications are not disabled temporary
			if (!$sysgm_nonotify) {

				// e-mail notification code
				// is the receiver currently online?
				$currentlyonline = uddeIMisOnline($savetoid);

				if ($config->cryptmode>=1) {
					$email=stripslashes($savemessage);
				} else {
					$email=stripslashes(stripslashes($savemessage));	// without encoding remove the safety slashes
				}

				$type = 0; 			// 0=normal message, 1=forgetmenot, 2=admin forces text
				if ($forceembedded)
					$type = 2;		// admin forces
				if($config->allowemailnotify==1) {
					$ison = uddeIMgetEMNstatus($savetoid);
					if($sysgm_sys) {
						$emn_fromid = 0;
					} else {
						$emn_fromid = $savefromid;
					}
					if (($ison==1) || ($ison==2 && !$currentlyonline) || ($ison==10) || ($ison==20 && !$currentlyonline))  {
						uddeIMdispatchEMN($insID, $item_id, $themode, $emn_fromid, $savetoid, $email, $type, $config);
						// 0 stands for normal (not forgetmenot)
					}
				} elseif($config->allowemailnotify==2) {
					$my_gid = uddeIMgetGID($savetoid);
					if (uddeIMisAdmin($my_gid) || uddeIMisAdmin2($my_gid, $config)) {
						$ison = uddeIMgetEMNstatus($savetoid);
						if($sysgm_sys) {
							$emn_fromid = 0;
						} else {
							$emn_fromid = $savefromid;
						}
						if (($ison==1) || ($ison==2 && !$currentlyonline) || ($ison==10) || ($ison==20 && !$currentlyonline))  {
							uddeIMdispatchEMN($insID, $item_id, $themode, $emn_fromid, $savetoid, $email, $type, $config);
							// 0 stands for normal (not forgetmenot)
						}
					}
				}
			}
		}
		$mosmsg=_UDDEIM_MESSAGE_SENT;
		uddeJSEFredirect("index.php?option=com_uddeim&task=inbox&Itemid=".$item_id, $mosmsg);
	}
}
