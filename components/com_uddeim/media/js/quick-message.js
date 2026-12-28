/**
 * uddeIM - short form for a message on the same page.
 *
 * A click on a link with the attributes of uddeIMAPI::getQuickMessageAttributes()
 * opens the form in a window or in the page. Without JavaScript the link opens
 * the normal form of uddeIM.
 */
(() => {
  'use strict';

  const forms = new WeakMap(); // link => container, so that a text stays when the form is closed
  let count = 0;
  let emojiPicker; // Promise with the HTML, loaded when the first form opens

  const create = (tag, className, text) => {
    const element = document.createElement(tag);
    element.className = className;

    if (text) {
      element.textContent = text;
    }

    return element;
  };

  const button = (type, className, text) => {
    const element = create('button', `btn ${className}`, text);
    element.type = type;

    return element;
  };

  const addEmojiPicker = async (container, options) => {
    if (!options.emoji) {
      return;
    }

    try {
      emojiPicker = emojiPicker || fetch(options.emoji, { credentials: 'same-origin' })
        .then((response) => (response.ok ? response.text() : ''));
      container.innerHTML = await emojiPicker;
      container.dispatchEvent(new CustomEvent('uddeim:emoji-added', { bubbles: true }));
    } catch (error) {
      emojiPicker = undefined; // The form also works without the picker.
    }
  };

  /** The form itself. It does not know where it is shown. */
  const createForm = (link, options, close) => {
    const form = create('form', 'uddeim-quick-form');
    const withName = (sentence) => sentence.replace('%s', () => link.dataset.uddeimQuickName);
    const title = create('h2', 'uddeim-quick-title', withName(options.title));
    const note = create('p', 'uddeim-quick-note', withName(options.note));
    const label = create('label', '', options.message);
    const text = create('textarea', 'form-control');
    const aboutLabel = create('label', 'uddeim-quick-about');
    const about = create('input', '');
    const emoji = create('div', 'uddeim-quick-emoji');
    const status = create('div', 'uddeim-quick-status');
    const buttons = create('div', 'uddeim-quick-buttons');
    const send = button('submit', 'btn-primary', options.send);
    const full = button('submit', 'btn-secondary', options.full);
    const cancel = button('button', 'btn-secondary', options.close);

    count += 1;
    title.id = `uddeim-quick-title-${count}`;
    note.id = `uddeim-quick-note-${count}`;
    text.id = `uddeim-quick-text-${count}`;
    text.setAttribute('aria-describedby', note.id);
    label.htmlFor = text.id;
    text.name = 'pmessage';
    text.rows = 6;
    text.required = true;
    text.autofocus = true;

    if (options.maxlength > 0) {
      text.maxLength = options.maxlength;
    }

    // An extension can say what the message is about, see onUddeimGetReference in DEVELOPER/API.md.
    if (link.dataset.uddeimQuickAbout) {
      about.type = 'checkbox';
      about.checked = true;
      aboutLabel.append(about, ` ${options.about.replace('%s', () => link.dataset.uddeimQuickAboutTitle || '')}`);
    }

    status.setAttribute('role', 'status');
    // The normal form takes over the text.
    form.method = 'post';
    form.action = link.href;
    full.formNoValidate = true;
    cancel.addEventListener('click', close);

    const show = (state, message) => {
      status.dataset.state = state;
      status.textContent = message;
    };

    form.addEventListener('submit', async (event) => {
      if (event.submitter === full) {
        // The box in the short form is also for the normal form.
        if (link.dataset.uddeimQuickAbout) {
          const address = new URL(link.href);
          address.searchParams.set('about', about.checked ? link.dataset.uddeimQuickAbout : '');
          form.action = address.href;
        }

        return;
      }

      event.preventDefault();

      if (send.disabled) {
        return;
      }

      send.disabled = true;
      show('', '');

      try {
        const response = await fetch(options.url, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'X-CSRF-Token': Joomla.getOptions('csrf.token', ''), Accept: 'application/json' },
          body: new URLSearchParams({
            recip: link.dataset.uddeimQuick,
            pmessage: text.value,
            about: about.checked ? link.dataset.uddeimQuickAbout : '',
          }),
        });
        const result = await response.json();

        if (result.success) {
          forms.delete(link);
          [note, label, text, aboutLabel, emoji, send, full].forEach((element) => element.remove());
          show('sent', result.message);
          cancel.focus();
        } else {
          show('error', result.message || options.error);
        }
      } catch (error) {
        show('error', options.error);
      }

      send.disabled = false;
    });

    buttons.append(send, full, cancel);
    form.append(title, note, label, text);

    if (link.dataset.uddeimQuickAbout) {
      form.append(aboutLabel);
    }

    form.append(emoji, status, buttons);
    addEmojiPicker(emoji, options);

    return { form, title, text };
  };

  const showInWindow = (link, options) => {
    const dialog = create('dialog', 'uddeim-quick');
    const { form, title } = createForm(link, options, () => dialog.close());

    dialog.setAttribute('aria-labelledby', title.id);
    dialog.append(form);
    document.body.append(dialog);
    // After a message was sent, the next click starts with an empty form.
    dialog.addEventListener('close', () => {
      if (forms.get(link) !== open) {
        dialog.remove();
      }

      link.focus();
    });

    const open = () => dialog.showModal();

    return open;
  };

  const showInPage = (link, options) => {
    const container = create('div', 'uddeim-quick');
    const { form, text } = createForm(link, options, () => {
      container.remove();
      link.setAttribute('aria-expanded', 'false');
      link.focus();
    });

    container.append(form);

    return () => {
      // Below the paragraph with the link, but inside a table cell or list item.
      // An extension can name a better place in data-uddeim-quick-place, a CSS selector.
      const place = link.dataset.uddeimQuickPlace;
      const block = (place && link.closest(place))
        || link.closest('p, h1, h2, h3, h4, h5, h6, td, th, li, dd, div, section, article') || link;

      if (block.matches('p, h1, h2, h3, h4, h5, h6, a')) {
        block.after(container);
      } else {
        block.append(container);
      }

      link.setAttribute('aria-expanded', 'true');
      text.focus();
    };
  };

  document.addEventListener('click', (event) => {
    const link = event.target instanceof Element ? event.target.closest('a[data-uddeim-quick]') : null;
    const options = Joomla.getOptions('com_uddeim.quickMessage');

    // Leave "open in a new tab" to the browser.
    if (!link || !options || event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
      return;
    }

    event.preventDefault();

    if (!forms.has(link)) {
      forms.set(link, link.dataset.uddeimQuickDisplay === 'inline' ? showInPage(link, options) : showInWindow(link, options));
    }

    forms.get(link)();
  });
})();
