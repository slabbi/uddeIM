# uddeIM Chat (release candidate)

A chat window on every page of the site for users who are logged in. It shows the private messages of uddeIM as conversations. Every message is a normal uddeIM message, so it is also in the inbox and outbox.

## Installation

1. Install or update uddeIM. The plugin needs uddeIM 6.0 or later.
2. Install the plugin and enable "uddeIM Chat".

The window needs the setting **Integration > Other extensions may read messages** of uddeIM. It is on **Only of the logged in user** by default. With **No** there is no window.

New versions appear in **System > Update > Extensions**, apart from uddeIM itself. Update both.

With the field "Access" of the plugin you choose which users have the window.

## Colours

The window follows the template of the site. The button, the bar at the top and the messages of the user have the main colour of the template. The background, the text, the links and the font are those of the site too. This works in Cassiopeia and in templates that set the colours of Bootstrap 5 as CSS variables (`--bs-primary`, `--bs-body-bg`, `--bs-body-color` and `--bs-link-color`). In other templates the main colour is dark blue, and the browser chooses the other colours.

To choose the colours yourself, add this to the file for your own CSS of the template, and remove the lines that you do not need. In Cassiopeia this file is `media/templates/site/cassiopeia/css/user.css`. Create it if it is not there. In a child template, it is in the folder of the child template. Updates of uddeIM Chat do not change it.

```css
body .uddeim-chat {
  --uddeim-chat-accent: #ffd400;      /* main colour: button, bar at the top, own messages */
  --uddeim-chat-accent-text: #222222; /* text and icons on the main colour, white by default */
  --uddeim-chat-back: #fffaf5;        /* background */
  --uddeim-chat-line: #d8c8b8;        /* lines */
  color: #333333;                     /* text */
}
```

- Keep `body` at the start. Without it, the order of the CSS files decides which colours count.
- The text on the main colour does not change by itself. If the main colour of your template is light, such as yellow, choose a dark colour for `--uddeim-chat-accent-text`.
- If your template also has a dark mode, the colours above count there too. In a template that uses the dark mode of Bootstrap 5 (`data-bs-theme="dark"` at the `<html>` element), you can add other colours for it with `[data-bs-theme="dark"] body .uddeim-chat { … }`.
- The red numbers, the red button, the green dot and the circles with initials keep their own colours.

## Good to know

- "New message" starts a conversation. Names appear while the user types if **Use autocomplete** is on in the settings of uddeIM (off by default). Otherwise the user types the full name. Hidden users and blocked groups are not suggested, as in the form of uddeIM.
- A link with the short form of uddeIM, such as "Send the author a message" at an article or a button of an add-on, opens the conversation with that person. If the link says what the message is about, the title is above the field and goes with the message. The user can remove it.
- On the pages of Community Builder, the links to write to somebody open the conversation too, for example in the menu of a profile.
- In the mailbox, a small chat icon marks the messages that were written in the chat window, for the sender and the recipient. This needs a version of uddeIM with the field `origin`. Messages from before that version have no icon.
- Pictures come from the source in the settings of uddeIM (**Integration > Show thumbnails**, or Gravatar). Without a picture the window shows the initials.
- If **Show online status** is on in the settings of uddeIM (on by default), a green dot shows who is online, and "New message" starts with a list of at most 20 users who are online now. In a topic of Kunena, the users who wrote in that topic come first. At an event of JEM, the organizer and the attendees come first, if their names are on the page. You can turn the list off in the plugin. It has the same rules as the suggested names, and leaves out users who are blocked. Users who hide their online status in Kunena are not online here, and neither are the hidden users and groups of uddeIM, except for administrators. The dot is only at users to whom you may write, or with whom you have a conversation. If **Show User Status** is off in Kunena, or the online status is off in Community Builder or its field is not visible for a user, the window shows nobody online. Without **Show Who is Online** in Kunena there is no list of users who are online.
- Users can turn the window off for themselves, below their settings in uddeIM. The buttons then open the short form as before. The choice is in the table `#__user_profiles` of Joomla, and is removed when the plugin is uninstalled. The messages stay.
- New messages do not arrive at once. The browser asks the server every 5 seconds while a conversation is going on, every 15 seconds after a minute without news, and every 60 seconds while the window is closed. There are no requests from tabs that are not visible, unless **Unread messages in the browser tab** is on. With **Check for new messages** you can choose Economical (15, 45 and 180 seconds) or Fast (3, 9 and 30 seconds). With Economical there is also a button to refresh at once. With Manual, the window asks nothing by itself: it is up to date when the user opens a page or a conversation, sends a message or clicks Refresh.
- A check without news is about 1.5 KB, with the headers of the request and the answer. As an estimate, 1000 members online, of whom 100 have the window open, give about 27 checks per second and 140 MB per hour, or a third of that with Economical.
- If the connection fails while a message is sent, the window tries again a few times. The server checks if it has the message already, so it is not stored twice. If the user opens the site in more tabs while a message waits, only one of them sends it. The server handles the messages of one user one by one, so a message that two tabs send at the same moment is stored once.
- The rules of uddeIM apply: blocks, groups, badwords, approval, the maximum per day and the pause between two messages. During that pause, 10 seconds by default, the window keeps the message and sends it afterwards. If the user closes the site during the pause, the next page that the same user opens in this browser sends it. After 10 minutes it is not sent any more: the text is then back in the field, and the user decides. Until then the text is in the storage of the browser, also after logging out. If another user logs in after those 10 minutes, it is removed.
- The recipient gets no second e-mail while an earlier message of the same sender is unread.
- There is also no e-mail while the recipient has the conversation open on the screen and did something on the page in the last two minutes. If the recipient closes the page before the message arrives, the e-mail follows. If the connection of the recipient fails, it follows when the sender looks at the conversation or writes again. With **Check for new messages** on Manual the plugin cannot know this. Then users can choose "E-mail notification when offline" in their settings of uddeIM.
- With the button in the header of a conversation, users block the other user, and unblock them again. It is there if blocking is on in the settings of uddeIM, and has the same rules: administrators, for example, cannot be blocked.
- A click on a message opens the choices to delete it or report it. With the keyboard, the button for this appears when it has the focus. A deleted message goes to the trash of that user, and the other user keeps it. Users can report messages that they received, with a reason, if reports are on in the settings of uddeIM.
- The button with the smiley opens a list of emoji. They are normal characters, not pictures. The list (about 3 KB) is only loaded when a user opens it. You can turn the button off in the plugin.
- With **Unread messages in the browser tab** (off by default) the number of unread messages is in the title of the browser tab. Tabs in the background then ask the server once every 3 minutes, one tab for all, until an hour after the user last did something on the site. During that time the user stays logged in and is shown as online, so uddeIM does not send an e-mail that is only for users who are offline. On a site without https, more tabs may ask at the same time. This does not work with Economical or Manual.
- With Economical, the window shows the initials and no pictures.
- Attachments and messages with a password open in uddeIM. Users who have to solve a CAPTCHA write with the full form.
- With the option **Messages in the window** you can show only the messages that were written in the chat window. Messages from the mailbox are then only in uddeIM, also an answer that somebody writes there to a chat message. Notices, such as those of the forum, are never in the window. With **Users choose the messages** (off by default) there is a gear button above the list of conversations, with which users choose this for themselves. The option is then the choice at the start. If you turn it off again, the option counts for everybody, also for users who chose something else.
- System messages, messages of visitors and archived messages are only in uddeIM. The window is also on the pages of uddeIM itself, but on screens narrower than 992 pixels the button is not there, because it would cover the buttons of the mailbox. Also, the mailbox there only shows new messages when the page is loaded again. You can turn this off in the plugin.
- If a user is blocked and the setting "Blocked user information" is off, the message disappears from the window on the next page, as it is not in the outbox either.

