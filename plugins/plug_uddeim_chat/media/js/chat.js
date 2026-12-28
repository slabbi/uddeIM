/**
 * uddeIM - GNU/GPLv3, see LICENSES folder.
 *
 * A chat window with the private messages of uddeIM. The server decides what the user may read and write;
 * this script only shows it. The window stays as it is when the user goes to another page of the site.
 */
((document, Joomla) => {
  'use strict';

  const options = Joomla.getOptions('plg_system_uddeim_chat');

  if (!options) {
    return;
  }

  const text = options.text;
  const base = (Joomla.getOptions('system.paths') || {}).root || '';
  const storageKey = `uddeim.chat.${base}.${options.user}`;
  const language = document.documentElement.lang || undefined;
  const fill = (sentence, value) => sentence.replace('%s', () => value);

  // open, partner (0 = the list), finding (looking for somebody to write to), name, drafts (partner => text), waiting (messages that the server did not take yet)
  const state = { open: false, partner: 0, finding: false, name: '', drafts: {}, waiting: [] };
  let unread = options.unread;
  let lastCheck = Date.now();
  let lastActivity = Date.now();
  let ended = false;
  let busy = false;
  let sending = false;
  let view = 0; // changes when the user opens something else, so that a late answer is ignored
  let timer;
  let shown = new Map(); // id => element
  let loaded = 0; // number of messages that the server went through, for "older messages"
  let day = '';

  try {
    Object.assign(state, JSON.parse(sessionStorage.getItem(storageKey)) || {});
  } catch (e) {
    // Without storage, the window is closed on the next page.
  }

  const store = () => {
    try {
      // A message that is on its way is not stored, otherwise the next page could send it twice.
      sessionStorage.setItem(storageKey, JSON.stringify({ ...state, waiting: state.waiting.filter((item) => !item.busy) }));
    } catch (e) {
      // See above.
    }
  };

  const element = (tag, className, content = '') => {
    const node = document.createElement(tag);
    node.className = className;
    node.textContent = content;

    return node;
  };

  const icon = (path) => {
    const holder = element('span', 'uddeim-chat-icon');
    holder.setAttribute('aria-hidden', 'true');
    holder.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="${path}"/></svg>`;

    return holder;
  };

  const iconButton = (className, label, path) => {
    const node = element('button', className);
    node.type = 'button';
    node.title = label;
    node.setAttribute('aria-label', label);
    node.append(icon(path));

    return node;
  };

  const link = (address, label) => {
    const node = element('a', '', label);
    node.href = address;

    return node;
  };

  // ------------------------------------------------------------------ the parts of the window
  const root = element('div', `uddeim-chat uddeim-chat-${options.position}`);
  const launcher = iconButton('uddeim-chat-launcher', text.OPEN, 'M21 12a8 8 0 0 1-8 8H4l2-3.5A8 8 0 1 1 21 12Z');
  const badge = element('span', 'uddeim-chat-badge');
  const panel = element('section', 'uddeim-chat-panel');
  const header = element('header', 'uddeim-chat-header');
  const back = iconButton('uddeim-chat-back', text.BACK, 'M15 5l-7 7 7 7');
  const title = element('h2', 'uddeim-chat-title');
  const close = iconButton('uddeim-chat-close', text.CLOSE, 'M6 6l12 12M18 6L6 18');
  const body = element('div', 'uddeim-chat-body');
  const status = element('div', 'uddeim-chat-status');
  const footer = element('footer', 'uddeim-chat-footer');
  const form = element('form', 'uddeim-chat-form');
  const input = element('textarea', 'uddeim-chat-input');
  const send = iconButton('uddeim-chat-send', text.SEND, 'M4 12l16-8-6 16-3-7-7-1Z');
  const log = element('div', 'uddeim-chat-log');
  const older = element('button', 'uddeim-chat-older', text.OLDER);

  title.id = 'uddeim-chat-title';
  panel.id = 'uddeim-chat-panel';
  panel.setAttribute('role', 'dialog');
  panel.setAttribute('aria-labelledby', title.id);
  panel.hidden = true;
  launcher.setAttribute('aria-controls', panel.id);
  badge.setAttribute('aria-hidden', 'true');
  status.setAttribute('role', 'status');
  log.setAttribute('role', 'log');
  body.tabIndex = -1;
  older.type = 'button';
  send.type = 'submit';
  input.rows = 1;
  input.placeholder = text.PLACEHOLDER;

  if (options.maxlength > 0) {
    input.maxLength = options.maxlength;
  }

  launcher.append(badge);
  form.append(input, send);
  header.append(back, title, close);
  panel.append(header, body, status, form, footer);
  root.append(panel, launcher);

  const newButton = element('button', 'uddeim-chat-new', text.NEW);
  const inboxLink = link(options.inbox, text.ALL);
  const formLink = link(options.compose, text.FULLFORM);
  const finder = element('div', 'uddeim-chat-finder');
  const findLabel = element('label', '', options.suggest ? text.FIND : text.FIND_EXACT);
  const findInput = element('input', 'uddeim-chat-find');
  const found = element('div', 'uddeim-chat-found');

  newButton.type = 'button';
  findInput.type = 'text';
  findInput.id = 'uddeim-chat-find';
  findInput.autocomplete = 'off';
  findLabel.htmlFor = findInput.id;
  found.setAttribute('role', 'status');
  finder.append(findLabel, findInput, found);
  footer.append(newButton, inboxLink, formLink);

  const showStatus = (message, address = '') => {
    status.textContent = message;

    if (message && address) {
      status.append(' ', link(address, text.FULLFORM));
    }
  };

  const showUnread = (count) => {
    const label = count ? fill(text.OPEN_UNREAD, count) : text.OPEN;

    unread = count;
    badge.textContent = count > 99 ? '99+' : count;
    badge.hidden = !count;
    launcher.title = label;
    launcher.setAttribute('aria-label', label);
  };

  const formatDate = (seconds) => {
    const date = new Date(seconds * 1000);
    const today = date.toDateString() === new Date().toDateString();

    return new Intl.DateTimeFormat(language, today ? { timeStyle: 'short' } : { day: 'numeric', month: 'short' }).format(date);
  };

  // ------------------------------------------------------------------ requests
  const isSeen = () => state.open && !document.hidden;

  /** The answer of the server, or null if there is none. */
  const ask = async (action, data = {}) => {
    const response = await fetch(options.url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'X-CSRF-Token': Joomla.getOptions('csrf.token', ''), Accept: 'application/json' },
      body: new URLSearchParams({ action, ...data }),
    });
    const answer = response.ok ? (await response.json()).data : null;

    if (answer?.end) {
      ended = true;
      clearInterval(timer);
      input.disabled = true;
      send.disabled = true;
      showStatus(text.EXPIRED);

      return null;
    }

    if (answer && 'unread' in answer) {
      showUnread(answer.unread);
    }

    return answer && !answer.error ? answer : null;
  };

  // ------------------------------------------------------------------ the list of conversations
  const showList = (conversations) => {
    const list = element('ul', 'uddeim-chat-list');

    conversations.forEach((item) => {
      const row = element('li', '');
      const open = element('button', 'uddeim-chat-row');
      const top = element('span', 'uddeim-chat-row-top');
      const bottom = element('span', 'uddeim-chat-row-bottom');

      open.type = 'button';
      open.dataset.partner = item.partner;
      top.append(element('span', 'uddeim-chat-row-name', item.name), element('span', 'uddeim-chat-row-date', formatDate(item.date)));
      bottom.append(element('span', 'uddeim-chat-row-text', (item.mine ? `${text.YOU} ` : '') + item.text));

      if (item.unread) {
        const number = element('span', 'uddeim-chat-row-unread', item.unread);
        const spoken = element('span', 'visually-hidden', fill(text.UNREAD, item.unread));
        number.setAttribute('aria-hidden', 'true');
        open.classList.add('is-unread');
        bottom.append(number, spoken);
      }

      open.append(top, bottom);
      open.addEventListener('click', () => openConversation(item.partner, item.name));
      row.append(open);
      list.append(row);
    });

    // Keep the keyboard focus on the same conversation.
    const focused = document.activeElement?.dataset?.partner;
    body.replaceChildren(conversations.length ? list : element('p', 'uddeim-chat-empty', text.EMPTY));

    if (focused) {
      body.querySelector(`[data-partner="${focused}"]`)?.focus();
    }
  };

  // ------------------------------------------------------------------ a new conversation
  let findTimer;
  let findCount = 0; // a late answer must not replace a newer one

  const find = async () => {
    const term = findInput.value.trim();

    findCount += 1;

    const current = findCount;

    if (!term) {
      found.replaceChildren();

      return;
    }

    let people = null;

    try {
      people = (await ask('find', { term }))?.people;
    } catch (e) {
      // See below.
    }

    if (current !== findCount) {
      return;
    }

    if (!people || !people.length) {
      found.replaceChildren(element('p', 'uddeim-chat-empty', people ? text.NOBODY : text.FAILED));

      return;
    }

    const list = element('ul', 'uddeim-chat-list');

    people.forEach((person) => {
      const row = element('li', '');
      const open = element('button', 'uddeim-chat-row uddeim-chat-row-name', person.name);
      open.type = 'button';
      open.addEventListener('click', () => openConversation(person.id, person.name));
      row.append(open);
      list.append(row);
    });
    found.replaceChildren(list);
  };

  findInput.addEventListener('input', () => {
    clearTimeout(findTimer);
    findTimer = setTimeout(find, 300);
  });
  findInput.addEventListener('keydown', async (event) => {
    if (event.key === 'Enter') {
      // Enter takes the only result.
      event.preventDefault();
      clearTimeout(findTimer);
      await find();

      const rows = found.querySelectorAll('button');

      if (rows.length === 1) {
        rows[0].click();
      }
    }
  });

  // ------------------------------------------------------------------ one conversation
  const createBubble = (message) => {
    const bubble = element('div', `uddeim-chat-message ${message.mine ? 'is-mine' : 'is-other'}`);
    const content = element('div', 'uddeim-chat-text');

    if (message.locked) {
      content.append(link(message.url, text.LOCKED));
    } else {
      content.innerHTML = message.html; // safe HTML, made by uddeIM
    }

    if (message.quote) {
      const quote = element('details', 'uddeim-chat-quote');
      const earlier = element('div', '');
      earlier.innerHTML = message.quote;
      quote.append(element('summary', '', text.QUOTE), earlier);
      content.append(quote);
    }

    if (message.files) {
      const files = element('p', 'uddeim-chat-files');
      files.append(link(message.url, fill(text.ATTACHMENTS, message.files)));
      content.append(files);
    }

    bubble.append(content, element('div', 'uddeim-chat-info'));

    return bubble;
  };

  const updateInfo = (bubble, message) => {
    const time = new Intl.DateTimeFormat(language, { timeStyle: 'short' }).format(new Date(message.date * 1000));
    const extra = message.held ? text.HELD : (message.mine && message.read && text.READ) || '';
    const info = extra ? `${time} · ${extra}` : time;
    const node = bubble.querySelector('.uddeim-chat-info');

    if (node.textContent !== info) {
      node.textContent = info;
    }
  };

  /** A line with the date above the first message of each day. */
  const addDays = () => {
    day = '';
    log.querySelectorAll('.uddeim-chat-day').forEach((node) => node.remove());
    [...log.querySelectorAll('[data-date]')].forEach((bubble) => {
      const date = new Date(bubble.dataset.date * 1000);

      if (date.toDateString() !== day) {
        day = date.toDateString();
        bubble.before(element('div', 'uddeim-chat-day', new Intl.DateTimeFormat(language, { dateStyle: 'full' }).format(date)));
      }
    });
  };

  let atEnd = true;
  const scrollToEnd = () => { body.scrollTop = body.scrollHeight; };

  body.addEventListener('scroll', () => { atEnd = body.scrollHeight - body.scrollTop - body.clientHeight < 60; });
  // The newest message stays in view when the field for the text grows.
  new ResizeObserver(() => log.isConnected && atEnd && scrollToEnd()).observe(body);

  const showWaiting = () => {
    log.querySelectorAll('.is-waiting').forEach((node) => node.remove());
    state.waiting.filter((item) => item.partner === state.partner).forEach((item) => {
      const bubble = element('div', 'uddeim-chat-message is-mine is-waiting');
      bubble.append(element('div', 'uddeim-chat-text', item.message), element('div', 'uddeim-chat-info', item.busy ? text.SENDING : text.WAITING));
      log.append(bubble);
    });
  };

  const showMessages = (messages) => {
    const follow = !shown.size || atEnd;
    let added = false;

    messages.forEach((message) => {
      let bubble = shown.get(message.id);

      if (!bubble) {
        bubble = createBubble(message);
        bubble.dataset.id = message.id;
        bubble.dataset.date = message.date;
        // The order of the server, also for older messages that come later.
        const next = [...log.querySelectorAll('[data-id]')].find((node) => Number(node.dataset.date) > message.date
          || (Number(node.dataset.date) === message.date && Number(node.dataset.id) > message.id));

        if (next) {
          next.before(bubble);
        } else {
          log.append(bubble);
        }

        shown.set(message.id, bubble);
        added = true;
      }

      updateInfo(bubble, message);
    });

    if (added) {
      addDays();
      showWaiting();
    }

    if (added && follow) {
      scrollToEnd();
    }
  };

  const loadConversation = async () => {
    const current = view;
    const answer = await ask('show', { partner: state.partner, start: 0, read: isSeen() ? 1 : 0 });

    if (!answer || current !== view) {
      return;
    }

    if (!log.isConnected) {
      body.replaceChildren(older, log);
      older.hidden = !answer.more;
      loaded = answer.start;
    }

    state.name = answer.name || state.name;
    title.textContent = state.name;
    input.setAttribute('aria-label', fill(text.WRITE, state.name));
    form.hidden = Boolean(answer.closed);

    if (answer.closed) {
      showStatus(answer.closed, answer.compose);
    }

    showMessages(answer.messages);
  };

  const loadOlder = async () => {
    const current = view;

    older.disabled = true;

    try {
      const answer = await ask('show', { partner: state.partner, start: loaded, read: isSeen() ? 1 : 0 });

      if (answer && current === view) {
        const height = body.scrollHeight - body.scrollTop;

        loaded = answer.start;
        older.hidden = !answer.more;
        showMessages(answer.messages);
        body.scrollTop = body.scrollHeight - height;
      }
    } catch (e) {
      // The button is still there.
    }

    older.disabled = false;
  };

  // ------------------------------------------------------------------ writing
  const fitInput = () => {
    input.style.height = 'auto';
    input.style.height = `${input.scrollHeight + 2}px`;
  };

  /** Sends the waiting messages one by one. uddeIM can ask for a pause between two messages. */
  const sendWaiting = async () => {
    if (sending || ended || !state.waiting.length) {
      return;
    }

    sending = true;

    const item = state.waiting[0];
    let refused = '';
    let pause = 0;

    item.busy = true;
    store();
    showWaiting();

    try {
      const answer = await ask('send', { partner: item.partner, message: item.message });

      if (answer?.wait) {
        pause = answer.wait * 1000;
      } else if (!answer?.sent) {
        refused = answer?.refused || text.ERROR;
      }
    } catch (e) {
      refused = text.ERROR;
    }

    item.busy = false;

    if (refused) {
      // The texts go back to the field, so nothing is lost and nothing is sent without the user.
      const texts = state.waiting.filter((other) => other.partner === item.partner).map((other) => other.message);
      state.waiting = state.waiting.filter((other) => other.partner !== item.partner);
      state.drafts[item.partner] = [...texts, state.drafts[item.partner]].filter(Boolean).join('\n');

      if (state.partner === item.partner) {
        input.value = state.drafts[item.partner];
        fitInput();

        if (!ended) {
          showStatus(refused);
        }
      }
    } else if (!pause) {
      state.waiting.shift();

      if (state.open && state.partner === item.partner) {
        const current = view;
        const before = shown.size;

        await loadConversation().catch(() => {});

        // uddeIM can say "sent" for a message that is not in the conversation. The user sees the same as always.
        if (current === view && shown.size === before) {
          const bubble = element('div', 'uddeim-chat-message is-mine');
          bubble.dataset.date = Math.floor(Date.now() / 1000);
          bubble.dataset.id = 0;
          bubble.append(element('div', 'uddeim-chat-text', item.message), element('div', 'uddeim-chat-info'));
          updateInfo(bubble, { date: bubble.dataset.date, mine: true });
          log.append(bubble);
          addDays();
          scrollToEnd();
        }
      }
    }

    sending = false;
    store();
    showWaiting();

    if (state.waiting.length) {
      setTimeout(sendWaiting, pause);
    }
  };

  const submit = (event) => {
    event.preventDefault();

    const message = input.value.trim();

    if (!message || ended || !state.partner) {
      return;
    }

    input.value = '';
    delete state.drafts[state.partner];
    fitInput();
    showStatus('');
    state.waiting.push({ partner: state.partner, message });
    store();
    showWaiting();
    scrollToEnd();
    sendWaiting();
  };

  // ------------------------------------------------------------------ opening and closing
  const refresh = async () => {
    if (busy || ended) {
      return;
    }

    const current = view;

    busy = true;
    lastCheck = Date.now();

    try {
      if (!state.open || state.finding) {
        await ask('count');
      } else if (state.partner) {
        await loadConversation();
      } else {
        const answer = await ask('list');

        if (answer && current === view) {
          showList(answer.conversations);
        }
      }
    } catch (e) {
      // No connection or no usable answer: try again next time.
    }

    busy = false;

    // The user opened something else in the meantime.
    if (current !== view) {
      refresh();
    }
  };

  const render = (focus) => {
    view += 1;
    shown = new Map();
    log.replaceChildren();
    log.remove();
    panel.hidden = !state.open;
    root.classList.toggle('is-open', state.open);
    launcher.setAttribute('aria-expanded', String(state.open));
    showStatus(ended ? text.EXPIRED : '');
    store();

    if (!state.open) {
      return;
    }

    const { finding } = state;
    const single = !finding && state.partner > 0;
    back.hidden = !single && !finding;
    form.hidden = !single;
    footer.hidden = single;
    newButton.hidden = finding;
    inboxLink.hidden = finding;
    formLink.hidden = !finding;
    title.textContent = (single && state.name) || (finding && text.NEW) || text.TITLE;
    body.replaceChildren(finding ? finder : element('p', 'uddeim-chat-empty', text.LOADING));

    if (single) {
      input.value = state.drafts[state.partner] || '';
      fitInput();
    }

    if (focus) {
      ((finding && findInput) || (single && !input.disabled && input) || body).focus();
    }

    refresh();
  };

  function openConversation(partner, name) {
    state.partner = partner;
    state.name = name;
    state.finding = false;
    render(true);
  }

  launcher.addEventListener('click', () => {
    state.open = !state.open;
    render(true);
  });
  close.addEventListener('click', () => {
    state.open = false;
    render(false);
    launcher.focus();
  });
  back.addEventListener('click', () => {
    state.partner = 0;
    state.finding = false;
    render(true);
  });
  newButton.addEventListener('click', () => {
    state.finding = true;
    findInput.value = '';
    found.replaceChildren();
    render(true);
  });
  panel.addEventListener('keydown', (event) => event.key === 'Escape' && close.click());
  older.addEventListener('click', loadOlder);
  form.addEventListener('submit', submit);
  input.addEventListener('input', () => {
    state.drafts[state.partner] = input.value;
    fitInput();
    store();
  });
  input.addEventListener('keydown', (event) => {
    // Enter sends, Shift+Enter is a new line. On a touch screen Enter is always a new line, as in other apps.
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing && !window.matchMedia('(pointer: coarse)').matches) {
      event.preventDefault();
      form.requestSubmit();
    }
  });

  const check = () => {
    // Every request keeps the user logged in, so there are none while nobody uses the page.
    const idle = Date.now() - lastActivity > options.idle * 1000;

    if (!document.hidden && !idle && Date.now() - lastCheck >= (state.open ? options.open : options.closed) * 1000) {
      refresh();
    }
  };

  const start = () => {
    document.body.append(root);
    showUnread(unread);
    render(false);
    sendWaiting();
    ['pointerdown', 'pointermove', 'keydown', 'scroll', 'focus'].forEach((name) => {
      window.addEventListener(name, () => { lastActivity = Date.now(); }, { passive: true, capture: true });
    });
    document.addEventListener('visibilitychange', check);
    timer = setInterval(check, 1000);
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})(document, Joomla);
