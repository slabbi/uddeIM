# uddeIM Modern for Kunena

A system plugin that makes uddeIM a part of the Kunena forum. It is in development; there is no public release.

- **Inbox in the forum menu**, with the number of unread messages.
- **All pages of uddeIM inside the forum**: the mailboxes, a message, a new message and the settings, with the menu, breadcrumb, footer and colours of the active Kunena template. uddeIM itself makes these pages, so its permissions, blocking rules and form tokens stay in force.
- **The button "Private message" below each post** of another user, if the member may write to this user. It opens a short form below the post. The message starts with the title of the topic, as a link to the post; the user can switch this off in the form. When the user selects words in the post before the click, the message also quotes them, at most 500 characters. The form shows the quote, with a checkbox to leave it out. Only words that are in the post are sent. Without JavaScript, it opens the full form with the recipient filled in. In a locked topic, users do not get this button, on purpose. Administrators and the moderators of the category do, because Kunena shows them all buttons there.
- **Forum panel** (optional): a collapsible panel with the newest messages above each forum page.

[Screenshots with Kunena 7 and 8](../../docs/screenshots/kunena.md#uddeim-inside-the-forum)

It uses no iframe and no window, and does not change files of Joomla or Kunena.

The short form belongs to the plugin [uddeIM Kunena](../../README.md#kunena-integration), which also adds the private message links to the profiles. Enable both plugins.

## Requirements

| | |
| --- | --- |
| Joomla | 5.4.12 or later, or 6.x |
| PHP | 8.1 or later. Kunena 7.1 needs PHP 8.3, Kunena 8 needs PHP 8.4 |
| Kunena | 6.4, 7.1 or 8.0. Tested with 6.4.18, 7.1.4 and 8.0.0-RC2 |
| uddeIM | A version with `getInboxSummary()` in the API |

## Settings

The plugin is part of `pkg_uddeim_<version>.zip`, and is disabled after the installation. Enable the plugin "System - uddeIM Modern for Kunena".

The plugin needs the setting "Other extensions may read messages" of uddeIM. It is on "Only of the logged in user" by default. With "No", only the button "Private message" works.

The template in the uddeIM settings does not matter in the forum; it is used elsewhere on the site. The option "Look in the forum" of this plugin has two choices:

- **Kunena** (default): the messages look like the other pages of the forum, with the colours, corners and shadows of the active Kunena template.
- **Modern**: the messages keep the look of the uddeIM template `modern`.

Both use the pages of the template `modern`; the look Kunena is one stylesheet over it (`media/css/kunena.css`). A stylesheet or layout for uddeIM in the Joomla template also applies in the forum.

The plugin "System - Page Cache" of Joomla can stay on. It only stores pages for guests, and this plugin keeps the pages with an inbox out of it. Other page caches, such as those of a web server, a CDN or another extension, must not store pages of logged-in users; the pages with an inbox ask for this with `Cache-Control: no-store`.

While something is missing, a warning in the Joomla administration names it, with a link to the settings of uddeIM.

Kunena 8 has a mailbox of its own in the plugin "Kunena - Inbox", which is off by default. It is separate from uddeIM: messages in one do not appear in the other. While both are on, a warning in the administration says so. This plugin does not switch it off.

The options of the plugin switch the pages inside the forum, the button and the panel on or off. The mailbox keeps its own look, also in a dark theme. For the avatars of the forum in it, set "Show thumbnails" to "Kunena 6.0+" in the settings of uddeIM.

While the forum is offline, or when the user may not see its menu item, the pages of uddeIM keep their normal place on the site.

Guests, blocked users and users who are locked or banned in uddeIM do not see the inbox. Faults are written to the uddeIM log.

## Notices of the forum in the inbox

The plugin "uddeIM Kunena" puts notices of the forum in the uddeIM inbox:

| Notice | Kunena 7.1 | Kunena 8 |
| --- | --- | --- |
| A mention (`@name`) | Yes | Yes |
| A thank you | Yes | Yes |
| A new post in a topic or category that the user subscribed to | Yes | Yes |
| A new post of a followed member | No, Kunena 7 has no followed members | Yes |
| For moderators: a new post | Yes, but a post that waits for approval only after it is approved | Yes |
| For moderators: a reported post | No, only the e-mail of the forum | Yes. Since 8.0 RC2 with the text of the report |

Kunena 8 offers these notices to the extension for private messages, so its own plugin "Kunena - Inbox" can stay off. In Kunena 7, the plugin uses the activity integration of the forum, next to that of other extensions. There, moderators get notices of new posts when the settings of Kunena also send them an e-mail for these.

The sender is "Forum", replies are not possible and a link opens the post. Users only get notices about posts that they may read. A mention, thank you or other notice caused by a user whom the recipient blocks in uddeIM is left out. While a notice about a topic is unread, more replies in that topic do not give another one. A full inbox gets no notices.

The options of the plugin "uddeIM Kunena" switch the notices on or off for the whole site, choose the kinds and set after how many days unread notices are deleted. On their settings page in uddeIM, users can switch the notices off for themselves or choose which of these kinds they want. Above the inbox, they can choose to see all messages, only private messages or only the notices. The e-mails of the forum do not change. Only with Kunena 8, users can choose on their settings page whether they also get the e-mail; the option "E-mail as well, by default" is the choice at the start.

## Two Forum links after a menu repair

"Restore Kunena Menu" in the Kunena tools (7.1.3) makes the forum menu again with new IDs. The older "Forum" link in the main menu is not updated and points to a menu item that no longer exists. On another day a second "Forum" link is added next to it.

Fix it in **Menus > Main Menu**: move the "Forum" link with the old target to the trash and publish the new one. This plugin does not use fixed menu item IDs.
