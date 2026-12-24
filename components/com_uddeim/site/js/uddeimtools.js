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

var uddeimW3CDOM = (document.createElement && document.getElementsByTagName);

function textCount(field,counterfield,max) {
	const points = Array.from(field.value);
	if (points.length > max)
		field.value = points.slice(0, max).join('');
	counterfield.value = max - Math.min(points.length, max);
}

// Initialize the counter for existing reply or validation text without truncating it.
function uddeIMInitializeTextCounter() {
	const form = document.forms.sendeform;
	if (form && form.elements.pmessage && form.elements.characterstyped) {
		const counter = form.elements.characterstyped;
		counter.value = Math.max(0, Number(counter.defaultValue) - Array.from(form.elements.pmessage.value).length);
	}
}
if (document.readyState === 'loading')
	document.addEventListener('DOMContentLoaded', uddeIMInitializeTextCounter);
else
	uddeIMInitializeTextCounter();
window.addEventListener('pageshow', uddeIMInitializeTextCounter);

// Recount after an IME composition is committed, even if no final key event follows.
document.addEventListener('compositionend', function(event) {
	const field = event.target;
	if (field.name === 'pmessage' && field.form && field.form.name === 'sendeform' && field.form.elements.characterstyped)
		field.dispatchEvent(new Event('input', {bubbles: true}));
});
function wiglwogl(uddeElement) { 
	uddeForm = uddeElement.form; 
	uddeElement = uddeForm.elements[uddeElement.name]; 
	if (uddeElement.length) { 
		bChecked = uddeElement[0].checked; 
		for(i = 1; i < uddeElement.length; i++) 
			uddeElement[i].checked = bChecked; 
	} 
} 
function inboxDelete(url) {
	document.messages.action = url;
	document.messages.submit();
}
function outboxDelete(url) {
	document.messages.action = url;
	document.messages.submit();
}
function archiveDownload(url) {
	document.messages.action = url;
	document.messages.submit();
}
function archiveTrash(url) {
	document.messages.action = url;
	document.messages.submit();
}
function listsDelete(url) {
	document.messages.action = url;
	document.messages.submit();
}
function uddeidswap(id) {
	bb = document.getElementById(id);
	if (bb.style.visibility == 'visible') {
		bb.style.visibility = 'hidden';
	} else {
		bb.style.visibility = 'visible';
	}
}

function uddeIMaddToSelection( frmName, srcListName, tgtListName, maxOnList ) {
	var form = eval( 'document.' + frmName );
	var srcList = eval( 'form.' + srcListName );
	var tgtList = eval( 'form.' + tgtListName );
	
	var destinationIds = eval( 'document.' + frmName + '.listids' );

	var srcLen = srcList.length;
	var tgtLen = tgtList.length;
	var tgt = "x";

	var idjoin = new Array();
	
	//build array of target items
	for ( var i=tgtLen-1; i > -1; i-- ) {
		tgt += "," + tgtList.options[i].value + ","
	}

	//Pull selected resources and add them to list	
//	for ( var i=0; i < srcLen; i++ ) {
	for ( var i=srcLen-1; i >= 0; i-- ) {
		if ( tgtList.length<maxOnList && srcList.options[i].selected && tgt.indexOf( "," + srcList.options[i].value + "," ) == -1 ) {
			if ( srcList.options[i].value == 0 || ( tgtLen != 0 && tgtList.options[0].value == 0 ) ) {
				for ( var j = tgtLen-1; j > -1; j-- ) {
					tgtList.options[j] = null;						
				}
			} 
//			var textto_ar = srcList.options[i].text.split('‹');
//			opt = new Option( textto_ar[0], srcList.options[i].value );
			opt = new Option( srcList.options[i].text, srcList.options[i].value );
			tgtList.options[tgtList.length] = opt;
			srcList.options[i] = null;
		}
		else if (tgtList.length>=maxOnList) {
            alert(form.getAttribute("data-uddeim-list-limit-message") || "maximum of " + maxOnList + " list entries reached");
            break;
            }
	}

	// now remove these entries from the source list
//	for ( var i=srcLen-1; i > -1; i-- ) {
//		if ( srcList.options[i].selected ) {
//			srcList.options[i] = null;
//		}
//	}

	// collect all IDs from the target list
	for ( var i=0; i < tgtList.length; i++ ) {
		idjoin[i] = tgtList.options[i].value;						
	}
	destinationIds.value = idjoin.join( ',' );
}

