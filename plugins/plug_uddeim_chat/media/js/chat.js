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
  const newId = () => `${Date.now().toString(36)}-${Math.random().toString(36).slice(2)}`;
  const fill = (sentence, value) => sentence.replace('%s', () => value);

  const maxTries = 4;
  const retryAfter = 3000;
  const page = 20; // conversations
  const claimTime = 30000; // longer than a request takes
  const releaseTime = 3000; // for the next page in the same tab, before another tab goes on
  const oldAfter = 600000; // a message that should have been sent this long ago is not sent without the user
  const keepClaims = 86400000; // a copy of a message that was sent can come back until then
  const activeTime = 120000; // after this time without a sign of the user, the server sends e-mails again
  const lively = 60000; // after this time without news, the open window asks less often

  // about: what the next message is about, from a link of another extension (partner, reference, title)
  // open, partner (0 = the list), finding (looking for somebody to write to), name, drafts (partner => text), waiting (messages that the server did not take yet), tab (the page that saved this)
  const state = { open: false, partner: 0, finding: false, name: '', drafts: {}, about: null, waiting: [], tab: '' };
  let unread = options.unread;
  let lastCheck = Date.now();
  let lastActivity = Date.now();
  let lastSign = Date.now(); // of the user, without scrolling, because a new message scrolls too
  let ended = false;
  let busy = false;
  let sending = false;
  let sendTimer;
  let view = 0; // changes when the user opens something else, so that a late answer is ignored
  let lastAnswer = 0;
  let known = ''; // mark of the last answer in this view, so that the server does not send the same again
  let timer;
  let shown = new Map(); // id => element
  let loaded = 0; // number of messages that the server went through, for "older messages"
  let day = '';
  let lastId = options.last; // the newest message that this page knows
  let lastNews = Date.now();
  let conversationLimit = page;
  let closed = ''; // why the user cannot write in this conversation

  try {
    Object.assign(state, JSON.parse(sessionStorage.getItem(storageKey)) || {});
  } catch (e) {
    // Without storage, the window is closed on the next page.
  }

  const store = () => {
    try {
      // The next page can send a message again that is on its way now: the server knows if it has the message already.
      sessionStorage.setItem(storageKey, JSON.stringify(state));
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
  root.classList.toggle('uddeim-chat-mailbox', options.mailbox);
  const launcher = iconButton('uddeim-chat-launcher', text.OPEN, 'M21 12a8 8 0 0 1-8 8H4l2-3.5A8 8 0 1 1 21 12Z');
  const badge = element('span', 'uddeim-chat-badge');
  const panel = element('section', 'uddeim-chat-panel');
  const header = element('header', 'uddeim-chat-header');
  const back = iconButton('uddeim-chat-back', text.BACK, 'M15 5l-7 7 7 7');
  const face = element('span', 'uddeim-chat-face');
  const title = element('h2', 'uddeim-chat-title');
  const close = iconButton('uddeim-chat-close', text.CLOSE, 'M6 6l12 12M18 6L6 18');
  const renew = iconButton('uddeim-chat-renew', text.REFRESH, 'M20 12a8 8 0 1 1-2.5-5.8M20 3v5h-5');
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
  header.append(back, face, title, renew, close);
  renew.hidden = !options.refresh;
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

  // A link of another extension can say what the message is about, see onUddeimGetReference in DEVELOPER/API.md.
  const about = element('div', 'uddeim-chat-about');
  const aboutText = element('span', '');
  const aboutRemove = iconButton('', text.ABOUT_REMOVE, 'M6 6l12 12M18 6L6 18');

  about.append(aboutText, aboutRemove);
  form.before(about);

  const showAbout = () => {
    about.hidden = !state.about || state.about.partner !== state.partner || state.finding || form.hidden;
    aboutText.textContent = about.hidden ? '' : fill(text.ABOUT, state.about.title);
  };

  /** The picture of a user, or the initials. The name is beside it, so a screen reader skips this. */
  const createAvatar = (id, name, picture) => {
    const words = name.split(/[\s._-]+/).filter(Boolean);
    const initials = [words[0], words.length > 1 ? words[words.length - 1] : ''].map((word) => [...(word || '')][0] || '').join('');
    const avatar = element('span', `uddeim-chat-avatar uddeim-chat-colour${id % 5}`, initials.toUpperCase());

    avatar.setAttribute('aria-hidden', 'true');

    if (picture) {
      const image = element('img', '');
      image.alt = '';
      image.addEventListener('error', () => image.remove());
      image.loading = 'lazy';
      image.src = picture;
      avatar.append(image);
    }

    return avatar;
  };

  /** The picture with a dot if the user is online. */
  const createPerson = (id, name, picture, online) => {
    const person = element('span', 'uddeim-chat-person');
    person.append(createAvatar(id, name, picture));

    if (online) {
      const dot = element('span', 'uddeim-chat-online');
      dot.title = text.ONLINE;
      dot.append(element('span', 'visually-hidden', text.ONLINE));
      person.append(dot);
    }

    return person;
  };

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

  const request = (action, data, keepalive = false) => fetch(options.url, {
    method: 'POST',
    credentials: 'same-origin',
    keepalive,
    headers: { 'X-CSRF-Token': Joomla.getOptions('csrf.token', ''), Accept: 'application/json' },
    body: new URLSearchParams({ action, ...data }),
  });

  /** The conversation that the server knows as open: it sends no e-mail about messages there. */
  let watched = 0;

  const leave = () => {
    if (watched) {
      request('leave', { partner: watched }, true).catch(() => {});
      watched = 0;
    }
  };

  /** The answer of the server, or null if there is none. */
  const ask = async (action, data = {}) => {
    const response = await request(action, data);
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
      lastAnswer = Date.now();
      showUnread(answer.unread);
    }

    return answer && !answer.error ? answer : null;
  };

  // ------------------------------------------------------------------ the list of conversations
  const moreButton = element('button', 'uddeim-chat-older', text.MORE);
  moreButton.type = 'button';

  const showList = (conversations, more) => {
    const list = element('ul', 'uddeim-chat-list');

    conversations.forEach((item) => {
      const row = element('li', '');
      const open = element('button', 'uddeim-chat-row');
      const lines = element('span', 'uddeim-chat-row-lines');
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

      lines.append(top, bottom);
      open.append(createPerson(item.partner, item.name, item.picture, item.online), lines);
      open.addEventListener('click', () => openConversation(item.partner, item.name));
      row.append(open);
      list.append(row);
    });

    // Keep the keyboard focus on the same conversation.
    const focused = document.activeElement?.dataset?.partner;
    body.replaceChildren(conversations.length ? list : element('p', 'uddeim-chat-empty', text.EMPTY));

    if (more) {
      const hadFocus = document.activeElement === moreButton;
      body.append(moreButton);

      if (hadFocus) {
        moreButton.focus();
      }
    }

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

    if (!term && !options.online) {
      found.replaceChildren();

      return;
    }

    let people = null;
    let more = false;

    try {
      const answer = await ask(term ? 'find' : 'online', term ? { term } : { page: options.page });
      people = answer?.people;
      more = !term && Boolean(answer?.more);
    } catch (e) {
      // See below.
    }

    if (current !== findCount) {
      return;
    }

    if (!term && !people?.length) {
      found.replaceChildren();

      return;
    }

    if (!people || !people.length) {
      found.replaceChildren(element('p', 'uddeim-chat-empty', people ? text.NOBODY : text.FAILED));

      return;
    }

    const createRow = (person) => {
      const row = element('li', '');
      const open = element('button', 'uddeim-chat-row');
      open.type = 'button';
      open.append(createPerson(person.id, person.name, person.picture, person.online), element('span', 'uddeim-chat-row-name', person.name));
      open.addEventListener('click', () => openConversation(person.id, person.name));
      row.append(open);

      return row;
    };

    const createGroup = (title, persons) => {
      const list = element('ul', 'uddeim-chat-list');
      list.append(...persons.map(createRow));

      return persons.length ? [...(title ? [element('h3', 'uddeim-chat-found-title', title)] : []), list] : [];
    };

    found.replaceChildren(...(term ? createGroup('', people) : [
      ...createGroup(options.page.startsWith('topic') ? text.ONLINE_TOPIC : text.ONLINE_EVENT, people.filter((person) => person.here)),
      ...createGroup(text.ONLINE_NOW, people.filter((person) => !person.here)),
      ...(more ? [element('p', 'uddeim-chat-found-more', options.suggest ? text.ONLINE_MORE : text.ONLINE_MORE_EXACT)] : []),
    ]));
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

      if (rows.length === 1 && findInput.value.trim()) {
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
        lastId = Math.max(lastId, message.id);
      }

      updateInfo(bubble, message);
    });

    if (added) {
      lastNews = Date.now();
      addDays();
      showWaiting();
    }

    if (added && follow) {
      scrollToEnd();
    }
  };

  const loadConversation = async () => {
    const current = view;
    const isActive = isSeen() && Date.now() - lastSign < activeTime;

    watched = isActive ? state.partner : 0;

    const answer = await ask('show', { partner: state.partner, start: 0, read: isSeen() ? 1 : 0, active: isActive ? 1 : 0, known });

    if (!answer || current !== view || answer.same) {
      return;
    }

    known = answer.mark;

    if (!log.isConnected) {
      body.replaceChildren(older, log);
      older.hidden = !answer.more;
      loaded = answer.start;
    }

    // Only when something changes, so that the picture is not loaded at every check.
    if (!face.hasChildNodes() || face.dataset.online !== String(answer.online)) {
      face.dataset.online = String(answer.online);
      face.replaceChildren(createPerson(state.partner, answer.name || state.name, answer.picture, answer.online));
    }

    state.name = answer.name || state.name;
    title.textContent = state.name;
    input.setAttribute('aria-label', fill(text.WRITE, state.name));
    form.hidden = Boolean(answer.closed);
    showAbout();

    if (answer.closed !== closed) {
      closed = answer.closed;
      showStatus(closed, answer.compose);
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

  // The waiting messages are also in localStorage, because sessionStorage is gone when the user closes the tab. So all tabs
  // of this user know them, and agree there who sends a message: id => { by, until, after, released }.
  // "by" is empty if nobody has to send it any more, "after" is there if somebody tried, see sendWaiting().
  const claimsKey = `${storageKey}.claims`;
  const waitingKey = `${storageKey}.waiting`;
  const self = newId();
  const written = new Set(); // the messages that the user wrote on this page

  const readShared = (key) => {
    try {
      return JSON.parse(localStorage.getItem(key)) || {};
    } catch (e) {
      return {};
    }
  };

  const writeShared = (key, value) => {
    try {
      if (Object.keys(value).length) {
        localStorage.setItem(key, JSON.stringify(value));
      } else {
        localStorage.removeItem(key);
      }
    } catch (e) {
      // Without storage, every tab sends what it has.
    }
  };

  const readClaims = () => Object.fromEntries(Object.entries(readShared(claimsKey)).filter(([, { until }]) => until > Date.now() - keepClaims));
  const isTaken = (claimed) => Boolean(claimed && claimed.by !== self && (!claimed.by || claimed.until > Date.now()));

  /** Keeps the messages for this tab. If the tab disappears, another tab or the next page goes on after this time. */
  const claim = (time, released = false) => {
    const claims = readClaims();
    const mine = state.waiting.filter(({ id }) => !isTaken(claims[id]));

    if (!mine.length) {
      return;
    }

    mine.forEach(({ id, after }) => { claims[id] = { by: self, until: Date.now() + time, after, released }; });
    // First the claim, so that no tab finds a message that nobody has.
    writeShared(claimsKey, claims);
    writeShared(waitingKey, { ...readShared(waitingKey), ...Object.fromEntries(mine.map((item) => [item.id, item])) });
  };

  /** No tab may send these messages any more. */
  const settle = (items) => {
    const claims = readClaims();
    const waiting = readShared(waitingKey);

    items.forEach(({ id }) => {
      claims[id] = { by: '', until: Date.now() };
      delete waiting[id];
    });
    writeShared(claimsKey, claims);
    writeShared(waitingKey, waiting);
  };

  /** Takes over the messages of other tabs, and removes those that another tab has sent or has given back to the user. */
  const syncWaiting = () => {
    const claims = readClaims();
    const isOpen = ({ id }) => claims[id]?.by !== '';
    const left = state.waiting.filter(isOpen);
    const added = Object.values(readShared(waitingKey)).filter((item) => isOpen(item) && !left.some(({ id }) => id === item.id))
      .map((item) => ({ ...item, busy: false, tries: item.tries ? 1 : 0 }));
    const isGone = left.length !== state.waiting.length;

    if (isGone || added.length) {
      state.waiting = [...left, ...added].sort((one, two) => one.at - two.at);
      store();
      showWaiting();
    }

    if (isGone) {
      refresh();
    }
  };

  /** Gives the user the text back, in the conversation where it belongs. */
  const showReturned = (item, message) => {
    if (ended) {
      return;
    }

    if (!state.open || (!state.partner && !state.finding)) {
      Object.assign(state, { open: true, partner: item.partner, name: item.name || '', finding: false });
      render(false);
    }

    showStatus(state.partner === item.partner && !state.finding ? message : fill(text.RETURNED, item.name || ''));
  };

  /** Sends the waiting messages one by one. uddeIM can ask for a pause between two messages. */
  const sendWaiting = async () => {
    if (sending || ended) {
      return;
    }

    syncWaiting();

    if (!state.waiting.length) {
      return;
    }

    const item = state.waiting[0];
    const claimed = readClaims()[item.id];

    if (isTaken(claimed)) {
      clearTimeout(sendTimer);
      sendTimer = setTimeout(sendWaiting, claimed.until - Date.now() + 100);

      return;
    }

    sending = true;

    // Another page or tab can have sent a message that it had before, or can do so right now. So the server has to look.
    const isInherited = !written.has(item.id) || Boolean(claimed && claimed.by !== self);
    const again = Boolean(item.tries) || isInherited;
    const old = Date.now() - item.due > oldAfter;
    let refused = '';
    let pause = 0;
    let held = false;

    item.busy = true;
    item.tries = (item.tries || 0) + 1;

    if (isInherited) {
      // Not the newest message of this page, that can be the same message from another tab.
      const { base, after } = { ...item, ...readShared(waitingKey)[item.id] };
      item.after = claimed?.after ?? after ?? base ?? lastId;
    } else {
      item.after ??= Math.max(lastId, item.base);
    }

    claim(claimTime);
    store();
    showWaiting();

    try {
      const answer = await ask('send', {
        partner: item.partner, message: item.message, about: item.about || '', after: item.after, again: again ? 1 : 0, old: old ? 1 : 0,
      });

      if (answer?.wait) {
        // The server refused it for now, so the next time is the first try.
        pause = answer.wait * 1000;
        item.tries = 0;
        state.waiting.forEach((waiting) => { waiting.due = Date.now() + pause; });
      } else if (answer?.sent) {
        lastId = Math.max(lastId, answer.id || 0);
        // The same text can wait another time, that is not the message that was sent now.
        state.waiting.forEach((waiting) => { waiting.base = lastId; });
        held = Boolean(answer.held);
      } else if (answer?.refused) {
        refused = answer.refused;
      } else {
        pause = retryAfter;
      }
    } catch (e) {
      pause = retryAfter;
    }

    // No answer: the server may have the message or not. Ask again a few times, then leave it to the user.
    if (ended || item.tries >= maxTries) {
      refused = refused || (pause ? text.ERROR : '');
    }

    item.busy = false;

    if (refused) {
      // The texts go back to the field, so nothing is lost and nothing is sent without the user.
      const returned = state.waiting.filter((waiting) => waiting.partner === item.partner);
      const texts = returned.map((waiting) => waiting.message);

      settle(returned);

      if (item.about && !state.about) {
        state.about = { partner: item.partner, reference: item.about, title: item.aboutTitle };
      }

      state.waiting = state.waiting.filter((waiting) => waiting.partner !== item.partner);
      state.drafts[item.partner] = [...texts, state.drafts[item.partner]].filter(Boolean).join('\n');

      if (state.partner === item.partner) {
        input.value = state.drafts[item.partner];
        fitInput();
        showAbout();
      }

      showReturned(item, refused);
    } else if (!pause) {
      settle([item]);
      state.waiting = state.waiting.filter((waiting) => waiting !== item);
      claim(claimTime);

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
          updateInfo(bubble, { date: bubble.dataset.date, mine: true, held });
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
      claim(pause + claimTime);
      clearTimeout(sendTimer);
      sendTimer = setTimeout(sendWaiting, pause);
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
    const id = newId();
    written.add(id);
    state.waiting.push({ id, at: Date.now(), due: Date.now(), base: lastId, partner: state.partner, name: state.name, message, about: about.hidden ? '' : state.about.reference, aboutTitle: about.hidden ? '' : state.about.title });

    if (!about.hidden) {
      state.about = null;
      showAbout();
    }

    claim(claimTime);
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
        const answer = await ask('list', { limit: conversationLimit, known });

        if (answer && current === view && !answer.same) {
          known = answer.mark;
          showList(answer.conversations, answer.more);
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
    known = '';
    closed = '';
    shown = new Map();
    log.replaceChildren();
    log.remove();
    lastNews = Date.now();
    panel.hidden = !state.open;
    root.classList.toggle('is-open', state.open);
    launcher.setAttribute('aria-expanded', String(state.open));
    showStatus(ended ? text.EXPIRED : '');
    store();

    if (!state.open || state.finding || state.partner !== watched) {
      leave();
    }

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
    face.replaceChildren();
    showAbout();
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
    state.open = true;
    state.partner = partner;
    state.name = name;
    state.finding = false;
    render(true);
  }

  /** The user in a link to the form for a new message, or 0. With other data in the link, it is for the form. */
  const findRecipient = (target) => {
    const form = link(options.compose, '');
    const [data, formData] = [target, form].map((item) => new URLSearchParams(item.search));
    const names = ['option', 'task', 'view', 'Itemid', 'lang', 'recip', 'nouserlist'];
    const isForm = target.origin === form.origin && target.pathname === form.pathname
      && ['option', 'task', 'view'].every((name) => data.get(name) === formData.get(name))
      && [...data.keys()].every((name) => names.includes(name));

    return isForm ? Number(data.get('recip')) || 0 : 0;
  };

  // A link with the short form of uddeIM, for example at an article or an event, opens the conversation instead.
  // This is before the script of the short form, which leaves a prevented click alone.
  document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target.closest('a[data-uddeim-quick], a[href]') : null;
    const data = target?.dataset;
    // Community Builder makes its own links, without the short form.
    const partner = Number(data?.uddeimQuick) || (target && options.formlinks && !root.contains(target) ? findRecipient(target) : 0);

    // Leave "open in a new tab" to the browser.
    if (!partner || ended || event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
      return;
    }

    event.preventDefault();
    state.about = data.uddeimQuickAbout
      ? { partner, reference: data.uddeimQuickAbout, title: data.uddeimQuickAboutTitle || '' } : null;
    openConversation(partner, data.uddeimQuickName || '');
  }, true);
  aboutRemove.addEventListener('click', () => {
    state.about = null;
    store();
    showAbout();
    input.focus();
  });
  launcher.addEventListener('click', () => {
    state.open = !state.open;
    render(true);
  });
  renew.addEventListener('click', async () => {
    if (busy || ended) {
      return;
    }

    const started = Date.now();
    renew.classList.add('is-busy');
    await (state.finding ? find() : refresh());
    // Also without news, the user sees that something happened.
    setTimeout(() => renew.classList.remove('is-busy'), 600);

    if (lastAnswer < started) {
      showStatus(text.REFRESH_FAILED);
    } else if (status.textContent === text.REFRESH_FAILED) {
      showStatus('');
    }
  });
  close.addEventListener('click', () => {
    state.open = false;
    render(false);
    launcher.focus();
  });
  moreButton.addEventListener('click', () => {
    conversationLimit += page;
    refresh();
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
    find();
  });
  panel.addEventListener('keydown', (event) => event.key === 'Escape' && close.click());
  older.addEventListener('click', loadOlder);
  form.addEventListener('submit', submit);
  input.addEventListener('input', () => {
    state.drafts[state.partner] = input.value;
    lastNews = Date.now();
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

  /** Seconds between two requests. Most windows are open without a conversation going on. */
  const getInterval = () => {
    if (!options.open) {
      return Infinity;
    }

    if (!state.open) {
      return options.closed;
    }

    const isLively = state.partner && !state.finding && Date.now() - lastNews < lively;

    return isLively ? options.open : Math.min(options.open * 3, options.closed);
  };

  /** The time is only an explanation at the button. It is longer while nothing happens. */
  const explainRenew = () => {
    const label = options.open ? fill(text.REFRESH_AUTO, getInterval()) : text.REFRESH;
    renew.title = label;
    renew.setAttribute('aria-label', label);
  };

  const check = () => {
    // Every request keeps the user logged in, so there are none while nobody uses the page.
    const idle = Date.now() - lastActivity > options.idle * 1000;

    if (!document.hidden && !idle && Date.now() - lastCheck >= getInterval() * 1000) {
      refresh();
    }
  };

  ['pointerenter', 'focus'].forEach((name) => renew.addEventListener(name, explainRenew));

  const start = () => {
    explainRenew();
    document.body.append(root);
    showUnread(unread);
    render(false);

    // The messages of the page before this one in the same tab. A tab that is opened from another one has the same mark.
    const claims = readClaims();
    state.waiting.forEach((item) => {
      Object.assign(item, { busy: false, id: item.id || newId(), at: item.at || Date.now(), due: item.due || Date.now() });

      if (state.tab && claims[item.id]?.released && claims[item.id].by === state.tab) {
        claims[item.id].by = self;
      }
    });
    writeShared(claimsKey, claims);
    state.tab = self;
    claim(claimTime);
    syncWaiting();
    store();
    sendTimer = setTimeout(sendWaiting, state.waiting[0]?.tries ? retryAfter : 0);
    window.addEventListener('storage', (event) => {
      if (event.key !== claimsKey) {
        return;
      }

      const [first] = state.waiting;
      syncWaiting();

      const [next] = state.waiting;

      // A message of this tab has its own timer, so that two tabs do not wake each other all the time.
      if (next && (next !== first || readClaims()[next.id]?.by !== self)) {
        sendWaiting();
      }
    });
    window.addEventListener('pagehide', () => {
      leave();
      claim(releaseTime, true);
    });
    ['pointerdown', 'pointermove', 'keydown', 'scroll', 'focus'].forEach((name) => {
      window.addEventListener(name, () => { lastActivity = Date.now(); }, { passive: true, capture: true });
    });
    ['pointerdown', 'pointermove', 'keydown', 'wheel'].forEach((name) => {
      window.addEventListener(name, () => { lastSign = Date.now(); }, { passive: true, capture: true });
    });
    document.addEventListener('visibilitychange', () => {
      if (document.hidden) {
        leave();
      } else {
        check();
      }
    });
    timer = setInterval(check, 1000);
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})(document, Joomla);
