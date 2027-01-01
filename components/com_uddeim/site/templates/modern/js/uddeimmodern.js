/*
 * uddeIM style "modern"
 * License: GNU/GPLv3, see LICENSES folder.
 */
document.addEventListener('DOMContentLoaded', () => {
	'use strict';

	const root = document.getElementById('uddeim');

	if (!root) {
		return;
	}

	// The tabs scroll on a phone: show the current one.
	const tabs = root.querySelector('.uim-tabs');
	const active = tabs?.querySelector('.uim-active');

	if (active) {
		const tab = active.getBoundingClientRect();
		const bar = tabs.getBoundingClientRect();

		if (tab.left < bar.left || tab.right > bar.right) {
			tabs.scrollLeft += tab.left - bar.left - (bar.width - tab.width) / 2;
		}
	}

	root.addEventListener('click', (event) => {
		const close = event.target.closest('[data-uim-close]');
		const copy = event.target.closest('[data-uim-copy]');

		if (close) {
			const details = close.closest('details');
			details.open = false;
			details.querySelector('summary').focus();
		}
		if (copy) {
			copyField(document.getElementById(copy.dataset.uimCopy)).then(() => {
				copy.lastElementChild.textContent = copy.dataset.uimDone;
			}, () => {});
		}
	});

	const views = root.querySelector('.uim-views');

	views?.addEventListener('submit', (event) => {
		const button = event.submitter;

		if (!button) {
			return;
		}
		event.preventDefault();

		const url = new URL(views.action);
		const body = new FormData(views);

		url.searchParams.set('format', 'raw');
		body.set('listview', button.value);
		views.querySelectorAll('button').forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
		document.getElementById('uddeim-m').classList.toggle('uim-wide', button.value === '1');

		// Without an answer the choice is only for this page.
		fetch(url, { method: 'POST', body, redirect: 'error', cache: 'no-store' })
			.then((response) => response.json())
			.catch((error) => console.error(error));
	});

	function copyField(field) {
		field.select();

		// The clipboard is only there on a site with https.
		return navigator.clipboard
			? navigator.clipboard.writeText(field.value)
			: (document.execCommand('copy') ? Promise.resolve() : Promise.reject(new Error('copy')));
	}

	const form = document.getElementById('listsform');
	const source = document.getElementById('uim-listdata');

	if (form && source) {
		startContactList(form, JSON.parse(source.textContent));
	}

	const captcha = root.querySelector('[data-uim-captcha]');

	if (captcha) {
		const showCode = (renew) => fetch(captcha.dataset.uimCaptcha + (renew ? '&renew=1' : ''))
			.then((response) => response.text())
			.then((code) => { captcha.src = 'data:image/jpeg;base64,' + code; })
			.catch((error) => console.error(error));

		document.getElementById('uim-newcaptcha').addEventListener('click', () => showCode(true));
		showCode(false);
	}

	/** The initials, the same as in layouts/mailbox/avatar.php. */
	function avatar(user) {
		const words = user[1].split(/[\s._-]+/u).filter(Boolean);
		const circle = document.createElement('span');
		const first = (word) => Array.from(word ?? '?')[0];

		circle.className = 'uim-avatar uim-colour' + (user[0] % 5);
		circle.setAttribute('aria-hidden', 'true');
		circle.textContent = (first(words[0]) + (words.length > 1 ? first(words[words.length - 1]) : '')).toLocaleUpperCase();

		return circle;
	}

	/** The form for a contact list: users are added by typing a name, or from the list of all users. */
	function startContactList(listForm, data) {
		const STEP = 100;
		const byName = (a, b) => a[1].localeCompare(b[1]);
		const hidden = document.getElementById('listids');
		const pills = document.querySelector('#uim-members ul');
		const input = document.getElementById('uim-adduser');
		const showAll = document.getElementById('uim-allusers');
		const box = document.getElementById('uim-users');
		const nobody = document.getElementById('uim-nousers');
		const count = document.getElementById('uim-membercount');
		const name = document.getElementById('uim-listname');
		const hint = document.getElementById('uim-listhint');
		const members = data.members;
		let users = data.users;
		let found = [];
		let chosen = -1;
		let isAll = false;

		name.addEventListener('input', () => {
			// The server only keeps these characters.
			const clean = name.value.replace(/[^A-Za-z0-9_-]/g, '');

			if (clean !== name.value) {
				const position = name.selectionStart - (name.value.length - clean.length);
				name.value = clean;
				name.setSelectionRange(position, position);
			}
			hint.querySelector('b').textContent = '#' + clean;
			hint.hidden = clean === '';
		});

		input.addEventListener('input', () => search());
		input.addEventListener('keydown', (event) => {
			if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
				event.preventDefault();
				if (box.hidden) {
					isAll = true;
					search();
				}
				choose(chosen + (event.key === 'ArrowDown' ? 1 : -1));
			} else if (event.key === 'Enter') {
				// Never save the list with Enter in this field.
				event.preventDefault();
				if (chosen >= 0 || (found.length === 1 && input.value.trim())) {
					add(found[Math.max(chosen, 0)]);
				}
			} else if (event.key === 'Escape' && (isAll || input.value !== '')) {
				event.preventDefault();
				isAll = false;
				input.value = '';
				search();
			} else if (event.key === 'Backspace' && input.value === '' && members.length) {
				remove(members[members.length - 1]);
			}
		});
		showAll.addEventListener('click', () => {
			isAll = !isAll;
			search();
			input.focus();
		});
		box.addEventListener('mousedown', (event) => event.preventDefault());
		box.addEventListener('click', (event) => {
			const row = event.target.closest('li');

			if (row) {
				add(found[Number(row.dataset.index)]);
				input.focus();
			}
		});
		box.addEventListener('scroll', () => {
			if (box.scrollTop + box.clientHeight > box.scrollHeight - 200) {
				showRows();
			}
		});
		// Not saved with a name that is typed but not added.
		listForm.addEventListener('submit', (event) => {
			if (input.value.trim() !== '') {
				event.preventDefault();
				input.focus();
			}
		});

		function add(user) {
			if (members.length >= data.max) {
				return;
			}
			users = users.filter((other) => other !== user);
			members.push(user);
			input.value = '';
			showMembers();
			search();
		}

		function remove(user) {
			members.splice(members.indexOf(user), 1);
			users = [...users, user].sort(byName);
			showMembers();
			search();
			input.focus();
		}

		function search() {
			const text = input.value.trim().toLocaleLowerCase();
			const isOpen = (text !== '' || isAll) && !input.disabled;

			found = isOpen ? users.filter((user) => user[1].toLocaleLowerCase().includes(text)) : [];
			box.replaceChildren();
			box.hidden = !found.length;
			nobody.hidden = !isOpen || found.length > 0;
			showAll.setAttribute('aria-expanded', String(isOpen));
			input.setAttribute('aria-expanded', String(!box.hidden));
			showRows();
			choose(-1);
		}

		/** The next part of the names: a site can have many users. */
		function showRows() {
			const start = box.children.length;

			box.append(...found.slice(start, start + STEP).map((user, i) => {
				const row = document.createElement('li');
				row.id = 'uim-user' + (start + i);
				row.dataset.index = start + i;
				row.setAttribute('role', 'option');
				row.setAttribute('aria-selected', 'false');
				row.append(avatar(user), user[1]);

				return row;
			}));
		}

		function choose(index) {
			box.children[chosen]?.setAttribute('aria-selected', 'false');
			chosen = Math.max(-1, Math.min(index, box.children.length - 1));

			const row = box.children[chosen];

			if (row) {
				row.setAttribute('aria-selected', 'true');
				row.scrollIntoView({ block: 'nearest' });
				input.setAttribute('aria-activedescendant', row.id);
			} else {
				input.removeAttribute('aria-activedescendant');
			}
		}

		function showMembers() {
			pills.replaceChildren(...members.map((user) => {
				const pill = document.createElement('li');
				const button = document.createElement('button');
				const icon = document.createElement('span');

				icon.className = 'uim-i uim-i-close';
				button.type = 'button';
				button.setAttribute('aria-label', data.remove + ': ' + user[1]);
				button.append(icon);
				button.addEventListener('click', () => remove(user));
				pill.append(avatar(user), user[1], button);

				return pill;
			}));
			hidden.value = members.map((user) => user[0]).join(',');
			count.textContent = data.count.replace('%1$s', members.length).replace('%2$s', data.max);
			input.disabled = showAll.disabled = members.length >= data.max;
		}

		showMembers();
	}
});