function uddeIMremoveFromSelection( frmName, srcListName, tgtListName, maxOnList ) {
	var form = eval( 'document.' + frmName );
	var srcList = eval( 'form.' + srcListName );
	var tgtList = eval( 'form.' + tgtListName );
	
	var destinationIds = eval( 'document.' + frmName + '.listids' );
	var idjoin = new Array();

	var srcLen = srcList.length;

	for ( var i=srcLen-1; i > -1; i-- ) {
		if ( srcList.options[i].selected ) {
			// add removed entry to dest list again
			opt = new Option( srcList.options[i].text, srcList.options[i].value );
			tgtList.options[tgtList.length] = opt;

			srcList.options[i] = null;
			// break;	- remove all selected entries
		}
	}
	
	for ( var i=0; i < srcList.length; i++ ) {
		idjoin[i] = srcList.options[i].value;						
	}
	destinationIds.value = idjoin.join( ',' );
}

function userlistdblclick( sel, frmName, srcListName, tgtListName, maxOnList ) {
	uddeIMaddToSelection( frmName, srcListName, tgtListName, maxOnList );
}
function selectionlistdblclick( sel, frmName, srcListName, tgtListName, maxOnList ) {
	uddeIMremoveFromSelection( frmName, srcListName, tgtListName, maxOnList );
}

function uddeIMtoggleLayer(itemID) {
  if (document.getElementById('uddeimdivlayer_'+itemID).style.display=='none')
	document.getElementById('uddeimdivlayer_'+itemID).style.display = 'inline';
  else
	document.getElementById('uddeimdivlayer_'+itemID).style.display = 'none';
}

function uddeIMtoggleLayer2(itemID) {
  if (document.getElementById('uddeimdivlayer_'+itemID).style.display=='none') {
	document.getElementById('uddeimdivlayerpreview_'+itemID).style.display = 'none';
	document.getElementById('uddeimdivlayer_'+itemID).style.display = 'inline';
  } else {
	document.getElementById('uddeimdivlayer_'+itemID).style.display = 'none';
	document.getElementById('uddeimdivlayerpreview_'+itemID).style.display = 'inline';
  }
}

function uddeIMtoggleread(rowId, toggle, messageId) {
    if (!toggle) {
        return;
    }
    const preview = document.getElementById('uddeimdivlayerpreview_' + rowId);
    const layer = document.getElementById('uddeimdivlayer_' + rowId);
    const opening = layer.style.display === 'none';
    preview.style.display = opening ? 'none' : 'inline';
    layer.style.display = opening ? 'inline' : 'none';

    const status = document.getElementById('uddeim-read-' + messageId);
    if (opening && status && status.dataset.read === '0') {
        uddeIMchangeReadStatus(status);
    }
}

async function uddeIMchangeReadStatus(link) {
    if (link.hasAttribute('aria-busy')) {
        return;
    }

    const read = link.dataset.read === '0';
    const url = read ? link.dataset.markRead : link.dataset.markUnread;
    const icon = link.querySelector('img.readp');
    link.setAttribute('aria-busy', 'true');
    try {
        const body = new URLSearchParams({[link.dataset.token]: '1'});
        const response = await fetch(url, {method: 'POST', body, redirect: 'error', cache: 'no-store'});
        if (!response.ok || (await response.json()).read !== read) {
            throw new Error('Unconfirmed read status');
        }

        link.dataset.read = read ? '1' : '0';
        icon.src = icon.src.replace(/(?:nonew|new)_im\.gif$/, read ? 'nonew_im.gif' : 'new_im.gif');
        icon.alt = icon.title = read ? _read : _unread;
    } catch (error) {
        alert('Could not save the read status. Refresh the page and try again.');
    } finally {
        link.removeAttribute('aria-busy');
    }
}

async function uddeIMflgSwitch(task, messageId) {
    // The read status link of the same message has the form token and the address for this site.
    const status = document.getElementById('uddeim-read-' + messageId);
    const star = Array.from(document.querySelectorAll('a[href*="uddeIMflgSwitch"]'))
        .find(link => link.getAttribute('href').includes('flag","' + messageId + '"'));
    const icon = star.querySelector('img.flagp');
    const flagged = task === 'flag';

    try {
        const body = new URLSearchParams({[status.dataset.token]: '1'});
        const url = status.dataset.markRead.replace('task=markread', 'task=' + task);
        const response = await fetch(url, {method: 'POST', body, redirect: 'error', cache: 'no-store'});
        if (!response.ok) {
            throw new Error('Unconfirmed flag');
        }

        star.setAttribute('href', star.getAttribute('href').replace('"' + task + '"', flagged ? '"unflag"' : '"flag"'));
        icon.src = icon.src.replace(/star(?:on|off)/, flagged ? 'staron' : 'staroff');
        icon.alt = icon.title = flagged ? _flagged : _unflagged;
    } catch (error) {
        alert('Could not save the flag. Refresh the page and try again.');
    }
}
