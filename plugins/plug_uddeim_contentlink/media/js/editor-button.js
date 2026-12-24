/**
 * uddeIM - editor button that inserts a link to write a message to a user.
 */
import { JoomlaEditorButton } from 'editor-api';

const text = (key) => Joomla.Text._(key.startsWith('J') ? key : `PLG_CONTENT_UDDEIM_CONTENTLINK_${key}`);

const element = (tag, properties = {}, children = []) => {
  const node = Object.assign(document.createElement(tag), properties);
  node.append(...children);

  return node;
};

const findUsers = async (search) => {
  const { base = '' } = Joomla.getOptions('system.paths') || {};
  const response = await fetch(`${base}/index.php?option=com_ajax&group=content&plugin=uddeim_contentlink&format=json`, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'X-CSRF-Token': Joomla.getOptions('csrf.token', '') },
    body: new URLSearchParams({ search }),
  });
  const result = await response.json();

  if (!result.success) {
    throw new Error(result.message);
  }

  return result.data[0] || [];
};

/** The characters { } < > would end the code. */
const clean = (value) => value.replace(/[{}<>]/g, ' ').replace(/\s+/g, ' ').trim();

const escapeHtml = (value) => value.replace(/&/g, '&amp;');

const selectedText = (editor) => {
  const parsed = new DOMParser().parseFromString(editor.getSelection() || '', 'text/html');

  return clean(parsed.body.textContent);
};

const openDialog = (editor) => {
  const search = element('input', {
    type: 'search', id: 'uddeim-contentlink-search', className: 'form-control', autocomplete: 'off', autofocus: true,
  });
  const users = element('select', {
    className: 'form-select mt-2', size: 6, required: true, hidden: true, ariaLabel: text('USER'),
  });
  const status = element('div', { className: 'form-text', textContent: text('USER_HINT') });
  const label = element('input', {
    type: 'text', id: 'uddeim-contentlink-text', className: 'form-control', value: selectedText(editor), autocomplete: 'off',
  });
  const insert = element('button', { type: 'submit', className: 'btn btn-primary', textContent: text('INSERT'), disabled: true });
  const cancel = element('button', { type: 'button', className: 'btn btn-secondary', textContent: text('JCANCEL') });
  const heading = element('h2', { id: 'uddeim-contentlink-title', className: 'h3 mb-3', textContent: text('BUTTON') });
  const form = element('form', {}, [
    heading,
    element('div', { className: 'mb-3' }, [
      element('label', { htmlFor: search.id, className: 'form-label', textContent: text('USER') }), search, users, status,
    ]),
    element('div', { className: 'mb-3' }, [
      element('label', { htmlFor: label.id, className: 'form-label', textContent: text('TEXT') }), label,
      element('div', { className: 'form-text', textContent: text('TEXT_HINT') }),
    ]),
    element('div', { className: 'd-flex gap-2' }, [insert, cancel]),
  ]);
  const dialog = element('dialog', { className: 'uddeim-contentlink' }, [form]);
  let timer;
  let request = 0;

  status.setAttribute('role', 'status');
  dialog.setAttribute('aria-labelledby', heading.id);
  dialog.style.cssText = 'width:min(32rem,calc(100vw - 2rem));padding:1.5rem;border:1px solid rgba(128,128,128,.5);border-radius:.5rem;'
    + 'color:var(--body-color,var(--bs-body-color,CanvasText));background:var(--body-bg,var(--bs-body-bg,Canvas))';

  const update = async () => {
    const value = search.value.trim();
    request += 1;
    const current = request;
    let found = [];
    let message = text('USER_HINT');

    if (value.length > 1) {
      try {
        found = await findUsers(value);
        message = found.length ? '' : text('NOBODY');
      } catch (error) {
        message = text('ERROR');
      }
    }

    // Ignore the answer to an older search.
    if (current !== request) {
      return;
    }

    users.replaceChildren(...found.map((user) => new Option(`${user.name} (${user.username})`, user.id)));
    users.hidden = !found.length;
    users.selectedIndex = found.length ? 0 : -1;
    insert.disabled = !found.length;
    status.textContent = message;
  };

  search.addEventListener('input', () => {
    clearTimeout(timer);
    insert.disabled = true; // until the list belongs to this name
    timer = setTimeout(update, 250);
  });

  cancel.addEventListener('click', () => dialog.close());
  dialog.addEventListener('close', () => dialog.remove());
  form.addEventListener('submit', (event) => {
    event.preventDefault();

    if (!users.value) {
      return;
    }

    const linkText = escapeHtml(clean(label.value));
    dialog.close();
    editor.replaceSelection(`{pmslink:id=${Number(users.value)}${linkText ? `,${linkText}` : ''}}`);
  });

  document.body.append(dialog);
  dialog.showModal();
};

JoomlaEditorButton.registerAction('uddeim-contentlink', openDialog);
