// uddeIM - GNU/GPLv3, see LICENSES folder.
// Notification of new messages and automatic refresh of the notifier module.
((document, Joomla) => {
  'use strict';

  const options = Joomla.getOptions('mod_uddeim', {});
  const modules = Object.values(options.modules || {});
  const base = (Joomla.getOptions('system.paths') || {}).root || '';
  const storageKey = `uddeim.notifier.${base}.${options.user}`;
  let announced = [];
  let lastActivity = Date.now();

  // The browser remembers which messages it has announced, so a message is announced once and in one tab.
  const readAnnounced = () => {
    try {
      const stored = JSON.parse(localStorage.getItem(storageKey));
      return Array.isArray(stored) ? stored : announced;
    } catch (e) {
      return announced;
    }
  };

  const writeAnnounced = (ids) => {
    announced = ids;

    try {
      localStorage.setItem(storageKey, JSON.stringify(ids));
    } catch (e) {
      // Without storage, the messages are remembered for this page only.
    }
  };

  const element = (tag, className, text = '') => {
    const node = document.createElement(tag);
    node.className = className;
    node.textContent = text;

    return node;
  };

  // Screen readers only read a change in a region that is on the page already.
  const region = element('div', 'uddeim-toast-region');
  region.setAttribute('role', 'status');

  const showBox = (module, state) => {
    const box = element('div', 'uddeim-toast');
    const link = element('a', 'uddeim-toast-link', state.link);
    const close = element('button', 'uddeim-toast-close', '×');
    let timer;

    link.href = state.inbox;
    close.type = 'button';
    close.setAttribute('aria-label', options.close);

    const remove = () => {
      clearTimeout(timer);
      box.remove();
    };
    const wait = () => {
      clearTimeout(timer);

      if (module.timeout && !box.matches(':hover') && !box.contains(document.activeElement)) {
        timer = setTimeout(remove, module.timeout);
      }
    };
    const hold = () => clearTimeout(timer);

    close.addEventListener('click', remove);
    box.addEventListener('keydown', (event) => event.key === 'Escape' && remove());
    box.addEventListener('mouseenter', hold);
    box.addEventListener('focusin', hold);
    box.addEventListener('mouseleave', wait);
    box.addEventListener('focusout', () => setTimeout(wait));

    box.append(element('strong', 'uddeim-toast-title', state.title), element('p', 'uddeim-toast-text', state.text), link, close);
    region.className = `uddeim-toast-region uddeim-toast-${module.position}`;
    region.replaceChildren(box);
    wait();
  };

  const playSound = (module) => {
    const audio = document.createElement('audio');

    module.sound.forEach((address) => {
      const source = document.createElement('source');
      source.src = address;
      audio.append(source);
    });

    // Browsers refuse sound until the user has used the page.
    audio.play().catch(() => {});
  };

  const announce = (module, state) => {
    if (module.off || (!state.notify && !module.quiet)) {
      return;
    }

    const known = readAnnounced();
    const isNew = state.ids.some((id) => !known.includes(id));
    writeAnnounced(state.ids);

    if (!isNew || module.quiet || !state.notify) {
      return;
    }

    if (module.box) {
      showBox(module, state);
    }

    if (module.sound.length) {
      playSound(module);
    }
  };

  const update = (module, html) => {
    const now = document.querySelector(`[data-uddeim-notifier="${module.id}"]`);
    const fresh = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-uddeim-notifier]');

    // Do not take away a link that has the keyboard focus.
    if (!now || !fresh || now.contains(document.activeElement) || now.innerHTML === fresh.innerHTML) {
      return;
    }

    if (now.id && fresh.id) {
      now.id = fresh.id;
    }

    now.replaceChildren(...fresh.childNodes);
  };

  const startRefresh = (module) => {
    let last = Date.now();
    let busy = false;
    let timer;

    const refresh = async () => {
      // Every request keeps the user logged in, so there are none while nobody uses the page.
      const idle = Date.now() - lastActivity > options.idle * 1000;

      if (busy || document.hidden || idle || Date.now() - last < module.refresh * 1000) {
        return;
      }

      busy = true;
      last = Date.now();

      try {
        const response = await fetch(module.url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
        const answer = response.ok ? (await response.json()).data : null;

        if (answer && answer.ids) {
          update(module, answer.html || '');
          announce(module, answer);
        } else if (response.status < 500) {
          clearInterval(timer); // logged out, or the module is no longer there
        }
      } catch (e) {
        // No connection or no usable answer: try again next time.
      }

      busy = false;
    };

    timer = setInterval(refresh, 1000);
    document.addEventListener('visibilitychange', refresh);
  };

  const start = () => {
    document.body.append(region);
    ['pointerdown', 'pointermove', 'keydown', 'scroll', 'focus'].forEach((name) => {
      window.addEventListener(name, () => { lastActivity = Date.now(); }, { passive: true, capture: true });
    });
    modules.forEach((module) => {
      announce(module, module.state);

      if (module.refresh) {
        startRefresh(module);
      }
    });
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})(document, Joomla);