## Release candidate 5

New since release candidate 4:

- The window works as soon as the plugin is enabled, unless **Integration > Other extensions may read messages** of uddeIM is on **No**.
- New versions appear in the updates of Joomla.
- Text that a user selects in a forum post goes along as a quote with a message to its author.
- The online status follows the settings of Kunena 6 too.
- The text on the main colour can have another colour, see Colours.
- "Today" and "Yesterday" instead of the date, and the year at conversations of long ago.
- On a phone on its side, the window fills the screen, and on all touch screens the buttons are larger.
- Escape first closes what is open inside the window, such as the emoji, and then the window.
- When a user reports a message, the button to send the report is in view at once.

These changes were tested in Chrome on Joomla 5.4.12, and the window also on Joomla 6.2.2, not on a real phone.

## Release candidate 4

New since release candidate 3: on a phone, a link in the window shows its page. Before, the window opened again over the inbox, the full form, or a message with an attachment or a password.

## Release candidate 3

The versions 6.1.0-beta1 to 6.1.0-beta8 came before this one. The number now follows uddeIM 6.0.

New since 6.1.0-beta8:

- At an event of JEM, the settings of JEM decide whose names come first in the list of users who are online. Before, the text of an event could change this.
- The access to a topic of Kunena or an event of JEM is checked again each time.
- What another user left in the browser is removed, see above.
- On an iPhone, the page does not zoom in when a field gets the focus.
- Works in templates without the styles of Bootstrap.

New since release candidate 2: block and unblock, report and delete a message, emoji, the number of unread messages in the title of the browser tab, a choice between all messages and only those from the window, initials with Economical, and a warning in the settings of the plugin if uddeIM does not let the window work. The online status follows more settings of uddeIM, Kunena and Community Builder.

Tested on Joomla 5.4.12 and 6.2.2 with the development version of uddeIM 6.0:

- in Chrome 159, Firefox 162 and WebKitGTK 2.52 (the engine of Safari, on Linux), also on a small screen
- with Kunena 7.1.3 and 8.0.0-RC1, JEM 5.0 and Community Builder 2.12.0
- with the buttons of the add-ons for HikaShop, JoomGallery and JoomCCK, in Chrome
- with 20,000 users and 1 million messages: an answer of the server took 0.02 to 0.25 seconds, also for a user with 70,000 messages

Not tested: Safari on a Mac or iPhone, real phones, screen readers, and a busy site with real users. The German and French texts were checked, but not by a native speaker.
