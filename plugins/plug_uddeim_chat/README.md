# uddeIM Chat (trial version)

A chat window on every page of the site for users who are logged in. It shows the private messages of uddeIM as conversations. Every message is a normal uddeIM message, so it is also in the inbox and outbox.

## Installation

1. Install or update uddeIM. The plugin needs uddeIM 6.0 or later.
2. Install the plugin and enable "uddeIM Chat".
3. In the settings of uddeIM, set **Integration > Other extensions may read messages** to **Only of the logged in user**. Without this setting there is no window.

With the field "Access" of the plugin you choose which users have the window.

## Good to know

- "New message" starts a conversation. Names appear while the user types if **Use autocomplete** is on in the settings of uddeIM (off by default). Otherwise the user types the full name. Hidden users and blocked groups are not suggested, as in the form of uddeIM.
- New messages do not arrive at once. The browser asks the server every 5 seconds while the window is open and every 60 seconds while it is closed. You can change both. A busy site needs higher numbers.
- The rules of uddeIM apply: blocks, groups, badwords, approval, the maximum per day and the pause between two messages. During that pause, 10 seconds by default, the window keeps the message and sends it afterwards.
- The recipient gets no second e-mail while an earlier message of the same sender is unread.
- Attachments and messages with a password open in uddeIM. Users who have to solve a CAPTCHA write with the full form.
- System messages, messages of visitors and archived messages are only in uddeIM. The window is not on the pages of uddeIM itself.
- If a user is blocked and the setting "Blocked user information" is off, the message disappears from the window on the next page, as it is not in the outbox either.

Tested on Joomla 5.4.12 and 6.2.2.
