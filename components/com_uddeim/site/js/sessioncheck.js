// uddeIM - GNU/GPLv3, see LICENSES folder.
// Before a message is sent: is the user still logged in? With a menu item for registered users, Joomla sends a
// visitor to the login page before uddeIM can show the text again. The text would be lost.
(() => {
	'use strict';

	const settings = Joomla.getOptions('com_uddeim.sessioncheck');
	const checked = new WeakSet();
	const busy = new WeakSet();

	// Only a clear answer stops the message. After any other problem the server decides.
	const isLoggedOut = async () => {
		const controller = new AbortController();
		const timer = setTimeout(() => controller.abort(), 5000);

		try {
			const response = await fetch(settings.url, { cache: 'no-store', signal: controller.signal });
			const text = (await response.text()).trim();

			return response.ok && (text === settings.answer || (response.redirected && !/^\d+$/.test(text)));
		} catch (error) {
			return false;
		} finally {
			clearTimeout(timer);
		}
	};

	// Safari before version 16 has no requestSubmit().
	const sendAgain = (form, button) => {
		if (form.requestSubmit) {
			form.requestSubmit(button);
		} else {
			(button || form.querySelector('[type="submit"]')).click();
		}
	};

	const showNotice = (form) => {
		let notice = form.querySelector('.uddeim-loggedout');

		if (!notice) {
			notice = document.createElement('div');
			notice.className = 'uddeim-loggedout alert alert-warning';
			notice.setAttribute('role', 'alert');
			notice.tabIndex = -1;
			form.prepend(notice);
		}

		notice.textContent = Joomla.Text._('COM_UDDEIM_LOGGEDOUT');
		notice.focus();
	};

	document.addEventListener('submit', async (event) => {
		const form = event.target;

		if (event.defaultPrevented || form.getAttribute('name') !== 'sendeform' || checked.delete(form)) {
			return;
		}

		event.preventDefault();

		if (busy.has(form)) {
			return;
		}

		busy.add(form);
		const loggedOut = await isLoggedOut();
		busy.delete(form);

		if (loggedOut) {
			showNotice(form);
			return;
		}

		checked.add(form);
		sendAgain(form, event.submitter);
	});
})();
