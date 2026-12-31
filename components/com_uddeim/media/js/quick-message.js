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

  const createBox = (sentence) => {
    const label = create('label', '');
    const box = create('input', '');

    box.type = 'checkbox';
    box.checked = true;
    label.append(box, ` ${sentence}`);

    return { box, label };
  };

  /**
   * What the message is about: a box for the link, and one for the text that the user selected.
   * An extension gives the link, see onUddeimGetReference in DEVELOPER/API.md.
   */
  const createAbout = (link, options) => {
    const { uddeimQuickAbout: reference, uddeimQuickAboutTitle: title } = link.dataset;
    const element = create('div', '');
    const about = createBox(options.about.replace('%s', () => title || ''));
    const quote = createBox(options.quote);
    const part = create('div', 'uddeim-quick-quote');
    const words = create('div', 'uddeim-quick-words');
    let selected = '';

    // The quote is below the link in the message, so without the link there is no quote.
    const update = () => {
      part.hidden = !selected || !about.box.checked;
      words.hidden = !quote.box.checked;
    };

    about.label.className = 'uddeim-quick-about';
    about.box.addEventListener('change', update);
    quote.box.addEventListener('change', update);
    part.append(quote.label, words);

    if (reference) {
      element.append(about.label, part);
    }

    update();

    return {
      element,
      reference: () => (reference && about.box.checked ? reference : ''),
      quote: () => (part.hidden || !quote.box.checked ? '' : selected),
      // Without a new selection, the form keeps the quote that it has.
      showQuote: () => {
        const text = link.dataset.uddeimQuickSelected || '';

        if (text && text !== selected) {
          const characters = [...text];
          selected = text;
          words.textContent = characters.length > options.maxquote ? `${characters.slice(0, options.maxquote - 1).join('').trimEnd()}…` : text;
          quote.box.checked = true;
          update();
        }
      },
    };
  };

  /** The form itself. It does not know where it is shown. */
  const createForm = (link, options, close) => {
    const about = createAbout(link, options);
    const form = create('form', 'uddeim-quick-form');
    const withName = (sentence) => sentence.replace('%s', () => link.dataset.uddeimQuickName);
    const title = create('h2', 'uddeim-quick-title', withName(options.title));
    const note = create('p', 'uddeim-quick-note', withName(options.note));
    const label = create('label', '', options.message);
    const text = create('textarea', 'form-control');
    const emoji = create('div', 'uddeim-quick-emoji');
    const status = create('div', 'uddeim-quick-status');
    const buttons = create('div', 'uddeim-quick-buttons');
    const quote = create('input', '');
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

    status.setAttribute('role', 'status');
    quote.type = 'hidden';
    quote.name = 'quote';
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
        // The boxes in the short form are also for the normal form.
        if (link.dataset.uddeimQuickAbout) {
          const address = new URL(link.href);
          address.searchParams.set('about', about.reference());
          form.action = address.href;
        }

        quote.value = about.quote();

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
            about: about.reference(),
            quote: about.quote(),
          }),
        });
        const result = await response.json();

        if (result.success) {
          forms.delete(link);
          [note, label, text, about.element, emoji, send, full].forEach((element) => element.remove());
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
    form.append(title, note, about.element, label, text, emoji, status, buttons, quote);
    addEmojiPicker(emoji, options);

    return { form, title, text, showQuote: about.showQuote };
  };

  const showInWindow = (link, options) => {
    const dialog = create('dialog', 'uddeim-quick');
    const { form, title, showQuote } = createForm(link, options, () => dialog.close());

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

    const open = () => {
      showQuote();
      dialog.showModal();
    };

    return open;
  };

  const showInPage = (link, options) => {
    const container = create('div', 'uddeim-quick');
    const { form, text, showQuote } = createForm(link, options, () => {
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
      showQuote();
      text.focus();
    };
  };

  /**
   * The text that the user selected in the item of this link, for example in the forum post above it.
   * An extension names the element with this text in data-uddeim-quick-quote, a CSS selector.
   */
  const readSelection = (link) => {
    const { uddeimQuickPlace: place, uddeimQuickQuote: source } = link.dataset;
    const selection = document.getSelection();

    if (!source || !selection || selection.isCollapsed || !selection.rangeCount) {
      return '';
    }

    const range = selection.getRangeAt(0);
    const item = [...((place && link.closest(place)) || document).querySelectorAll(source)].find((element) => range.intersectsNode(element));

    if (!item) {
      return '';
    }

    // A selection easily runs on into the next element. Only the part in the item counts.
    if (!item.contains(range.commonAncestorContainer)) {
      const part = document.createRange();
      part.selectNodeContents(item);

      if (range.compareBoundaryPoints(Range.START_TO_START, part) > 0) {
        part.setStart(range.startContainer, range.startOffset);
      }

      if (range.compareBoundaryPoints(Range.END_TO_END, part) < 0) {
        part.setEnd(range.endContainer, range.endOffset);
      }

      selection.removeAllRanges();
      selection.addRange(part);
    }

    return selection.toString().split('\n').map((line) => line.trim()).filter(Boolean).join('\n');
  };

  // Pressing the mouse button removes the selection, so read it before that. A key does not, and only gives a click.
  // The text stays on the link, also for a script that opens another window, such as uddeIM Chat.
  let pressed = null;

  ['pointerdown', 'click'].forEach((type) => window.addEventListener(type, (event) => {
    const link = event.target instanceof Element ? event.target.closest('a[data-uddeim-quick-quote]') : null;

    if (link && !(type === 'click' && pressed === link)) {
      link.dataset.uddeimQuickSelected = readSelection(link);
    }

    pressed = type === 'pointerdown' ? link : null;
  }, true));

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
