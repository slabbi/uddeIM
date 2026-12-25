// ********************************************************************************************
// Title          udde Instant Messages (uddeIM)
// Description    Instant Messages System for Joomla 5
// Author         © 2007-2024 Stephan Slabihoud, v5 joomod.de
// License        This is free software and you may redistribute it under the GPL.
//                uddeIM comes with absolutely no warranty.
//                Use at your own risk. For details, see the license at
//                http://www.gnu.org/licenses/gpl.txt
//                Other licenses can be found in LICENSES folder.
//                Redistributing this file is only allowed when keeping the header unchanged.
// ********************************************************************************************

// Insert emoticons

function emo($e)
{
	// fix SSL: keep cursor in the currect line
	var txtarea = document.sendeform.pmessage;
	var scrollTop = txtarea.scrollTop;

 // document.sendeform.pmessage.value=document.sendeform.pmessage.value+$e;
 pasteAtCursor(document.sendeform.pmessage,$e);
 document.sendeform.pmessage.focus();

	// fix SSL: keep cursor in the currect line
	txtarea.scrollTop = scrollTop;
}

function pasteAtCursor(theGirl, theGuy) {
/* This function is based upon a function in PHPMyAdmin */
/* (C) www.phpmyadmin.net. Changed by/for uddeIM */
/* See http://www.gnu.org/copyleft/gpl.html for license */
	if (document.selection) {
		//IE support
		var sluss;
		theGirl.focus();
		sel = document.selection.createRange();
		sluss = sel.text.length;
		sel.text = theGuy;
		if (theGuy.length > 0) {
			sel.moveStart('character', -theGuy.length + sluss);
		}		
	} else if (theGirl.selectionStart || theGirl.selectionStart == '0') {
		//MOZILLA/NETSCAPE support
		var startPos = theGirl.selectionStart;
		var endPos = theGirl.selectionEnd;
		theGirl.value = theGirl.value.substring(0, startPos) + theGuy + theGirl.value.substring(endPos, theGirl.value.length);
		theGirl.selectionStart = startPos + theGuy.length;
		theGirl.selectionEnd = startPos + theGuy.length;
	} else {
		theGirl.value += theGuy;
	}
}

