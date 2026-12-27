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

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Uddeim\Component\Uddeim\Site\Service\MessageForm;

// *****************************************************************************************

function uddeIMdeleteMessageOutbox($myself, $messageid, $limit, $limitstart, $item_id, $ret, $config, $listQuery = '') {
	// Delete sets outbox trash flag to true (it does not erase the message from the db, this is only done by PRUNING the messages. So messages deleted from the inbox will be moved to the trash can of the respective user
	$deletetime=uddetime($config->timezone);
	uddeIMdeleteMessageFromOutbox($myself, $messageid, $deletetime);

	if ($ret=='archive' && $config->allowarchive) {
		uddeJSEFredirect("index.php?option=com_uddeim&task=archive&Itemid=".$item_id."&limit=".$limit."&limitstart=".$limitstart.$listQuery);
	} elseif ($ret=='top') {
		uddeJSEFredirect("index.php?option=com_uddeim&task=outbox&Itemid=".$item_id);
	} else {
		uddeJSEFredirect("index.php?option=com_uddeim&task=outbox&Itemid=".$item_id."&limit=".$limit."&limitstart=".$limitstart.$listQuery);
	}
}

function uddeIMdeleteOutbox($myself, $item_id, $arcmes, $limit, $limitstart, $config, $listQuery = '') {

	if (!is_array($arcmes) || empty($arcmes)) {
		uddeJSEFredirect("index.php?option=com_uddeim&task=outbox&Itemid=".$item_id."&limit=".$limit."&limitstart=".$limitstart.$listQuery, _UDDEIM_NOMSGSELECTED, '', 'warning');
		return;
	}
    $n = count($arcmes);
	for ($i = 0; $i <= ($n-1); $i++) {
		$rightnow=uddetime($config->timezone);
		if($arcmes[$i]>0) {
			uddeIMdeleteMessageFromOutbox($myself, $arcmes[$i], $rightnow);
		}
	}
	uddeJSEFredirect("index.php?option=com_uddeim&task=outbox&Itemid=".$item_id."&limit=".$limit."&limitstart=".$limitstart.$listQuery);
}

// *****************************************************************************************

/** Deletes a sent message that is not read yet, and returns the form with its text and recipient. */
function uddeIMrecallMessage($myself, $item_id, $messageid, $cryptpass, $config) {
	$displaymessages = uddeIMselectOutboxMessageIfUnread($myself, $messageid, $config);
	//if(count($displaymessages)<1) {
	if(empty($displaymessages)) {
		$mosmsg = _UDDEIM_COULDNOTRECALL;
		uddeJSEFredirect("index.php?option=com_uddeim&task=outbox&Itemid=".$item_id, $mosmsg, '', 'warning');
		return;
	}

	$recipname = "";
	$recalled_message = "";
	foreach($displaymessages as $themessage) {

		// recalling a message to a public user makes no sense since it has been sent anyway
		if ( uddeIMisPublicUser($themessage->toname,$themessage->toid) ) {
			$mosmsg = _UDDEIM_COULDNOTRECALLPUBLIC;
			uddeJSEFredirect("index.php?option=com_uddeim&task=outbox&Itemid=".$item_id, $mosmsg, '', 'warning');
			return;
		}

		// CRYPT
		$recalled_message = uddeIMgetMessage($themessage->message, $cryptpass, $themessage->cryptmode, $themessage->crypthash, $config->cryptkey, $decryptSuccess);
		if (!$decryptSuccess) {
			if (in_array((int) $themessage->cryptmode, [2, 4], true)) {	// nothing is lost, the user can try again
				uddeJSEFredirect("index.php?option=com_uddeim&task=recallpass&Itemid=".$item_id."&messageid=".(int) $messageid, _UDDEIM_WRONGPASS, '', 'warning');
				return;
			}
			uddeJSEFredirect("index.php?option=com_uddeim&task=outbox&Itemid=".$item_id, _UDDEIM_COULDNOTRECALL, '', 'warning');
			return;
		}
		$recalled_message = stripslashes($recalled_message ?? '');
		$recipname 		  = uddeIMgetRecipientNameFromID($themessage->toid, $config);
	}
	$recalled = $displaymessages[0];

	// The files belong to the message that is deleted now.
	if ($config->enableattachment && uddeIMgetAttachmentCount($messageid))
		Factory::getApplication()->enqueueMessage(Text::_('COM_UDDEIM_RECALL_ATTACHMENTS'), 'warning');

	uddeIMpurgeMessageFromUser($myself, $messageid);

	$form = new MessageForm($config, $myself, $item_id);
	$form->recipient = $recipname;
	$form->text = $recalled_message;
	$form->isRecalled = true;

	// An answer stays an answer to the same message, also when that message is in the trash can.
	$original = $recalled->replyid ? uddeIMselectInboxMessage($myself, $recalled->replyid, $config) : array();
	if ($original && $original[0]->fromid == $recalled->toid) {
		$form->recipient = $recalled->toid;
		$form->messageId = (int)$recalled->replyid;
		$form->isReply = true;
		$form->showRecipient = true;
	}
	return $form;
}
