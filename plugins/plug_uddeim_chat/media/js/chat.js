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
  const joinTime = 180; // seconds between two messages
  const claimTime = 30000; // longer than a request takes
  const releaseTime = 3000; // for the next page in the same tab, before another tab goes on
  const oldAfter = 600000; // a message that should have been sent this long ago is not sent without the user
  const keepClaims = 86400000; // a copy of a message that was sent can come back until then
  const activeTime = 120000; // after this time without a sign of the user, the server sends e-mails again
  const backgroundInterval = 180000; // between two checks of all tabs together, while the user looks at something else
  const backgroundTime = 3600000; // after this time without a sign of the user, there are no checks in the background any more
  const oldYear = 25920000000; // 300 days: after this time, the list shows the year too
  const lively = 60000; // after this time without news, the open window asks less often

  // about: what the next message is about, from a link of another extension (partner, reference, title, quote)
  // open, partner (0 = the list), finding (looking for somebody to write to), name, drafts (partner => text), waiting (messages that the server did not take yet), tab (the page that saved this)
  const state = { open: false, partner: 0, finding: false, name: '', drafts: {}, about: null, waiting: [], tab: '' };
  let unread = options.unread;
  let lastCheck = Date.now();
  let lastActivity = Date.now();
  let lastSign = Date.now(); // of the user, without scrolling, because a new message scrolls too
  let ended = false;
  let followsLink = false; // the last click in the window was on a link that opens in this tab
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

  // On such a screen, the window covers the whole page, see chat.css.
  const fullScreen = window.matchMedia('(max-width: 36rem), (max-width: 60rem) and (max-height: 28rem)');

  /** @param isOpen Is the window open on the next page? */
  const store = (isOpen = state.open) => {
    try {
      // The next page can send a message again that is on its way now: the server knows if it has the message already.
      sessionStorage.setItem(storageKey, JSON.stringify({ ...state, open: isOpen }));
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
  const emoji = iconButton('uddeim-chat-emoji', text.EMOJI, 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM8.5 14.5a4.5 4.5 0 0 0 7 0M9 9.5v.01M15 9.5v.01');
  const emojiList = element('div', 'uddeim-chat-emojis');
  const blockButton = iconButton('uddeim-chat-block', text.BLOCK, 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM5.7 5.7l12.6 12.6');
  const question = element('div', 'uddeim-chat-question');
  const filter = element('div', 'uddeim-chat-filter');
  const filterOpen = iconButton('uddeim-chat-filter-open', text.FILTER, 'M10.4 5.6L10.5 2.7L13.5 2.7L13.6 5.6L15.4 6.3L17.5 4.4L19.6 6.5L17.7 8.6L18.4 10.4L21.3 10.5L21.3 13.5L18.4 13.6L17.7 15.4L19.6 17.5L17.5 19.6L15.4 17.7L13.6 18.4L13.5 21.3L10.5 21.3L10.4 18.4L8.6 17.7L6.5 19.6L4.4 17.5L6.3 15.4L5.6 13.6L2.7 13.5L2.7 10.5L5.6 10.4L6.3 8.6L4.4 6.5L6.5 4.4L8.6 6.3ZM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z');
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
  form.append(...(options.emoji ? [emoji] : []), input, send);
  header.append(back, face, title, blockButton, renew, filterOpen, close);
  renew.hidden = !options.refresh;
  blockButton.hidden = true;
  question.hidden = true;
  emojiList.hidden = true;
  emoji.setAttribute('aria-expanded', 'false');
  panel.append(header, question, filter, body, status, emojiList, form, footer);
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

  // The text that the user selected on that page, see quick-message.js.
  const aboutQuote = element('span', 'uddeim-chat-about-quote');

  about.append(aboutText, aboutRemove, aboutQuote);
  form.before(about);

  const showAbout = () => {
    about.hidden = !state.about || state.about.partner !== state.partner || state.finding || form.hidden;
    aboutText.textContent = about.hidden ? '' : fill(text.ABOUT, state.about.title);
    aboutQuote.textContent = about.hidden ? '' : state.about.quote || '';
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

  // ------------------------------------------------------------------ news for a user who looks at something else
  // All tabs share { unread, at (of the last check), sign (of the user) }, so that one tab checks for all.
  const newsKey = `${storageKey}.news`;
  let titleMark = '';

  const readNews = () => {
    try {
      return JSON.parse(localStorage.getItem(newsKey)) || {};
    } catch (e) {
      return {};
    }
  };

  const writeNews = (values) => {
    try {
      localStorage.setItem(newsKey, JSON.stringify({ ...readNews(), ...values }));
    } catch (e) {
      // Without storage, every tab is on its own.
    }
  };

  /** The number of unread messages before the title of the page. */
  const markTitle = (count) => {
    if (!options.notify) {
      return;
    }

    const plain = titleMark && document.title.startsWith(titleMark) ? document.title.slice(titleMark.length) : document.title;
    titleMark = count ? `(${count > 99 ? '99+' : count}) ` : '';
    document.title = titleMark + plain;
  };

  /** The server gave this number. */
  const noteUnread = (count) => {
    if (!options.notify) {
      return;
    }

    writeNews({ unread: count, at: Date.now() });
  };

  const showUnread = (count) => {
    const label = count ? fill(text.OPEN_UNREAD, count) : text.OPEN;

    unread = count;
    badge.textContent = count > 99 ? '99+' : count;
    badge.hidden = !count;
    markTitle(count);
    launcher.title = label;
    launcher.setAttribute('aria-label', label);
  };

  /** "Today" or "Yesterday" in the language of the page, or an empty text for another day. */
  const nameDay = (date) => {
    const now = new Date();
    const yesterday = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 1);
    const days = [now, yesterday].findIndex((item) => item.toDateString() === date.toDateString());

    if (days < 0) {
      return '';
    }

    const name = new Intl.RelativeTimeFormat(language, { numeric: 'auto' }).format(-days, 'day');

    return name.charAt(0).toLocaleUpperCase(language) + name.slice(1);
  };

  const formatDate = (seconds) => {
    const date = new Date(seconds * 1000);

    if (date.toDateString() === new Date().toDateString()) {
      return new Intl.DateTimeFormat(language, { timeStyle: 'short' }).format(date);
    }

    // Without the year, a date of long ago looks like a recent one.
    const isOld = Date.now() - date > oldYear;

    return nameDay(date) || new Intl.DateTimeFormat(language, { day: 'numeric', month: 'short', ...(isOld && { year: 'numeric' }) }).format(date);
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
      noteUnread(answer.unread);
    }

    return answer && !answer.error ? answer : null;
  };

  // ------------------------------------------------------------------ which messages the user wants
  const filterHint = element('p', 'uddeim-chat-filter-hint', text.FILTER_HINT);
  const filterButtons = [[text.FILTER_ALL, false], [text.FILTER_CHAT, true]].map(([label, chatOnly]) => {
    const node = element('button', '', label);
    node.type = 'button';
    node.addEventListener('click', () => chooseMessages(chatOnly));

    return node;
  });

  const showFilter = (chatOnly) => {
    filterButtons.forEach((node, i) => node.setAttribute('aria-pressed', String(chatOnly === Boolean(i))));
  };

  const chooseMessages = async (chatOnly) => {
    if (ended) {
      return;
    }

    // An answer that is still on its way has the other messages.
    view += 1;
    known = '';

    const current = view;
    const before = filterButtons[1].getAttribute('aria-pressed') === 'true';
    let answer = null;

    showFilter(chatOnly);
    showStatus('');
    // The list below shows the result.
    openFilter(false);
    filterOpen.focus();

    try {
      answer = await ask('messages', { chatonly: chatOnly ? 1 : 0, limit: conversationLimit });
    } catch (e) {
      // See below.
    }

    if (current !== view) {
      return;
    }

    if (answer) {
      showFilter(answer.chatonly);
      showList(answer.conversations, answer.more);
    } else if (!ended) {
      showFilter(before);
      openFilter(true);
      showStatus(text.NOT_DONE);
    }
  };

  const openFilter = (isOpen) => {
    filter.hidden = !isOpen;
    filterOpen.setAttribute('aria-expanded', String(isOpen));
  };

  filter.id = 'uddeim-chat-filter';
  filter.setAttribute('role', 'group');
  filter.setAttribute('aria-label', text.FILTER);
  filterOpen.setAttribute('aria-controls', filter.id);
  filterOpen.addEventListener('click', () => openFilter(filter.hidden));
  filter.append(element('span', '', text.FILTER), ...filterButtons, filterHint);
  openFilter(false);
  showFilter(options.chatonly);

  // ------------------------------------------------------------------ the list of conversations
  const moreButton = element('button', 'uddeim-chat-older', text.MORE);
  moreButton.type = 'button';

  let listed = null; // what the list shows now

  const showList = (conversations, more) => {
    listed = [conversations, more];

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

  // ------------------------------------------------------------------ what the user can do with a conversation or a message
  const textButton = (label, action, className = '') => {
    const node = element('button', `uddeim-chat-choice ${className}`, label);
    node.type = 'button';
    node.addEventListener('click', action);

    return node;
  };

  /** Asks the server to do something. The user sees it if that did not work. */
  const act = async (action, data) => {
    const current = view;
    let answer = null;

    try {
      answer = await ask(action, data);
    } catch (e) {
      // No connection.
    }

    if (!answer?.done && !ended && current === view) {
      showStatus(text.NOT_DONE);
    }

    return Boolean(answer?.done);
  };

  let blockState = '';

  const closeQuestion = () => {
    question.hidden = true;
    question.replaceChildren();
  };

  /** Above the messages: the user blocked the other one. */
  const showBlock = (block) => {
    blockState = block;
    blockButton.hidden = block !== 'no';
    closeQuestion();

    if (block === 'yes') {
      question.append(element('span', '', fill(text.BLOCKED, state.name)), textButton(text.UNBLOCK, async () => {
        const current = view;

        if (await act('unblock', { partner: state.partner }) && current === view) {
          showBlock('no');
          blockButton.focus();
        }
      }));
      question.hidden = false;
    }
  };

  blockButton.addEventListener('click', () => {
    if (!question.hidden) {
      closeQuestion();

      return;
    }

    const cancel = textButton(text.CANCEL, () => {
      closeQuestion();
      blockButton.focus();
    });
    question.append(element('span', '', fill(text.BLOCK_ASK, state.name)), textButton(text.BLOCK, async () => {
      const current = view;

      if (await act('block', { partner: state.partner }) && current === view) {
        showBlock('yes');
        question.querySelector('button').focus();
      }
    }, 'is-serious'), cancel);
    question.hidden = false;
    cancel.focus();
  });

  const removed = new Set(); // an answer that was on its way can still have these messages

  const removeBubble = (id) => {
    removed.add(id);
    shown.get(id)?.remove();
    shown.delete(id);
    loaded = Math.max(0, loaded - 1);
    known = '';
    addDays();
    joinMessages();
  };

  const closeActions = () => {
    log.querySelectorAll('.is-chosen').forEach((bubble) => {
      bubble.classList.remove('is-chosen');
      bubble.querySelector('.uddeim-chat-actions')?.remove();
      bubble.querySelector('.uddeim-chat-more').setAttribute('aria-expanded', 'false');
    });
  };

  /** The choices below a message. */
  const createActions = (message, bubble, more) => {
    const actions = element('div', 'uddeim-chat-actions');
    const finish = () => {
      closeActions();
      more.focus();
    };
    const askFirst = (...nodes) => {
      actions.replaceChildren(...nodes, textButton(text.CANCEL, finish));
      actions.querySelector('select, button:last-child').focus();
      // All of the question, also on a small screen.
      actions.scrollIntoView({ block: 'nearest' });
    };

    actions.append(textButton(text.DELETE, () => askFirst(
      element('span', '', text.DELETE_ASK),
      textButton(text.DELETE, async () => {
        const current = view;

        if (await act('delete', { id: message.id }) && current === view) {
          removeBubble(message.id);
          (input.offsetParent ? input : body).focus();
        }
      }, 'is-serious'),
    )));

    if (!message.mine && options.reasons.length) {
      const report = textButton(bubble.classList.contains('is-reported') ? text.REPORTED : text.REPORT, () => {
        const label = element('label', '', text.REPORT_ASK);
        const select = element('select', '');
        select.append(...options.reasons.map(({ value, text: reason }) => new Option(reason, value)));
        label.append(select);
        askFirst(label, textButton(text.REPORT_SEND, async () => {
          const current = view;

          if (await act('report', { id: message.id, reason: select.value }) && current === view) {
            bubble.classList.add('is-reported');
            finish();
            showStatus(text.REPORTED);
          }
        }, 'is-serious'));
      });
      report.disabled = bubble.classList.contains('is-reported');
      actions.append(report);
    }

    return actions;
  };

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

    // A click on the message opens the choices. The button is for the keyboard and screen readers, and only visible with focus.
    const more = element('button', 'uddeim-chat-more', text.ACTIONS);
    const toggle = () => {
      const isOpen = Boolean(bubble.querySelector('.uddeim-chat-actions'));

      closeActions();

      if (!isOpen) {
        bubble.append(createActions(message, bubble, more));
        bubble.classList.add('is-chosen');
        more.setAttribute('aria-expanded', 'true');
        bubble.scrollIntoView({ block: 'nearest' });
      }
    };

    more.type = 'button';
    more.setAttribute('aria-expanded', 'false');
    more.addEventListener('click', toggle);
    content.addEventListener('click', (event) => {
      // Links work as usual, and so does selecting text.
      if (!event.target.closest('a, button, summary') && getSelection().isCollapsed) {
        toggle();
      }
    });
    bubble.append(content, element('div', 'uddeim-chat-info'), more);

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

    bubble.dataset.extra = extra;
    bubble.classList.toggle('is-reported', message.reported);
  };

  /** Messages of one user shortly after each other have the time once, below the last one. */
  const joinMessages = () => {
    log.querySelectorAll('[data-date]').forEach((bubble) => {
      const next = bubble.nextElementSibling;
      const isJoined = Boolean(next?.dataset.date) && next.classList.contains('is-mine') === bubble.classList.contains('is-mine')
        && next.dataset.date - bubble.dataset.date < joinTime && next.dataset.extra === bubble.dataset.extra;
      bubble.classList.toggle('is-joined', isJoined);
    });
  };

  /** A line with the date above the first message of each day. */
  const addDays = () => {
    day = '';
    log.querySelectorAll('.uddeim-chat-day').forEach((node) => node.remove());
    [...log.querySelectorAll('[data-date]')].forEach((bubble) => {
      const date = new Date(bubble.dataset.date * 1000);

      if (date.toDateString() !== day) {
        day = date.toDateString();
        bubble.before(element('div', 'uddeim-chat-day', nameDay(date) || new Intl.DateTimeFormat(language, { dateStyle: 'full' }).format(date)));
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

    messages.filter(({ id }) => !removed.has(id)).forEach((message) => {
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

    joinMessages();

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

    if (answer.block !== blockState) {
      showBlock(answer.block);
    }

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

  /** On a shared computer: another user was here before. A message of that user can still be sent for some time, the rest goes. */
  const forgetOthers = () => {
    const prefix = `uddeim.chat.${base}.`;
    const isOther = (key) => key.startsWith(prefix) && /^\d+(\.|$)/.test(key.slice(prefix.length)) && parseInt(key.slice(prefix.length), 10) !== options.user;

    try {
      Object.keys(sessionStorage).filter(isOther).forEach((key) => sessionStorage.removeItem(key));
      Object.keys(localStorage).filter((key) => isOther(key) && key.endsWith('.waiting')).forEach((key) => {
        writeShared(key, Object.fromEntries(Object.entries(readShared(key)).filter(([, { due }]) => Date.now() - due < oldAfter)));
      });
    } catch (e) {
      // Without storage, there is nothing to forget.
    }
  };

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
        partner: item.partner, message: item.message, about: item.about || '', quote: item.quote || '', after: item.after, again: again ? 1 : 0, old: old ? 1 : 0,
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
        state.about = { partner: item.partner, reference: item.about, title: item.aboutTitle, quote: item.quote };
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

  // ------------------------------------------------------------------ emojis: characters, no pictures. The list is the one of uddeIM.
  const closeEmojis = () => {
    emojiList.hidden = true;
    emoji.setAttribute('aria-expanded', 'false');
  };

  const insertEmoji = (value) => {
    if (input.maxLength > 0 && input.value.length - (input.selectionEnd - input.selectionStart) + value.length > input.maxLength) {
      showStatus(text.EMOJI_LIMIT);

      return;
    }

    input.setRangeText(value, input.selectionStart, input.selectionEnd, 'end');
    input.dispatchEvent(new Event('input', { bubbles: true }));
  };

  /** Loads the list the first time that the user wants it. */
  const loadEmojis = async () => {
    const response = await fetch(options.emoji);

    if (!response.ok) {
      throw new Error(response.status);
    }

    const catalog = await response.json();
    const { groups } = catalog[(language || '').slice(0, 2)] || catalog.en;

    emojiList.replaceChildren(...groups.map((group) => {
      const set = element('div', 'uddeim-chat-emoji-group');
      set.setAttribute('role', 'group');
      set.setAttribute('aria-label', group.label);
      set.append(...group.items.map((item) => {
        const button = element('button', '', item.value);
        button.type = 'button';
        button.title = item.label;
        button.setAttribute('aria-label', item.label);
        button.addEventListener('click', () => insertEmoji(item.value));

        return button;
      }));

      return set;
    }));
  };

  emoji.addEventListener('click', async () => {
    if (!emojiList.hidden) {
      closeEmojis();
      input.focus();

      return;
    }

    const current = view;

    try {
      if (!emojiList.hasChildNodes()) {
        await loadEmojis();
      }
    } catch (e) {
      showStatus(text.NOT_DONE);

      return;
    }

    if (current === view) {
      emojiList.hidden = false;
      emoji.setAttribute('aria-expanded', 'true');
      emojiList.querySelector('button').focus();
    }
  });
  emojiList.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      event.stopPropagation();
      closeEmojis();
      input.focus();
    }
  });

  const submit = (event) => {
    event.preventDefault();

    const message = input.value.trim();

    if (!message || ended || !state.partner) {
      return;
    }

    input.value = '';
    delete state.drafts[state.partner];
    fitInput();
    closeEmojis();
    showStatus('');
    const id = newId();
    written.add(id);
    state.waiting.push({ id, at: Date.now(), due: Date.now(), base: lastId, partner: state.partner, name: state.name, message, about: about.hidden ? '' : state.about.reference, aboutTitle: about.hidden ? '' : state.about.title, quote: about.hidden ? '' : state.about.quote || '' });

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
          showFilter(answer.chatonly);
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

  /** Another bar at the bottom of the screen, such as the one of Kunena on a phone, stays free: the button goes above it. */
  const makeRoom = () => {
    root.style.removeProperty('--uddeim-chat-raise');

    const { left, right, top, bottom, width } = launcher.getBoundingClientRect();

    if (!width) {
      return;
    }

    const findBar = (node) => {
      if (!node || root.contains(node)) {
        return null;
      }

      return getComputedStyle(node).position === 'fixed' ? node : findBar(node.parentElement);
    };
    const points = [[(left + right) / 2, (top + bottom) / 2], [left + 2, bottom - 8], [right - 2, bottom - 8], [(left + right) / 2, top + 2]];
    const heights = points.flatMap(([x, y]) => document.elementsFromPoint(x, y)).map(findBar).filter(Boolean)
      .map((bar) => bar.getBoundingClientRect())
      // Not a window or a menu over the page.
      .filter((bar) => bar.height < window.innerHeight / 4 && window.innerHeight - bar.bottom < 50)
      .map((bar) => window.innerHeight - bar.top);

    if (heights.length) {
      root.style.setProperty('--uddeim-chat-raise', `${Math.round(Math.max(...heights))}px`);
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
    listed = null;
    panel.hidden = !state.open;
    showBlock('');
    closeEmojis();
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
    filterOpen.hidden = !options.filter || single || finding;
    openFilter(false);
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
      ? { partner, reference: data.uddeimQuickAbout, title: data.uddeimQuickAboutTitle || '', quote: data.uddeimQuickSelected || '' } : null;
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
  /** Escape first closes what is open inside the window, and then the window. */
  panel.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
      return;
    }

    const chosen = log.querySelector('.is-chosen');

    if (!emojiList.hidden) {
      closeEmojis();
    } else if (!question.hidden && blockState === 'no') {
      closeQuestion();
      blockButton.focus();
    } else if (!filter.hidden) {
      openFilter(false);
      filterOpen.focus();
    } else if (chosen) {
      const hadFocus = chosen.contains(document.activeElement);
      closeActions();

      if (hadFocus) {
        chosen.querySelector('.uddeim-chat-more').focus();
      }
    } else {
      close.click();
    }
  });
  // On a phone, the user wants to see the page of the link and not the window over it.
  panel.addEventListener('click', (event) => {
    const target = event.target.closest('a[href]');
    const isNewTab = event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || (target && target.target && target.target !== '_self');
    followsLink = Boolean(target && !isNewTab && !event.defaultPrevented);
  });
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

  /** On a tab in the background, only if the administrator wants news there. One of the tabs asks, less often than a tab in use. */
  const checkBackground = () => {
    const isDue = () => {
      const { at = 0, sign = 0 } = readNews();

      return Date.now() - Math.max(sign, lastActivity) < backgroundTime && Date.now() - Math.max(at, lastCheck) >= backgroundInterval;
    };

    const askOnce = async () => {
      if (!document.hidden || busy || !isDue()) {
        return;
      }

      lastCheck = Date.now();
      writeNews({ at: Date.now() });
      await ask('count').catch(() => {});
    };

    if (!options.notify || !isDue()) {
      return;
    }

    // The browser wakes its tabs in the background at the same moment. The lock is only there on https and localhost.
    if (navigator.locks) {
      navigator.locks.request(newsKey, { ifAvailable: true }, (lock) => (lock ? askOnce() : undefined)).catch(() => {});
    } else {
      askOnce();
    }
  };

  let today = new Date().toDateString();

  /** After midnight, "Today" is another day. */
  const renewDays = () => {
    if (today === new Date().toDateString()) {
      return;
    }

    today = new Date().toDateString();
    addDays();

    if (listed) {
      showList(...listed);
    }
  };

  const check = () => {
    if (document.hidden) {
      checkBackground();

      return;
    }

    renewDays();

    // Every request keeps the user logged in, so there are none while nobody uses the page.
    const idle = Date.now() - lastActivity > options.idle * 1000;

    if (!idle && Date.now() - lastCheck >= getInterval() * 1000) {
      refresh();
    }
  };

  ['pointerenter', 'focus'].forEach((name) => renew.addEventListener(name, explainRenew));

  const start = () => {
    // The mailbox and the forms of uddeIM show the same messages, so there the window must not cover the page.
    if (options.mailbox && fullScreen.matches) {
      state.open = false;
    }

    forgetOthers();
    explainRenew();
    document.body.append(root);
    showUnread(unread);
    noteUnread(unread);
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
      if (event.key === newsKey && options.notify) {
        const news = readNews();

        if (news.unread !== undefined && news.unread !== unread) {
          showUnread(news.unread);
        }
      }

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

      if (followsLink && fullScreen.matches) {
        store(false);
      }
    });
    window.addEventListener('pageshow', (event) => {
      // The browser kept this page as it was, with the window.
      if (event.persisted) {
        followsLink = false;
        store();
      }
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

        if (options.notify) {
          writeNews({ sign: lastActivity });
        }
      } else {
        check();
      }
    });
    timer = setInterval(check, 1000);
    makeRoom();
    window.addEventListener('load', makeRoom);
    window.addEventListener('resize', makeRoom);
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})(document, Joomla);
