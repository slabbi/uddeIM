# uddeIM – frequently asked questions

[Back to the main page](../README.md) · [Installation and upgrade](INSTALL%20AND%20UPGRADE.txt) · [Changelog](CHANGELOG.txt) · [Screenshots](../docs/screenshots/README.md) · [Information for developers](../DEVELOPER/API.md)

This FAQ is for uddeIM on Joomla 5 and 6. It describes the next release, which is still in development; uddeIM 5.6.3 differs in places. It replaces the FAQ of 2017 for Joomla 1.0 to 3. That version is still available as a historical document: [FAQ of 2017 (PDF)](../legacy/MANUALS/FAQ.pdf).

Names of settings are given as **tab > setting**. You find them in the Joomla administrator under Components > uddeIM > Settings. The search field there finds a setting by its name or description, also by the name of the tab that it was on before.

**Contents**

- [Installation and access](#installation-and-access)
- [E-mail notifications](#e-mail-notifications)
- [Pop-ups, modules and plugins](#pop-ups-modules-and-plugins)
- [Settings per user](#settings-per-user)
- [Writing messages](#writing-messages)
- [Contact lists, system messages and blocking](#contact-lists-system-messages-and-blocking)
- [Attachments](#attachments)
- [Messages from visitors](#messages-from-visitors)
- [Moderation and spam](#moderation-and-spam)
- [Deleting messages and maintenance](#deleting-messages-and-maintenance)
- [Privacy and encryption](#privacy-and-encryption)
- [Appearance and language](#appearance-and-language)
- [Community Builder and Kunena](#community-builder-and-kunena)
- [Problems](#problems)

## Installation and access

### How do I install or upgrade uddeIM?

See [Installation and upgrade](INSTALL%20AND%20UPGRADE.txt). It also tells which versions can be upgraded directly.

### Do I need Community Builder or Kunena?

No. uddeIM works on its own. Both can be connected if you use them.

### Do I need a menu item?

Yes. Create a menu item of the uddeIM component, also if you only use the modules. uddeIM uses it for the addresses of its pages. If you do not want to show the item, put it in a menu that is not displayed. Set its access to Registered, unless visitors may write messages too.

### How do I show users what is new for them?

The page **My overview** shows, for the user who is logged in:

- the newest conversations, with the number of new messages;
- the newest messages in the inbox that the user flagged with a star, when "Allow message tagging" is on;
- unread notices, for example of the forum, or of JEM and HikaShop with [their add-ons](../docs/add-ons.md);
- new replies in topics of Kunena that the user is subscribed to, in the block **Forum: new replies**;
- requests and connections of Community Builder. A request can be accepted or declined on the page.

![The page My overview with messages, notices, topics of the forum and connections](../docs/screenshots/overview.png)

A part is left out when its extension is not on the site. The envelope at a name opens a short form on the page, or the window of [uddeIM Chat](../docs/add-ons.md#chat-window) when that is on. A green dot shows who is online, when "Show online status" is on. On a phone, requests come first and the lists are shorter, with a link to the rest. Of the flagged messages, a phone only shows the number, with a link.

There are two ways to open the page, and you can use both:

- Create a menu item for uddeIM and choose **My overview** as the page to display. This can also be the page where users arrive after they log in.
- Switch on **My overview in the menu** in the settings of uddeIM, tab **Display**. It is off by default. When it is on, users can hide the page from the menu in their own settings, under **More settings**.

With the button **Adjust** on the page, users choose which blocks they see and whether each block has 3, 5 or 10 lines. They see the result at once, and uddeIM remembers their choice. The messages are always there. In the settings of uddeIM, tab **Display**, group **My overview**, you choose where everybody starts. Switch off **Users can adjust My overview** to have the same page for everybody.

The page needs more database queries than the inbox. Blocks that are off need none.

### Do I still need the premium plugins?

No. Public frontend, RSS, attachments, postbox, reported messages and message control are part of the component. Do not copy old premium files over it.

### What is the postbox?

An alternative to the separate inbox and outbox. It shows the conversations per user. Turn it on with **Display > Enable Postbox**.

### How do I search in my messages?

Use the search field above the messages in the inbox, outbox, archive or postbox. uddeIM searches the text and the name of the other user, only in your own messages. All words must occur. The search stays on in the other lists until you select **Clear**.

The text of a message that is encrypted with a password cannot be searched; such a message is only found by name. Messages in the trash are not searched. An administrator can turn the search off at **Display > Enable message search**.

## E-mail notifications

### Why does uddeIM not send e-mails?

Check these points in this order:

1. **E-mail > Send e-mail** must be on. It is off after a new installation, so that you can test first.
2. **E-mail > Allow e-mail notification** must be on.
3. The user must have turned on notifications. See [Settings per user](#settings-per-user).
4. **E-mail > E-mail sender address** must be a complete, existing address, such as `messages@example.com`. New installations start with the address of the Global Configuration of Joomla. Older installations can still have `webmaster`, which is not complete.
5. **E-mail > Mailsystem**: choose "use Joomla Mail" if Joomla sends its mail through SMTP. New installations start with this choice. Test the mail settings of Joomla itself in System > Global Configuration > Server.
6. Look in the spam folder of the recipient.

With **Components > uddeIM > Dashboard > E-mail templates > Send test e-mail** you send the e-mail on that page to yourself. This also works while **Send e-mail** is off. If it fails, the reason is in `uddeim.errors.php` in the log folder of Joomla.

![The E-mail tab of the settings, with Send e-mail turned off](../docs/screenshots/faq-email-settings.png)

### How do I turn on notifications for all users?

**E-mail > Default for e-mail notification** applies to users who have no settings of their own yet. uddeIM creates those settings when a user opens the inbox for the first time, or earlier when a message arrives. For existing users, change them on the page User settings.

### Can the e-mail contain the message itself?

Yes, with **E-mail > E-mail contains message**. The message then leaves your site in a normal e-mail. The default is off. The text of a message with a password is never in the e-mail.

### Someone got an e-mail, but there is no new message. Why?

It can be a reminder about older unread messages (**E-mail > Forgetmenot e-mail**), or the sender recalled the message before it was read.

### When does uddeIM send reminders?

Turn on **E-mail > Forgetmenot e-mail** and choose the number of days. A user with an older unread message gets a reminder, and another one after the same number of days if nothing was read. The scheduled task (see [When does uddeIM delete messages?](#when-does-uddeim-delete-messages)) sends at most 100 reminders per run, and starts with the users who waited longest. On a site with many users, let this task run more often than once a day. When there is no working task, opening the inbox sends at most 25 reminders per hour.

### Why does a reply to the e-mail not reach the sender?

uddeIM does not disclose the e-mail address of the sender. The reply address is the address of the recipient, so a reply comes back to the recipient. Answer in uddeIM instead.

### How do I change the look of the e-mails?

Open **Components > uddeIM > Dashboard > E-mail templates**. The example in the middle is the real e-mail, and shows every change at once. Choose a style:

- **Follow the website**: the colour and the logo come from the template of your website. This works with Cassiopeia and its child templates. Other templates store their colours in their own way, so choose **Own style** for those.
- **Own style**: your own colours, corners and font.
- **Plain text**: without layout, as in earlier versions.

After a new installation the e-mails follow the website. An update keeps plain text until you choose another style.

![The page E-mail templates: the kinds of e-mail, a live example, and the style](../docs/screenshots/faq-email-look.png)

- Every e-mail also contains the plain text, for mail programs that do not show HTML.
- Use a PNG, JPG or GIF image as logo. Many mail programs do not show SVG.
- Not every mail program shows the same. The older Outlook for Windows has no round corners, and Outlook often shows the logo only after the reader allows images. Gmail and Outlook can choose their own colours in dark mode.
- A Joomla template can change the HTML: copy `/components/com_uddeim/layouts/mail/message.php` to `/templates/<your template>/html/layouts/com_uddeim/mail/message.php`.

### Can I change the text of the e-mails?

Yes. Open **Components > uddeIM > Dashboard > E-mail templates** and click a text in the example, or open the tab **Texts**. Choose the language, type your text, and click a placeholder to insert it, such as the name of the sender. **Restore standard texts** brings back the texts of uddeIM. An update keeps your texts.

![The tab Texts, with placeholders to click](../docs/screenshots/faq-email-texts.png)

uddeIM uses the texts of the language in which the website is shown to the person who causes the e-mail, so change the texts for every language of your website. E-mails with layout and plain text e-mails have their own texts. Only the subject is shared.

**Language overrides** of Joomla keep working too, for the client **Site**. The page E-mail templates shows them as the standard text. These are the constants, with `\n` for a new line:

| Text | Used for |
| --- | --- |
| `COM_UDDEIM_EMN_SUBJECT` | Subject |
| `COM_UDDEIM_EMN_BODY_NOMESSAGE` | Notification without the message |
| `COM_UDDEIM_EMN_BODY_WITHMESSAGE` | Notification with the message |
| `COM_UDDEIM_EMN_FORGETMENOT` | Reminder about unread messages |
| `COM_UDDEIM_EMN_BODY_PUBLICWITHMESSAGE` | Answer to a guest |
| `COM_UDDEIM_BODY_SPAMREPORT` | Reported message, to the administrators |
| `COM_UDDEIM_SUBJECT_SPAMREPORT` | Subject of the e-mail about a reported message |

They can contain `%you%` (recipient), `%user%` (sender, not in the reminder), `%site%` (name of the site) and `%livesite%` (address of the site). The three body texts also accept `%msglink%` (link to the message; the standard texts use it), and the notification with the message and the answer to a guest accept `%pmessage%` (the message). The e-mail about a reported message has `%fromuser%` (sender of the message), `%touser%` (user who reported it) and `%reason%` instead of `%user%`. In an e-mail with layout the message gets its own box, and the button replaces a line with only `%msglink%`.

### How does the RSS feed work?

Turn it on with **System > Enable RSS**. Users then find a personal address on their settings page in uddeIM. Anyone who has this address can read the messages in the feed, so it must stay secret. The address changes when the user changes the password.

The feed shows unread messages. Add `&showall=1` to the address for all messages in the inbox.

## Pop-ups, modules and plugins

### How do I show a pop-up for new messages?

1. Turn on **E-mail > Popup notification**.
2. Install and publish the module `mod_uddeim`.
3. In the module, set **Notification > Notify of new messages** to Yes.
4. The user must have turned on pop-ups. **E-mail > Popup notification by default** sets this for users without settings of their own.

A new message is announced once. The browser remembers this, so the pop-up does not come back on every page. It does not appear on the pages of uddeIM itself. With **Not in these extensions** in the module, you can also switch it off for other extensions, such as a shop.

With **Automatic refresh**, the module also looks for new messages while the page stays open. It stops when the page is not visible, and when the user has not used the page for as long as a session lasts in the global configuration of Joomla.

### How do I show only an icon with the number of new messages?

Select the layout "icon" on the tab **Advanced** of the module `mod_uddeim`. It fits in the menu bar of most templates. The older module Simple Notifier keeps working, but it is no longer developed.

A Joomla template can change both layouts with a normal override in `html/mod_uddeim`.

### Can I show the pop-up without the module?

The module must be published, but it can be invisible: set "Only notifications" to Yes in the module.

### Why is there no sound?

Many browsers block sound until the visitor has clicked somewhere on the page.

### Can I publish a module twice?

Yes, also on the same page. With two copies of `mod_uddeim` on one page, only the first one shows the pop-up.

### Which numbers does the statistics module show?

They are estimates. uddeIM does not keep a separate count. The module derives the numbers from the message IDs and the dates of the messages that are still stored.

### How do I link to a user from an article?

Install and enable the plugin `plug_uddeim_contentlink`. In the editor, choose **uddeIM message link** (with TinyMCE under **CMS Content**), search for the user and insert the link. You can also type one of these codes in the article:

```text
{pmslink:id=123}
{pmslink:username=jane}
{pmslink:realname=Jane Doe}
{pmslink:username=jane,Write to Jane}
```

A click opens a short form in a window, so the user stays in the article. The plugin options can also show the form in the page, below the link, or open the full form of uddeIM. Guests and users who have to solve a CAPTCHA always get the full form.

The plugin options can hide the button in the editor. Authors who cannot manage users only find the users that uddeIM shows them.

If the user does not exist or is disabled, only the text appears, without a link.

Without a text, an envelope icon appears. Visitors who are not logged in see nothing, unless the public frontend is on. If several users have the same real name, use the ID or username.

### How do I show a button to write to the author of an article?

Set **Button to write to the author** in the options of the plugin `plug_uddeim_contentlink`. The button appears below the title or below the article, on the page of each article. You do not have to change the articles.

There is no button when the article does not show its author or has an author alias, when the author is disabled, when the user may not write to the author because of the groups, or when the visitor is the author. To leave out the button for one article, a category or a menu item, hide the author there. Visitors who are not logged in only see the button if the public frontend is on and the author accepts messages from visitors.

![A Joomla article with the button Send the author a message below the text](../docs/screenshots/contentlink-article.png)

A template can replace the button with the file `html/plg_content_uddeim_contentlink/author.php`.

### Can authors get a notice when their article is published?

Yes, set **Notice when an article is published** in the options of the plugin `plug_uddeim_contentlink`. It is off by default. The author then gets a notice in the inbox, in the own language and with a link to the article. This is useful on sites where members send in articles and somebody else checks them.

It works in the list of articles, in the form of an article and with the workflows of Joomla. If the article starts on a later date, the notice tells that it is approved and when it appears. There is no notice about articles that you publish yourself, and an article that is published for the second time gives no new notice.

![The inbox of an author with a notice about a published article and one about an approved article](../docs/screenshots/contentlink-article-notice.png)

### How do I show a button to write to a contact of Joomla?

Set **Button at contacts of Joomla** in the options of the plugin `plug_uddeim_contentlink`. The button appears below the name or at the end of the page, on the page of each contact.

There is no button when the contact is not linked to a user, when this user is disabled, when the visitor may not write to this person because of the groups, or when the visitor is this person. Visitors who are not logged in only see the button if the public frontend is on and this person accepts messages from visitors. The contact form of Joomla, which sends an e-mail, does not change.

![The page of a contact with the button Send a message below the name](../docs/screenshots/contentlink-contact.png)

A template can replace the button with the file `html/plg_content_uddeim_contentlink/contact.php`.

### How do I show a button to write to the organiser of an event in JEM?

Set **Button at events of JEM** in the options of the plugin `plug_uddeim_contentlink`. The button appears at the end of the page of each event, for example "Send Jane a message". You do not have to change JEM. Choose who receives the message:

- **To the creator of the event**: the user who made the event.
- **To the contact persons, otherwise to the creator**: each contact person of the event who is linked to a user in the Contacts component gets a button. If there is no such person, the message goes to the creator.

The event must show this person: see the settings for the creator and the contact in JEM, for all events or for one event. A creator with an alias gets no button. Visitors who are not logged in only see the button if the public frontend is on and the recipient accepts messages from visitors.

![An event in JEM with the contact person and the button Send Sophie Turner a message](../docs/screenshots/contentlink-jem.png)

Tested with JEM 5.0.2 and 5.1.0 beta 9 on Joomla 5 and 6.

A template can replace the buttons with the file `html/plg_content_uddeim_contentlink/event.php`.

## Settings per user

### What can users set themselves?

That depends on what you allow: e-mail notifications, pop-ups, autoresponder, autoforwarding, messages from visitors, blocked users, and [notices of the Kunena forum](#users-get-messages-from-forum-what-are-these).

![The settings page of a user in uddeIM](../docs/screenshots/modern-settings.png)

### Can an administrator change the settings of a user?

Yes, in Components > uddeIM > User settings. Search for the user and click the name. There you can also moderate a user, lock the mailbox or bring messages back from the trash. The page starts with the users who are locked or moderated, or who have an autoresponder or autoforwarding.

![The page User settings in the administrator](../docs/screenshots/faq-user-settings.png)

![The page of one user, with messages, notifications and access](../docs/screenshots/faq-user-check.png)

### What does "Back to the defaults" do?

It removes the settings of the selected users, not their messages. The defaults of your site apply to them again. To do this for more users than one page shows, select all users on the page and then choose "Select all ... users".

## Writing messages

### Is there a subject field?

No. uddeIM messages have no subject.

### Two users have the same name. How do I choose the right one?

uddeIM asks for the name with the username, for example `Jane Doe (jane2)`. You can also show usernames instead of real names with **Display > Show realnames**.

### How do I hide users from the list?

Use **Display > Hide users from userlist** for user IDs, or **Display > Hide from "All users" list** for groups. This only hides the names; the users can still receive messages. Visitors who are not logged in never see a list of users.

### Which formatting can I use?

**Messages > Allow BB code tags** decides:

| Setting | Tags |
| --- | --- |
| font formats only | `[b]`, `[i]`, `[u]`, `[color=#336699]`, `[size=1]` to `[size=7]`, `[ul]`, `[ol]`, `[li]` |
| yes | Also `[url]`, `[url=https://example.com]text[/url]`, `[topurl]` (opens in the same window), `[img]` and `[img size=120]` |

The buttons above the message add the most used tags: select the words and click a button. Click again to remove the tags. Ctrl+B, Ctrl+I and Ctrl+U work too.

Text between `<` and `>`, such as `<jane@example.com>` from an e-mail program, stays in the message without these signs. HTML tags are removed.

If links or images show their tags as text, the setting is on "font formats only". When the setting is off, uddeIM removes the tags from new messages; older messages then show them as text.

### What does "Show recipients" do?

If you send one message to several users, uddeIM can add a line with the names of all recipients. Turn it on with **Messages > Button "Show recipients"**.

### Can I recall a message?

Yes, from the outbox, as long as the recipient has not read it.

## Contact lists, system messages and blocking

### Who can see a contact list?

| Type | Visible to |
| --- | --- |
| Normal | The owner |
| Global | All users who may use contact lists |
| Restricted | The members of the list |

Only administrators can create global and restricted lists. **Messages > Enable contact lists** decides who may use lists.

### How do I send a message to all users or to a group?

Turn on **Messages > Allow sending system messages**. Then choose "[Create system or general message]" on the compose page. You can send it to all users, special users, administrators or the users who are online. To choose a user group of Joomla as well, turn on **Messages > Show Joomla groups**. Users cannot reply to a system message; they can reply to a general message.

These messages do not appear in your outbox, because uddeIM stores one copy per recipient. On a large site, sending can take longer than PHP allows. In that case, send to smaller groups or raise `max_execution_time`.

### Does uddeIM send a welcome message to new users?

Yes, if you want. Enable the plugin "User - uddeIM" (`plug_uddeim_user`) and turn on **Welcome message** in its options. A new user finds the message in the inbox at the first login. If the account must be activated first, the message comes after the activation. This also works for accounts that an administrator makes. Existing users get nothing.

![The welcome message that a new user finds in the inbox](../docs/screenshots/welcome-message.png)

The inbox shows the first line of the message. You can write your own text, with `{name}`, `{username}`, `{sitename}` and the formatting codes of uddeIM. Without a text, users get a standard text in their own language. The message comes from the system, so users cannot reply to it.

The same plugin also cleans up the uddeIM data when you delete an account; see [What happens to the messages when I delete a user?](#what-happens-to-the-messages-when-i-delete-a-user)

### How does a user block someone?

Open a message of that person and choose "block user". The settings page of the user shows the list and can unblock users. **Blocking > Enable blocking system** must be on. Administrators cannot be blocked.

### Why can I still write to a group that I blocked?

**Blocking > Blocked groups (registered users)** only applies to ordinary registered users. Administrators and special users can always write to all groups. Test with an ordinary account.

### How do I decide who may write to whom, and how often?

Use the table **Blocking > Rules per user group**. For each group of registered users you choose to which groups the members may write, and how many messages they may send per day. For example, members write to their own team and the board, and new members send at most 10 messages per day.

![The table with rules for the groups Registered, Board and New members](../docs/screenshots/group-rules.png)

- A group without its own choice follows the group above it. Without any rule, nothing changes.
- A user who is in a group and also in a group below it gets the rule of the lower group. A user in groups next to each other gets everything that one of these groups allows.
- With **Always allow replies**, users can answer a message that they received, also when they may not send a new message to that group.
- A message to three users counts as three messages. Replies count too, a copy to yourself does not. The day starts at midnight in the time zone of the site.
- A message that waits for approval counts, also when an administrator deletes it. Automatic replies, automatic forwarding, system messages and notices from the forum do not count.
- The rules are for ordinary registered users. Special users and administrators can always write.
- An automatically forwarded copy follows the same rules: it is left out when the sender may not write to the user who gets the copy.
- **Blocked groups** still applies, whatever the table says. There is one exception, for sites with Community Builder: with **Unblock CB connections** on, a member can write to somebody in a blocked group who has this member as a connection. The exception does not apply to this table. If members can connect without approval (**Mutual Consent** off in Community Builder), they can give themselves this exception, so switch **Unblock CB connections** off then.

## Attachments

### Why can nobody send attachments?

Turn on **Messages > Enable file attachments** and select at least one group in **Allowed groups**. Also check **Extensions allowed** and **Max. file size**. The size is in bytes and the default is 16384 (16 KB), which is too small for most photos. For example, 2097152 is 2 MB. The limits of PHP apply too.

![The settings for file attachments](../docs/screenshots/faq-attachments.png)

### Where are the files, and are they protected?

In `/images/uddeimfiles`, unless you move them. The safest place is a folder outside the website: choose it in Components > uddeIM > Maintenance, and uddeIM moves the existing files along.

For the standard folder: on Apache the file `.htaccess` in that folder blocks direct access; uddeIM checks who may download a file. Other web servers, such as nginx, ignore `.htaccess`. Block the folder in the configuration of the server, for example on nginx:

```nginx
location ^~ /images/uddeimfiles/ { deny all; }
```

### Should I turn on "Unprotected file downloads"?

Normally not. uddeIM then links straight to the file, and everybody who knows the address can download it, also without logging in. The links only work if the server allows direct access to the folder; with the `.htaccess` file in place they give error 403.

## Messages from visitors

### Can visitors write to my users?

Yes:

1. Turn on **Public > Enable public frontend**.
2. Set the access of the uddeIM menu item to Public.
3. Each user decides on the uddeIM settings page to receive messages from visitors. **Public > Public frontend default** sets this for users without settings of their own.
4. Give visitors a link to the user, because the form is always for one user. For one fixed user, you can use a [contact form](#can-i-make-a-contact-form-with-uddeim). The plugin `plug_uddeim_contentlink` can show a button at the articles, contacts and events of a user. You can also make a link yourself: `index.php?option=com_uddeim&task=new&recip=123`, with the ID of the user.

A new installation asks visitors for a captcha and an e-mail address. On an older site, turn on **Blocking > Captcha spam protection** and **Public > Email required** yourself. Also consider **Public > Moderate public users**. The settings page warns when the captcha is off for visitors.

### Can I make a contact form with uddeIM?

Yes, with a menu item of the type **uddeIM > Contact form**. Normally, all messages from this form go to one user, for example the administrator:

1. Turn on **Public > Enable public frontend**.
2. Create the menu item and choose the recipient on the tab **Contact form**. The access of the menu item must be Public.
3. If you want, enter a name for visitors, such as "Customer service", and a text above the form.

Visitors can also choose who gets their message, for example "Sales" or "Technical help". Turn on **Let visitors choose** in the menu item, and add a user and a name for each of the other recipients. Visitors only see the names that you enter. Users who are disabled are left out.

![The contact form with a name, an e-mail address, the choice Hire of the hall, a message and a security code](../docs/screenshots/contact-form.png)

The recipient gets the messages in the inbox, also if this user does not accept messages from visitors elsewhere. The form and its address do not tell visitors who it is. An answer does show the name of the user who writes it. For answers by e-mail, turn on **Public > Allow replies** and **Public > Email required**. The captcha, the limits and the moderation for visitors apply to this form too. Users who are logged in get the normal form for a new message to the recipient. If there are several recipients, they choose one first.

If the public frontend is off, or the recipient is disabled, the page tells visitors that the form is not available.

The contact form of Joomla itself sends an e-mail and does not store the message. Use that one if you only want e-mail or need extra fields. Use the form of uddeIM if you want to keep the messages in the mailbox, moderate them, or answer them from there.

### Can visitors see which users there are?

No. Visitors do not see a list of users, get no suggestions and cannot enter a name. Without a link to a user, uddeIM asks them to log in. If a user does not exist or does not want messages from visitors, they always see the same text.

The form does not show the name of the user either, so trying other IDs in the address gives no names. If you want the name in the form, use the username in the link: `index.php?option=com_uddeim&task=new&runame=jane`. The form then shows this username.

### How many messages can a visitor send?

By default one message per 30 seconds and at most 10 per hour. Change this with **Public > Pause between messages** and **Public > Maximum messages per hour**; 0 means no limit.

uddeIM recognises visitors by their IP address, so visitors who share an internet connection also share the limit. If your site is behind a proxy such as Cloudflare, turn on **Behind Load Balancer** in the Global Configuration of Joomla. Otherwise all visitors can seem to have the same address.

### Can visitors send attachments?

No.

### Can I reply to a visitor?

Yes, if **Public > Allow replies** is on and the visitor entered an e-mail address. The reply is sent by e-mail.

## Moderation and spam

### How do I check messages before they are delivered?

Turn on moderation for new users (**Blocking > Moderate new users**), for visitors (**Public > Moderate public users**) or for one user on the page User settings. The messages wait in Components > uddeIM > Message Control Center until you deliver or delete them.

![The Message Control Center with two waiting messages](../docs/screenshots/faq-message-control.png)

### How do users report a message?

With the link "Report message" (**Blocking > Report message link**). The user chooses a reason: spam, inappropriate, threat or something else. You find the reports in Components > uddeIM > Reported messages, with the text and the attachments of the message. The sender does not see that a message was reported.

![The page Reported messages with tabs for new reports, reports in progress and handled reports](../docs/screenshots/faq-reported-messages.png)

With the buttons below a report you mark it as in progress or handled, remove the report, or delete the message, also at the recipient. The menu "Actions" does this for several reports at once. A message with a password cannot be read by administrators, so its text is not shown.

Administrators can get an e-mail about a report. It never contains the text of the message, and one user can cause at most five of these e-mails per hour.

Attachments are always downloaded, never opened in the browser. Programs, scripts and web pages are blocked, and other files are checked again before the download. This is not a virus scan.

### Can I change the reasons for a report?

Yes, with **Blocking > Reasons to report a message**. Separate the reasons with a semicolon. `SPAM`, `INAPPROPRIATE`, `THREAT` and `OTHER` are translated into the language of the user. Remove the ones you do not need and add your own, for example `SPAM; THREAT; Fake profile`. Your own reasons are shown exactly as you type them, in every language.

### Can administrators read all messages?

Not in uddeIM. In the administrator they see the text of two kinds of messages: messages that a user reported, and messages that wait for approval. Turn off **Blocking > Administrators can read held messages** to hide the text of the second kind.

Somebody with access to the database can read messages that are stored without a password.

### How long are reports kept?

A report holds a copy of the message. Handled reports are deleted after 30 days, see **Deletion > Handled reports kept for**. Reports that are not handled stay until you handle or remove them.

### Can uddeIM hold suspicious messages?

Yes. A suspicious message is not delivered yet. It waits on the page Reported messages, where you see why it was held, and you deliver or delete it. uddeIM never deletes a message by itself. The sender sees that the message waits for approval. All checks are off by default, on the tab **Blocking**:

- **Hold messages with unwanted words**: words of the badwords filter. When this is off, such a message is refused.
- **Hold messages with many links**: more links than the number you enter.
- **Hold the same text to many users**: the same text to more users than the number you enter, within one hour. Texts of fewer than 20 characters are not checked.
- **Hold messages of a reported sender**: when the number of different users you enter have reported this sender. It ends when you mark the reports as handled.

Good numbers to start with are 3 links, 10 users with the same text and 3 reports. Messages of administrators are never held. A message with a password cannot be read by an administrator, so uddeIM asks the sender to send it without a password. The checks run on your own site, no text is sent to another service.

### What else helps against spam?

- a captcha, on the tab Blocking
- a pause between two messages: **Blocking > Timedelay**, and for visitors **Public > Pause between messages**
- a maximum for visitors: **Public > Maximum messages per hour**
- a waiting period for new accounts: **Blocking > Days to wait**
- a maximum number of messages per day for a user group: **Blocking > Rules per user group**
- a maximum number of recipients: **Messages > Max. recipients**
- a list of words that are not allowed: **Blocking > Badwords filter**

The captcha also applies to the Quick Message form of the Community Builder plugin. The badwords filter applies to visitors too. Their pause and their maximum per hour are on the tab Public.

### A visitor sees "it looks like an automatic message". Why?

The form was sent within five seconds, or a hidden field that only robots use was filled in. The text stays in the form. After a few seconds the visitor can send it again. This check is always on and needs no other service.

## Deleting messages and maintenance

### When does uddeIM delete messages?

The periods are on the tab Deletion. Messages in the archive are not deleted automatically. After the period, messages disappear from the trash; the clean-up then removes them from the database. A Joomla scheduled task does this once a day. New sites have this task; on other sites, choose **Set up the scheduled tasks** in Components > uddeIM > Maintenance. It needs the plugin `plug_uddeim_task`.

When there is no working task, the inbox takes over, at most once an hour. **Deletion > Deletions invoked** decides who starts that: an administrator or any user who opens the inbox. With "by a Joomla scheduled task" or "manually" the inbox never cleans up. In Maintenance you can always clean up at once.

### A user deleted messages by mistake. Can I restore them?

Yes, as long as they are still in the database: Components > uddeIM > Maintenance > Check one user.

### What does "Check and repair the database" do?

It first shows a report: messages and settings of users who no longer exist, wrong dates and leftover files, and whether the database can store emoji. Then you choose what to repair. You can uncheck single users, and click a user to see more. Make a backup first.

![The report of Check and repair the database, with users that can be unchecked](../docs/screenshots/faq-check-database.png)

### What happens to the messages when I delete a user?

They stay in the database until you run a repair. The optional plugin `plug_uddeim_user` cleans up directly when the Joomla account is deleted. Messages in the mailboxes of other users stay.

## Privacy and encryption

### Can an administrator read messages?

uddeIM has no page to browse the mailboxes of users. An administrator does see reported messages and messages that wait for approval, except when they are encrypted with a password. Someone with access to the files and the database can read more; see the next question.

### A user asks for a copy or the removal of personal data. What can I do?

Joomla handles such requests at **Users > Privacy**. Enable the optional plugin "Privacy - uddeIM" (`plug_uddeim_privacy`), then uddeIM takes part:

- **Export:** the file of Joomla also contains the messages that the user sent and received, the settings, the contact lists, the blocked users and the reports by the user. Attachments are listed by name. The text of messages that are encrypted with a password is not included, because uddeIM does not know the password.
- **Removal:** the settings, contact lists and blocks are deleted and the mailbox is emptied. Messages that the user sent stay in the mailboxes of the recipients, with the text that Joomla puts in place of the name of the user.

Joomla finds a guest by the e-mail address that the guest entered with a message. A removal deletes this name and address from the messages.

The clean-up of messages deletes emptied messages from the database after the other user has deleted them too.

### Can users download their messages?

Yes, turn on **Allow download** on the tab Archive of the settings. Users then find **Download my messages** on their settings page. They choose all, received, sent or archived messages, as a web page to read and print or as a table (CSV) for a spreadsheet. The file of a large mailbox can be large, so they can also choose a period with a first and a last date.

The archive has a button to download the selected messages, and one to send them to yourself by e-mail.

With the setting **Check before a download**, uddeIM first asks for the password of the account. It is off by default. A user who logs in with another service and has no password can get a code by e-mail instead, if uddeIM may send e-mail. After that, downloads are possible for 10 minutes. After five wrong attempts, the user has to wait 15 minutes.

You can also choose that users always get a code by e-mail. As long as uddeIM may not send e-mail, "Always a code" asks for the password.

Messages in the trash are not included, attachments are listed by name, and the text of messages that are encrypted with a password is left out. The file itself is not encrypted.

### Can I see what administrators and users did?

Yes, in the action log of Joomla: **Users > User Actions Log**. Enable the optional plugin "Action Log - uddeIM" (`plug_uddeim_actionlog`). Its options choose what is logged:

| Option | Default | What is logged |
| --- | --- | --- |
| Actions of administrators | Yes | Changed settings and e-mail templates, delivered and deleted messages, handled reports, downloaded attachments of reported messages, changed user settings, maintenance, and messages to all users or a group |
| Reports and blocks by users | Yes | A user reports a message or withdraws the report, and blocks or unblocks another user |
| Forwarding and autoresponder | Yes | A user turns one of these on or off |
| Sent messages | No | Who sent a message to whom, and when |

![The action log of Joomla with changed settings of uddeIM, a handled report, a blocked user and a reported message](../docs/screenshots/action-log.png)

The log never contains the text of messages, passwords or the values of settings. It does contain usernames, also after an account was deleted. "Sent messages" shows who is in contact with whom: tell your users about it before you turn it on.

Joomla keeps the log until you delete it. The Joomla scheduled task "Delete ActionLogs" removes old entries.

### Which encryption should I choose?

| System > Use encryption | Meaning |
| --- | --- |
| None | Messages are readable in the database |
| Obfuscate messages, Base64 encoded | Only prevents reading by accident; no real protection |
| Encrypt with password, OpenSSL and password | The sender chooses a password and must give it to the recipient. |
| Secure (key file on this server) | New messages cannot be read from a copy of the database alone |

"Secure" needs the file `uddeim-key.php`. Keep a copy of it: without this file nobody can read the messages. Read "Secure message storage" in [Installation and upgrade](INSTALL%20AND%20UPGRADE.txt) first.

None of these choices is end-to-end encryption. A change applies to new messages only. Attachments are never encrypted.

### Old messages show unreadable text. What can I do?

They were probably stored with another key. Enter that key at **System > Add an old key**.

### Does uddeIM contact other servers?

Only if you turn on functions that need it. With **Integration > gravatar enabled**, browsers load pictures from gravatar.com. With the choice reCaptcha, visitors contact Google.

### Does uddeIM store IP addresses?

No. For the limits for visitors, uddeIM stores a code that is made from the IP address with the secret key of the site. The address cannot be read from it. Codes older than one hour are deleted at the next message of a visitor or the next clean-up.

## Appearance and language

### How do I change the look?

Choose a template with **Display > uddeIM Template**. The styles are in `/components/com_uddeim/templates/<template>/css/uddeim.css`, and those of the modules in `uddemodule.css`. To make changes, copy a template to a new folder and choose the copy, because an update overwrites the included templates.

A new installation starts with the template **modern**. An upgrade keeps the template that you had, for example `default`.

The template **modern** has a layout like a mail app: the list and the message are next to each other, and on a phone each has its own page. It shows the avatars that you choose with **Integration > Show thumbnails**, and coloured initials for users without one. The colours follow the Joomla template. It becomes dark when the Joomla template uses the dark mode of Bootstrap.

![The template modern with the list of messages next to the open message](../docs/screenshots/modern-message.png)

On a wide screen, each user can also show the list over the full width, with one line for each message. Two buttons above the messages change the view, and uddeIM remembers the choice. Choose how the list looks for users who did not choose yet with **Display > View of the list of messages**.

A uddeIM template can also have its own HTML, as `modern` does. Put the pages in `/components/com_uddeim/templates/<template>/html/<page>` and shared parts in `/components/com_uddeim/templates/<template>/html/layouts`. For everything that is not there, uddeIM uses the normal files.

The modules follow the uddeIM template as well. With `modern` they have their own HTML, in `html/layouts/module`. To give the modules and the pages your own colour, add this to the CSS of your Joomla template: `:root { --uddeim-accent: #0b6e4f; }`.

Joomla template overrides give you more freedom, see the next question.

### Can I use the template overrides of Joomla?

Yes. Your changes are then part of your Joomla template, and an update of uddeIM does not overwrite them.

**The HTML of a page.** Go to **System > Site Templates**, open your template and choose the tab **Create Overrides**. Under **com_uddeim** you choose a page. Joomla copies its files to `/templates/<your template>/html/com_uddeim/<page>`, where you can change them. An override also replaces the HTML of the uddeIM template that you use. Joomla copies the normal files, so for the template `modern` copy the files from `/components/com_uddeim/templates/modern/html/<page>` to that folder instead. The shared parts of `modern` are in `/components/com_uddeim/templates/modern/html/layouts`.

| Page | Name |
| --- | --- |
| Lists of messages | `inbox`, `outbox`, `archive`, `trashcan` |
| Conversations | `postbox`, `conversation` |
| Read a message, enter its password | `message`, `password` |
| Report a message | `report` |
| Write a message or a system message | `compose`, `systemmessage` |
| Settings and help | `settings`, `help` |
| Contact lists | `userlists`, `userlist` |
| Pages for guests | `guestcompose`, `guestsent`; keep the hidden fields of the form |

**Parts that several pages share.** These are under **Layouts > com_uddeim** on the same tab. `navigation` has the menu, the filter and the bar below each page. Your copy is in `/templates/<your template>/html/layouts/com_uddeim`. The text that a visitor sees instead of a page, for example when a message is not available, is not on that tab. Copy `/components/com_uddeim/layouts/notice.php` to that folder yourself.

**Colours and other styles.** Add your rules to `user.css` of your Joomla template. To replace the whole style, make the file `/media/templates/site/<your template>/css/com_uddeim/uddeim.css`. To start with an included style, make this the first line:

```css
@import url("../../../../../../components/com_uddeim/templates/default/css/uddeim.css");
```

**Icons.** Put your icon in `/media/templates/site/<your template>/images/com_uddeim`, with the same file name as in `/components/com_uddeim/templates/<template>/images`, for example `menu_inbox.gif`. Always replace `staron.gif` and `staroff.gif` together, and also `new_im.gif` and `nonew_im.gif`. uddeIM does not use only one of the two.

**Other folder for some templates.** Templates that do not support child templates, such as Helix Ultimate, do not use `/media/templates/site`. Put the style in `/templates/<your template>/css/com_uddeim/uddeim.css` and the icons in `/templates/<your template>/images/com_uddeim`. The first line of the style is then `@import url("../../../../components/com_uddeim/templates/default/css/uddeim.css");`.

Remove your copy to go back to the standard version. After an update, compare your copies with the new files: Joomla shows changed files on the tab **Updated Files** of the template. Overrides do not change the modules and the pages in the administrator.

### Which languages are there?

English, German (formal), French and Dutch. uddeIM follows the language of Joomla and shows a text in English if there is no translation. The modules, plugins and add-ons have these languages too. The Community Builder plugins and the legacy Hooks plugin have English descriptions.

The texts are in normal Joomla language files. To add a language, for example Spanish, translate a copy of these files and save them as:

| Copy of | Save as |
| --- | --- |
| `/components/com_uddeim/language/en-GB/com_uddeim.ini` | `/language/es-ES/com_uddeim.ini` |
| `/administrator/components/com_uddeim/language/en-GB/en-GB.com_uddeim.ini` | `/administrator/language/es-ES/com_uddeim.ini` |
| `/administrator/components/com_uddeim/language/en-GB/en-GB.com_uddeim.sys.ini` | `/administrator/language/es-ES/com_uddeim.sys.ini` |

The last file has the texts of the administrator menu.

An update keeps them. A PHP language file that you added to an older version, such as `spanish.php`, is kept during the update and still works on the pages for your users. Texts that it does not have, and the administrator pages, are shown in English.

### Why does uddeIM show the wrong time?

uddeIM shows times in the time zone of Joomla: the one in the profile of the user, otherwise the one in **System > Global Configuration > Server > Website Time Zone**. This includes daylight saving time. **Date/time > Adjust timezone** no longer changes the times that are shown. If that setting was changed in the past, the time of older messages can be some hours off.

## Community Builder and Kunena

### How do I connect them?

See [Community Builder integration](../README.md#community-builder-integration) and [Kunena integration](../README.md#kunena-integration) on the main page.

### Kunena shows no link to send a private message. Why?

Enable the plugin "uddeIM Kunena". It is part of the installation package of uddeIM. It replaces the plugin "Kunena - UddeIM Integration", which came with Kunena up to version 7.1 and is no longer developed by the Kunena team. There is no link for guests, for yourself, for disabled or deleted accounts, for users who are banned in Community Builder, and for users to whom you may not write (**Blocking > Blocked groups** and **Rules per user group**).

### Kunena tells me to download "Kunena - UddeIM Integration". Do I need it?

No. After an update from Kunena 7.1 or 8.0 BETA1 to 8.0 RC1, the administrator shows this notice: "The plugin 'Kunena - UddeIM Integration' no longer comes with Kunena: it is now an add-on. Download the new version". You can ignore it. The plugin "uddeIM Kunena", which comes with uddeIM, replaces the older plugin.

1. Check at **System > Plugins** that "uddeIM Kunena" is enabled.
2. After the update to Kunena 8, you can uninstall "Kunena - UddeIM Integration" at **System > Manage > Extensions**. Your messages stay.

### Why is there no button "Private message" in a locked topic?

This is on purpose. In a locked topic, Kunena shows a notice instead of the buttons below a post, and the button of uddeIM stays away too. Administrators and the moderators of the category still see it, because Kunena shows them all buttons there. Users can still write to the author from the profile.

### What works in which version of Kunena?

| Function | Kunena 6.4 | Kunena 7.1 | Kunena 8 |
| --- | --- | --- | --- |
| Links and short form for private messages in topics and profiles | Yes | Yes | Yes |
| uddeIM inside the forum, with an Inbox item in the forum menu | Yes | Yes | Yes |
| The topic as a link in a message that is written from a post | Yes | Yes | Yes |
| A quote from the post in that message | Yes | Yes | Yes |
| Notices of the forum in the uddeIM inbox | No | Yes | Yes |
| Choice between private messages and notices above the inbox | No | Yes | Yes |
| Users choose which kinds of notices they want | No | Yes | Yes |

Kunena 8 has a few more kinds of notices than Kunena 7.1. See [the list](../integrations/kunena7/README.md#notices-of-the-forum-in-the-inbox). There are [pictures of both versions](../docs/screenshots/kunena.md#uddeim-inside-the-forum).

### Can users read their messages inside the forum?

Yes. Enable the plugin "System - uddeIM Modern for Kunena". In the settings of uddeIM, "Other extensions may read messages" must not be set to "No". It works with every uddeIM template. With the option "Look in the forum" of the plugin, the messages look like the forum or like the template `modern`. See [the settings](../integrations/kunena7/README.md#settings).

![The uddeIM inbox inside a Kunena 8 forum, with notices of the forum in the list](../docs/screenshots/kunena8-notices.png)

### Does the recipient see which post a private message is about?

Yes. A message that is written with the button "Private message" below a post starts with the title of the topic, as a link to that post. The list of messages shows the title too. The sender can switch this off in the form, with the checkbox "Add a link to". The button belongs to the plugin "System - uddeIM Modern for Kunena". A message from a profile has no link.

![A private message that starts with the title of the topic](../docs/screenshots/kunena8-message.png)

### Can users quote a forum post in a private message?

Yes. Select the words in the post, then click the button "Private message" below it. The form shows the quote, with a checkbox to leave it out. A quote has at most 500 characters, and only words that are in the post are sent. This also works with the window of uddeIM Chat.

![The short form for a private message, with the selected text of the post as a quote](../docs/screenshots/kunena-quote.png)

### Users get messages from "Forum". What are these?

Notices of Kunena, for example when somebody mentions or thanks the user, or replies in a topic that the user subscribed to. Users cannot reply to them. They only get notices about posts that they may read.

Above the inbox, users can choose to see all messages, only private messages or only the notices of the forum.

In the plugin "uddeIM Kunena" you can switch them off with "Forum notices in the inbox", or choose which notices users get. The e-mails of the forum do not change. Only with Kunena 8, users can choose on their settings page in uddeIM whether they also get the e-mail; the option "E-mail as well, by default" of the plugin is the choice at the start.

With "Hide outside the forum" in the same plugin, users keep the notices, but the inbox of uddeIM opens with only the private messages. The unread messages in the menu and the modules of uddeIM then do not count the notices. The choice "Forum" above the inbox shows how many are new. The link to the inbox in the forum itself still opens all messages, and its number counts them all. The option does nothing when the pages of uddeIM are inside the forum, or when uddeIM shows conversations: there, all notices together are one line.

Users decide for themselves too: with **Forum notices** on their settings page in uddeIM, they can switch the notices off or on, and choose which kinds they want, for example mentions but no thanks. This choice is only there when the notices are on in the plugin. See [the pictures](../docs/screenshots/kunena.md#notices-of-the-forum-on-or-off).

### Kunena 8 has its own inbox. Do I need it?

No. Leave the plugin "Kunena - Inbox" off when you use uddeIM. If both are on, users have two separate mailboxes, and a warning in the administrator tells you so. uddeIM does not switch the plugin of Kunena off, and does not copy its messages.

### Do I have to turn off the page cache of Joomla?

No. "System - Page Cache" only stores pages for guests, and the pages with an inbox in the forum or a security code are kept out of it. Another page cache, for example of a web server, a CDN or another extension, must not store pages of logged-in users.

### Community Builder shows two links, or messages arrive twice. Why?

Two private message plugins are active in Community Builder. Keep the one of uddeIM, and unpublish Community Builder's own plugin "Private Message System" in **Components > Community Builder > Plugin Management**. That plugin stores messages without the rules of uddeIM: a user can then write to somebody who blocks them, and the rules per user group do not apply.

## Problems

### "Something went wrong". Where do I find the cause?

Visitors and members only see this short text. If you are logged in on the site as a Super User, you see the technical details below it. They are also in the file `uddeim.errors.php` in the log folder of Joomla, normally `/administrator/logs`. This file also tells you why an e-mail could not be sent, or why a uddeIM module is missing from the page.

With **System > Global Configuration > Debug System** turned on, Joomla shows its own error page instead, to all visitors. Turn it off again after your test.

### "This message is not available"

The message was deleted or belongs to another user. Check that you are logged in with the right account. If it happens with every message, turn off extensions that change addresses (SEF), clear the Joomla cache and try again.

### A page looks wrong after an update

Refresh the page without the browser cache (Ctrl+F5). The package updates the modules and plugins too. uddeIM Chat and the add-ons have their own lines in **System > Update > Extensions**. Update the Community Builder plugins in the plugin management of Community Builder.

### The captcha shows no picture

PHP needs the GD extension with FreeType. Ask your hosting provider, or choose another service at **Blocking > Captcha service**.

### Name suggestions do not work while typing

Check that **Display > Use autocomplete** is on. If it is, turn off "Debug System" in Joomla and look for errors in the console of the browser: another extension may add text to the answer of the server.

### Emoji disappear or show as question marks

Open Components > uddeIM > Maintenance and check the database. If needed, make a backup and choose "Update database for emoji".

### uddeIM makes my site slow

These functions need extra database queries: **Display > Show counters**, sorting and filtering, the online status, pictures in lists, and the mailbox and statistics modules. Turn off what you do not need, and let only administrators start the clean-up.

### My question is not here

Search the [issues](https://github.com/slabbi/uddeIM/issues) or open a new one. Give your Joomla, PHP and uddeIM versions and the steps that lead to the problem. Do not include passwords, message texts or personal data.
