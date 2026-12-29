/**
 * Behaviour test of the chat window (plugins/plug_uddeim_chat) with several open tabs: every message arrives once.
 *
 * Usage: npm install playwright-core
 *        node tests/ChatTabsTest.mjs http://localhost/joomla/ username password recipient-id [rounds]
 *
 * Set CHROMIUM to the path of Chromium or Chrome if Playwright does not find it.
 *
 * This needs a Joomla site with uddeIM, only for testing, on localhost. The user has the chat window, is not an
 * administrator and is not logged in anywhere else. uddeIM has a pause between two messages (10 seconds by default). The
 * messages stay in the mailboxes. A round takes about a minute.
 *
 * In a round, the first of two or three open tabs sends messages and is closed in the last seconds of the pause. The other
 * tabs then find the messages at the same time.
 */
import { chromium } from 'playwright-core';

const [address, username, password, recipient, rounds = '1'] = process.argv.slice(2);

if (!recipient || !['localhost', '127.0.0.1'].includes(new URL(address).hostname)) {
  console.error('Usage: node ChatTabsTest.mjs http://localhost/joomla/ username password recipient-id [rounds]');
  process.exit(2);
}

const site = address.replace(/\/?$/, '/');
const pause = (time) => new Promise((resolve) => { setTimeout(resolve, time); });
let faults = 0;

const check = (label, isGood, details) => {
  console.log(`${isGood ? 'ok  ' : 'FAIL'} ${label}${isGood ? '' : `: ${details}`}`);
  faults += isGood ? 0 : 1;
};

/** A request of the chat window, from the page. */
const ask = (page, data) => page.evaluate(async (values) => {
  const response = await fetch(Joomla.getOptions('plg_system_uddeim_chat').url, {
    method: 'POST',
    headers: { 'X-CSRF-Token': Joomla.getOptions('csrf.token') },
    body: new URLSearchParams(values),
  });

  return (await response.json()).data;
}, data);

/** How many times each text is in the conversation. */
const count = async (page, texts) => {
  const { messages } = await ask(page, { action: 'show', partner: recipient, start: 0, read: 0 });

  return texts.map((text) => messages.filter((message) => message.html.includes(text)).length);
};

/** The number of seconds that the user has to wait, 0 if the message was sent. */
const sendUntilPause = async (page, texts) => {
  let wait = 0;

  page.on('response', async (response) => {
    if ((response.request().postData() || '').includes('action=send')) {
      wait = (await response.json().catch(() => ({}))).data?.wait || wait;
    }
  });
  await page.evaluate((id) => {
    const link = document.createElement('a');
    link.href = '#';
    link.dataset.uddeimQuick = id;
    link.textContent = 'chat';
    document.body.prepend(link);
    link.click();
  }, recipient);

  const input = page.locator('.uddeim-chat-input');
  await page.locator('.uddeim-chat-log').waitFor();

  for (const text of texts) {
    await input.fill(text);
    await input.press('Enter');
  }

  for (let i = 0; i < 100 && !wait; i += 1) {
    await pause(50);
  }

  return wait;
};

const browser = await chromium.launch({ executablePath: process.env.CHROMIUM || undefined, args: ['--no-sandbox'] });

try {
  const context = await browser.newContext();
  const start = await context.newPage();
  await start.goto(`${site}index.php?option=com_users&view=login`);
  await start.evaluate(async ([name, secret]) => {
    const token = Joomla.getOptions('csrf.token');
    await fetch('index.php?option=com_users&task=user.login', { method: 'POST', body: new URLSearchParams({ username: name, password: secret, [token]: 1 }) });
  }, [username, password]);
  await start.goto(site);

  if (!await start.evaluate(() => Boolean(Joomla.getOptions('plg_system_uddeim_chat')))) {
    throw new Error('This user has no chat window. Are the name, the password and the settings right?');
  }

  const waitForPause = async () => {
    // Wait until the pause after an earlier message is over, so that every test starts in the same way.
    for (;;) {
      const text = `start ${Math.random().toString(36).slice(2)}`;
      const answer = await ask(start, { action: 'send', partner: recipient, message: text });

      if (!answer.wait) {
        return;
      }

      await pause(answer.wait * 1000);
    }
  };

  for (let round = 1; round <= Number(rounds); round += 1) {
    for (const tabs of [2, 3]) {
      const mark = Math.random().toString(36).slice(2, 8);
      const texts = [`first-${mark}`, `second-${mark}`];
      const open = [];

      for (let i = 1; i < tabs; i += 1) {
        open.push(await context.newPage());
        await open.at(-1).goto(site);
      }

      const first = await context.newPage();
      await first.goto(site);
      // After an earlier test, the first message has to wait too. Then the second one was never tried when the tab closes.
      const wait = await sendUntilPause(first, texts);

      if (!wait) {
        throw new Error('uddeIM asked for no pause. This test needs the setting for the pause and a user without special rights.');
      }

      await pause(Math.max(0, wait * 1000 - 2000));
      await first.close();

      const isDone = async () => (await count(start, texts)).every(Boolean);

      for (let i = 0; i < 60 && !await isDone(); i += 1) {
        await pause(500);
      }

      // Another tab can be a pause later with the same message.
      await pause((wait + 2) * 1000);
      const found = await count(start, texts);
      check(`round ${round}: ${tabs} tabs, the first one closed during the pause`, found.every((number) => number === 1), `the messages arrived ${found.join(' and ')} times`);
      await Promise.all(open.map((page) => page.close()));
    }

    await waitForPause();
    const last = await ask(start, { action: 'show', partner: recipient, start: 0, read: 0 });
    const after = Math.max(...last.messages.map(({ id }) => id));
    let answers;
    const text = `same-${Math.random().toString(36).slice(2, 8)}`;

    do {
      answers = await Promise.all([1, 2, 3].map(() => ask(start, { action: 'send', partner: recipient, message: text, again: 1, after })));
      await pause(1000 * (answers.some(({ sent }) => sent) ? 0 : answers[0].wait || 1));
    } while (!answers.some(({ sent }) => sent));

    const [found] = await count(start, [text]);
    check(`round ${round}: three requests at the same time`, found === 1 && answers.every(({ sent }) => sent), `the message arrived ${found} times, answers ${JSON.stringify(answers)}`);
  }
} finally {
  await browser.close();
}

console.log(faults ? `${faults} faults` : 'All good');
process.exit(faults ? 1 : 0);
