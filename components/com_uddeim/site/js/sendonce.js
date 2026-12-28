// uddeIM - GNU/GPLv3, see LICENSES folder.
// A second click on Send, while the page waits for the server, would send the message twice.
(() => {
	'use strict';

	// After this time the form can be sent again, for example when the user stopped loading the page.
	const WAIT = 30000;
	let sent = new WeakMap();

	// On window, so after all checks on the form itself: a form that they stop is not sent.
	window.addEventListener('submit', (event) => {
		const form = event.target;

		if (event.defaultPrevented || form.getAttribute('name') !== 'sendeform') {
			return;
		}

		if (Date.now() - (sent.get(form) ?? -WAIT) < WAIT) {
			event.preventDefault();
			return;
		}

		sent.set(form, Date.now());
	});

	// The Back button can show the same page again.
	window.addEventListener('pageshow', () => {
		sent = new WeakMap();
	});
})();
