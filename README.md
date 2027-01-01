# uddeIM – Private Messaging for Joomla

![uddeIM logo](components/com_uddeim/site/templates/images/uddeim_logo.png)

<a href="docs/screenshots/README.md"><img src="docs/screenshots/modern-message.png" alt="The uddeIM inbox on a Joomla site, with the list of messages next to the open message" width="300" align="right"></a>

uddeIM (udde Instant Messages) is a private messaging extension for the Joomla content management system. It allows users to exchange messages directly within a website and offers optional modules and integrations with Community Builder, the Kunena forum and the event calendar JEM.

[Download uddeIM](https://github.com/slabbi/uddeIM/releases) · [Screenshots](docs/screenshots/README.md) · [Documentation](#documentation-and-support) · [FAQ](README/FAQ.md) · [Issue tracker](https://github.com/slabbi/uddeIM/issues)

## Features

For users:

- Send, receive, reply to and forward private messages, with formatting, emoji and optional attachments.
- Inbox, outbox and trash, with an optional archive, or conversations per user.
- Search in the text and names of your own messages, and [download them](README/FAQ.md#can-users-download-their-messages) as a file.
- Contact lists, blocking users, an autoresponder and automatic forwarding.
- Notices of new messages by e-mail, in a module or as a pop-up.
- [My overview](README/FAQ.md#how-do-i-show-users-what-is-new-for-them): one page with everything that is new, also from Kunena and Community Builder.

For visitors, if the administrator allows it:

- A [contact form](README/FAQ.md#can-i-make-a-contact-form-with-uddeim) as a menu item, or a link to write to one user. Visitors never see a list of users.

For administrators:

- [Rules per user group](README/FAQ.md#how-do-i-decide-who-may-write-to-whom-and-how-often): who may write to whom, and how many messages per day.
- Protection against spam: a captcha, limits, a badwords filter, reports by users, and approval of new or [suspicious messages](README/FAQ.md#can-uddeim-hold-suspicious-messages).
- [Encrypted storage](README/FAQ.md#which-encryption-should-i-choose) of messages in the database, with a key file on the server or a password per message. This is not end-to-end encryption.
- E-mails with your own [look and texts](README/FAQ.md#how-do-i-change-the-look-of-the-e-mails).
- Statistics, automatic clean-up, and tools to check and repair the database.
- Takes part in the [privacy requests](README/FAQ.md#a-user-asks-for-a-copy-or-the-removal-of-personal-data-what-can-i-do) and the [action log](README/FAQ.md#can-i-see-what-administrators-and-users-did) of Joomla.

With other extensions:

- Integrations with [Community Builder](#community-builder-integration), the [Kunena forum](#kunena-integration) and the event calendar [JEM](#jem-integration).
- [Add-ons](#add-ons) for more extensions, and a chat window.
- An [API](DEVELOPER/API.md) and events for developers.

Many of these functions are optional and off by default. This list describes the next release, which is still in development; uddeIM 5.6.3 does not have all of them.

## Requirements and compatibility

For uddeIM 5.6.3, the [official update metadata](uddeim_update.xml) declares the following targets:

| Requirement | Details |
| --- | --- |
| Joomla | 5.x and 6.x |
| PHP | 8.1 minimum for the component; also meet the requirements of your Joomla version |
| Database | MySQL or MariaDB, meeting the requirements of your Joomla version; the component ships a MySQL-driver schema |
| Component source | `components/com_uddeim` |

The `j50` name identifies the package family, not a Joomla 5-only restriction. Check release notes before installing or updating, including the compatibility of optional extensions. Community Builder, Kunena and JEM are not required for the core messaging component.

## Installation

1. Download the appropriate distribution from [GitHub Releases](https://github.com/slabbi/uddeIM/releases).
2. From the next release on, install `pkg_uddeim_<version>.zip` with Joomla's administrator extension installer. It contains the component with its modules and plugins.
3. For uddeIM 5.6.3, extract the outer archive (unzip-first) and install `com_uddeim_j50.zip`.
4. Open uddeIM in the Joomla administrator interface and review its settings.
5. Create a menu item for uddeIM, normally with access restricted to registered users.
6. Test sending and receiving messages using two ordinary registered accounts.

The `main` branch contains the next version, which is still in development. Its version number ends in `-dev` and a number. For a live site, use a release from the releases page.

The former premium plugins (public frontend, RSS, attachments, postbox, report centre and message control centre) are part of the component since uddeIM 5.2. Do not copy the files from the historical `legacy/premium` folder over a current installation: they are older versions of files in the component.

The modules and plugins in the package are off after a new installation, except the plugin "Task - uddeIM", which cleans up messages and attachments once a day. Publish or enable the ones you need. Public frontend messaging is a separate configuration choice; do not enable public access unintentionally.

## Updates

Back up your website and database before updating. Review the release notes and test the update on a staging site where possible. Update the existing component rather than uninstalling it as a routine upgrade step.

The component declares a Joomla update site. The archive offered for 5.6.3 is marked unzip-first and cannot be installed by Joomla itself. From the next release on, update uddeIM with its modules and plugins in **System > Update > Extensions**. uddeIM Chat and the add-ons for other extensions are there on their own lines. Joomla does not manage the Community Builder plugins: install the new versions in the plugin management of Community Builder. uddeIM shows a warning in the administrator when they are older than uddeIM. Verify your configuration, message history and enabled integrations afterwards.

**Updating to uddeIM 5.6.x resets the settings to their defaults.** The previous settings are saved as `administrator/components/com_uddeim/config.class_bak.php`. Note your settings before updating, in particular your own message key: messages stored with it cannot be read without it.

The next release stores the settings in the database and keeps them during updates:

| Installed version | Upgrade to the next release |
| --- | --- |
| 5.3 to 5.6.3 | Directly; messages and settings are kept |
| 4.0 to 5.2 | Install 5.6.3 first, enter your settings again, then upgrade |
| Older than 4.0 | Not tested |

To move a site from Joomla 5 to Joomla 6, upgrade uddeIM to that release first and update Joomla afterwards.

See [Installation and upgrade](README/INSTALL%20AND%20UPGRADE.txt) for the steps and for what changes, and the [changelog](README/CHANGELOG.txt).

## Optional Joomla extensions

These modules and plugins are part of `pkg_uddeim_<version>.zip`. They are also available as separate files in the unzip-first download.

| Extension | Purpose |
| --- | --- |
| `mod_uddeim_j50.zip` | New messages, as a list, a counter or an icon, with optional notifications |
| `mod_uddeim_simple_notifier_j50.zip` | Legacy: icon with the number of new messages, use the layout "icon" of `mod_uddeim` |
| `mod_uddeim_mailbox_j50.zip` | Mailbox navigation and message counters |
| `mod_uddeim_statistics_j50.zip` | Aggregate messaging statistics |
| `plug_uddeim_contentlink_j50.zip` | Links and buttons in content to write a message to a user, without leaving the page. Also for contacts of Joomla, and for events, see [JEM integration](#jem-integration). Optionally a notice for the author when an article is published |
| `plug_uddeim_kunena_j50.zip` | Private messages in the Kunena forum, see [Kunena integration](#kunena-integration) |
| `plug_uddeim_privacy_j50.zip` | Adds the messages and settings of a user to the privacy requests of Joomla (export and removal), see the [FAQ](README/FAQ.md#a-user-asks-for-a-copy-or-the-removal-of-personal-data-what-can-i-do) |
| `plug_uddeim_actionlog_j50.zip` | Writes what administrators and users do in uddeIM to the action log of Joomla, see the [FAQ](README/FAQ.md#can-i-see-what-administrators-and-users-did) |
| `plug_uddeim_hooks_j50.zip` | Legacy: only for older extensions that use the hooks of uddeIM |
| `plug_uddeim_user_j50.zip` | Removes the uddeIM data of a user when the Joomla account is deleted. Optionally sends new users a [welcome message](README/FAQ.md#does-uddeim-send-a-welcome-message-to-new-users) |
| `plug_uddeim_task_j50.zip` | Joomla scheduled tasks that clean up messages and attachments and send the reminder e-mails |
| `plg_system_uddeimmodern_j50.zip` | In development: the pages of uddeIM inside the Kunena forum |
| `mod_uddeimmodern_j50.zip` | In development: a link to the inbox with the number of unread messages |

uddeIM has its own message search. The former package `pkg_uddeim_search_j50.zip` and plugin `plug_uddeim_searchbot_j50.zip` are no longer needed; see [Installation and upgrade](README/INSTALL%20AND%20UPGRADE.txt) for removing them.

The mailbox and statistics modules perform additional database queries; consider their impact on busy sites.

## Community Builder integration

Four optional Community Builder plugins are available in the j50 package family:

| Package | Purpose |
| --- | --- |
| `cb2_plug_pms_uddeim_j50.zip` | Private messaging integration, including Quick Message |
| `cb2_plug_pms_uddeim_inbox_j50.zip` | Inbox profile tab |
| `cb2_plug_pms_uddeim_blocking_j50.zip` | Blocking profile tab |
| `cb2_plug_pms_uddeim_profilelink_j50.zip` | Profile link to the compose page |

Install Community Builder plugins using Community Builder's plugin installer. Configure and publish the relevant tabs where required. Check the specific plugin's requirements before enabling it. Messages sent from a profile follow the same rules as the main message form, such as blocked users, the waiting period, the badwords filter and the captcha.

Unpublish Community Builder's own plugin "Private Message System". It can also send messages through uddeIM, but it does not follow these rules.

[Screenshots with Community Builder](docs/screenshots/community-builder.md)

## Kunena integration

uddeIM works together with the [Kunena](https://www.kunena.org) forum. Enable the plugin "uddeIM Kunena". It is part of the package `pkg_uddeim_<version>.zip`, and also available as `plug_uddeim_kunena_j50.zip`.

| Function | Where to set it |
| --- | --- |
| Links in topics and profiles to send a private message, a link to the uddeIM inbox and the number of unread messages | Plugin "uddeIM Kunena" |
| Short form for the message in the forum page, in a window, or a link to the full form | Plugin "uddeIM Kunena" > "When a user clicks a private message link" |
| With the button "Private message" below a post, the message starts with the title of the topic, as a link to the post | Enable the plugin "System - uddeIM Modern for Kunena". The sender can switch the link off in the form |
| Quote from the post in the private message | Select the words in the post, then click the button "Private message" |
| Kunena 7.1 and 8: notices of the forum in the uddeIM inbox, such as a mention, a thank you or a reply in a topic that the user subscribed to | Plugin "uddeIM Kunena" > "Forum notices in the inbox". Users can switch them off or choose the kinds in their own settings |
| A choice above the inbox: all messages, private messages or notices of the forum | Always there while the notices are on |
| Outside the forum, the inbox opens without the notices, and they do not count as unread messages there | Plugin "uddeIM Kunena" > "Hide outside the forum" (off by default) |
| Names in uddeIM link to the Kunena profile | uddeIM: Settings > Integration > "Use profile links": Kunena 6.0+ |
| Kunena avatars in uddeIM | uddeIM: Settings > Integration > "Show thumbnails": Kunena 6.0+ |
| Link to the forum in the uddeIM menu | uddeIM: Settings > Integration > "Show menu entry": Kunena 6.0+ |

The plugin shows no link for a disabled or deleted account, and none for a user to whom the member may not write because of the groups.

**The older plugin of Kunena:** up to version 7.1, Kunena came with its own plugin "Kunena - UddeIM Integration", made by the Kunena team. In the development version of Kunena 8, the Kunena team [states](https://github.com/Kunena/Kunena-Forum/blob/K8.0/docs/development/upgrading-to-8.0.md) that this plugin is no longer developed. uddeIM now supplies the plugin itself. You can disable the older plugin. If both are enabled, Kunena uses the one of uddeIM. After an update to Kunena 8, a notice can advise you to download a new version of the older plugin. [You do not need it](README/FAQ.md#kunena-tells-me-to-download-kunena---uddeim-integration-do-i-need-it).

**Kunena and Community Builder together:** the plugin "Kunena - Community Builder Integration" can stay enabled. The private message links in the forum then still go to uddeIM.

**The mailbox of Kunena 8:** Kunena 8 has a mailbox of its own, the plugin "Kunena - Inbox", which is off by default. Leave it off when you use uddeIM. Otherwise users have two mailboxes, and messages in one do not appear in the other.

Tested with Kunena 6.4.18 on Joomla 5, with Kunena 7.1.2 to 7.1.4 on Joomla 5 and 6, and with Kunena 8.0 RC1 and RC2 on Joomla 6. Kunena 8 needs Joomla 6.2.2 or later.

**uddeIM inside the forum (in development):** the system plugin [`plg_system_uddeimmodern`](integrations/kunena7/README.md) shows the pages of uddeIM inside the forum, with an Inbox item in the forum menu and a message button below each post. The module [`mod_uddeimmodern`](integrations/kunena7-module/README.md) shows a link to the inbox with the number of unread messages, also outside the forum. Both are part of the package and work with every uddeIM template: in the forum, uddeIM always uses its template `modern`. An option gives the messages the colours of the forum (the default) or the normal look of `modern`.

The FAQ has [a table with what works in which version of Kunena](README/FAQ.md#what-works-in-which-version-of-kunena).

[Screenshots with Kunena](docs/screenshots/kunena.md)

## JEM integration

uddeIM can show a button at each event of the calendar [JEM](https://www.joomlaeventmanager.net), for example "Send Jane a message". The message goes to the creator of the event or to its contact persons. You do not have to change JEM.

Enable the plugin `plug_uddeim_contentlink` and set **Button at events of JEM** in its options. The FAQ explains [who receives the message and when the button appears](README/FAQ.md#how-do-i-show-a-button-to-write-to-the-organiser-of-an-event-in-jem).

Tested with JEM 5.0.2 and 5.1.0 beta 9 on Joomla 5 and 6.

<a href="docs/screenshots/contentlink-jem.png"><img src="docs/screenshots/contentlink-jem.png" alt="An event in JEM with the contact person and the button Send Sophie Turner a message" width="400"></a>
<a href="docs/screenshots/contentlink-jem-quick.png"><img src="docs/screenshots/contentlink-jem-quick.png" alt="The short form for a message to the contact person, in a window above the event" width="400"></a>

The button at an event, and the short form that opens without leaving the page. Select a picture to see it in full size.

[Screenshot of the options](docs/screenshots/README.md#buttons-at-articles-and-events)

For notices in the inbox about registrations and the waiting list, there is a separate [add-on for JEM](docs/add-ons.md#jem).

## Add-ons

Add-ons connect uddeIM to other extensions, or add something extra such as a chat window. They are not part of `pkg_uddeim_<version>.zip`, so install only the ones you need. They are separate files in the unzip-first download.

| Add-on | Purpose |
| --- | --- |
| `plug_uddeim_joomcck_j50.zip` | A button at each record of [JoomCCK](https://github.com/JoomCoder-com/JoomCCK) to write to its author, and the notices of JoomCCK in the uddeIM inbox |
| `plug_uddeim_joomgallery_j50.zip` | A button at each image of [JoomGallery](https://github.com/JoomGalleryfriends/JoomGallery) to write to its owner |
| `plug_uddeim_hikashop_j50.zip` | A button at each product of [HikaShop](https://www.hikashop.com/) to ask a question, and notices about orders in the uddeIM inbox |
| `plug_uddeim_jem_j50.zip` | Notices in the uddeIM inbox about registrations, cancellations and the waiting list of events in [JEM](https://www.joomlaeventmanager.net) |
| `plug_uddeim_jcomments_j50.zip` | Notices in the uddeIM inbox when someone replies to your comment in [JComments](https://github.com/exstreme/Jcomments-4) |
| `plug_uddeim_ats_j50.zip` | Notices in the uddeIM inbox about new tickets and replies in the helpdesk [Akeeba Ticket System](https://www.akeeba.com/products/ats.html) |
| `plug_uddeim_chat_j50.zip` | A [chat window](docs/add-ons.md#chat-window) on every page for users who are logged in, with their private messages as conversations (release candidate) |

See [what each add-on adds, with screenshots](docs/add-ons.md).

## Templates

uddeIM supports message interface templates. The core component includes a templates directory. Its template `modern` has a layout like a mail app, with the list next to the message, avatars and a layout for phones. The [older templates](docs/screenshots/README.md#other-templates) have a list above the message. A new installation starts with it. An upgrade keeps the template that the site had; select another one with **Display > uddeIM Template**, or see the [screenshots](docs/screenshots/README.md) first. Historical distributions also documented additional template packs; check availability and compatibility before using them. Back up custom templates before upgrading.

A Joomla template can also change the pages, colours and icons of uddeIM with normal template overrides. An update of uddeIM does not overwrite these. See [Can I use the template overrides of Joomla?](README/FAQ.md#can-i-use-the-template-overrides-of-joomla)

## Documentation and support

- [Installation and upgrade](README/INSTALL%20AND%20UPGRADE.txt)
- [Changelog](README/CHANGELOG.txt)
- [README and historical installation guides](README)
- [Frequently asked questions](README/FAQ.md)
- [Information for developers](DEVELOPER/API.md): API, events, hooks and database tables
- [Release downloads and notes](https://github.com/slabbi/uddeIM/releases)
- [Issues and bug reports](https://github.com/slabbi/uddeIM/issues)

The [FAQ of 2017 (PDF)](legacy/MANUALS/FAQ.pdf) is kept as a historical document. It describes Joomla 1.0 to 3; do not follow its instructions on Joomla 5 or 6.

When reporting a problem, include your Joomla, PHP and uddeIM versions, the affected extension and steps to reproduce it. Remove personal data, message contents, passwords and other secrets from screenshots and logs.

## Repository structure

| Directory | Contents |
| --- | --- |
| `components/` | The uddeIM component |
| `modules/` | Joomla modules |
| `plugins/` | Joomla plugins |
| `integrations/` | Community Builder plugins, the plugin and module for the pages inside the Kunena forum, and the add-ons |
| `packages/` | The package that installs the component with its modules and plugins |
| `updates/` | The files in which Joomla looks for new versions of uddeIM Chat and the add-ons |
| `build/` | Script that makes the release files, with instructions at the top of `build.ps1` |
| `README/`, `DEVELOPER/` | Documentation |
| `docs/` | The page about the add-ons, and screenshots |
| `tests/` | Tests for developers, not part of the installation package |
| `LICENSES/` | Licence texts |
| `legacy/` | Historical source and the FAQ of 2017, kept for reference |

`pkg_uddeim_<version>.zip` installs everything in one step. The separate extensions keep the suffix `_j50` in their names, for example `com_uddeim_j50.zip` for `components/com_uddeim`.

## Historical source

The repository preserves source from earlier generations of Mambo and Joomla in the [legacy](legacy) directory. The current source is described under [Repository structure](#repository-structure).

| Source family | Historical platform |
| --- | --- |
| `legacy/original/com_uddeim` | Joomla 1.0 / 1.5 |
| `legacy/j16/com_uddeim_j16` | Joomla 1.6 / 1.7 / 2.5 |
| `legacy/j30/com_uddeim_j30` | Joomla 3.x |
| `legacy/j40/com_uddeim_j40` | Joomla 4.x |
| `components/com_uddeim` | Joomla 5.x / 6.x (current component target metadata) |

Historical source is retained for reference. This table is not a promise of ongoing support for retired platforms.

## Contributing

To report bugs or propose contributions, use the [issue tracker](https://github.com/slabbi/uddeIM/issues) and [pull requests](https://github.com/slabbi/uddeIM/pulls). Keep changes focused, describe how they were tested and preserve existing attribution and licence notices.

Do not report a security problem in a public issue. See the [security policy](SECURITY.md).

## Licence and credits

The core component declares the [GNU General Public License, version 3](LICENSES/gpl-3.0.txt), with source headers permitting version 3 or later where stated. Several bundled modules and plugins declare GPL version 2. Other extensions, assets and historical documents may have their own licence and copyright notices. Consult the [LICENSES directory](LICENSES) and the corresponding source files, and preserve their notices.

uddeIM is maintained by [Stephan Slabihoud](https://github.com/slabbi), building on the original work of Benjamin Zweifel (uddeIM 0.5b, 2006), with Joomla 5 and 6 contributions by joomod.de and Jaap Koelman. The Simple Notifier module credits Michał Prochaczek. Thanks to the translators, testers and contributors who have supported the project over the years.
