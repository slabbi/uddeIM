# uddeIM – information for developers

[Back to the main page](../README.md) · [FAQ](../README/FAQ.md)

This page is for developers who want to use uddeIM from another extension on Joomla 5 or 6. It replaces the chapter "Developer information" of the FAQ of 2017.

- [The API](#the-api)
- [Joomla events](#joomla-events)
- [Hooks](#hooks)
- [Links to uddeIM](#links-to-uddeim)
- [BB code tags](#bb-code-tags)
- [Database tables](#database-tables)

Use the API to send messages. Do not write to the tables of uddeIM yourself: notifications, forwarding and encryption are then skipped.

## The API

```php
$file = JPATH_SITE . '/components/com_uddeim/uddeim.api.php';

if (is_file($file)) {
    require_once $file;

    $uddeim = new uddeIMAPI();
    $id = $uddeim->sendNewMessage(62, 97, "Hello!\nThis is [b]important[/b].", 1);
}
```

This sends a message from user 62 to user 97 and an e-mail notification, if user 97 wants those.

The API does not check whether the sender may write to the recipient, whether the recipient has blocked the sender or whether the inbox is full. Check this yourself where needed.

### Methods

| Method | Result | Since |
| --- | --- | --- |
| `version()` | API version, now 6 | 1 |
| `mainVersion()` | Array with `version`, `hotfix` and `text` of uddeIM | 3 |
| `isInboxLimitReached($userid)` | `true` if the mailbox is full | 1 |
| `getInboxUnreadMessages($userid)` | Number of unread messages in the inbox | 2 |
| `getInboxTotalMessages($userid)` | Number of messages in the inbox | 2 |
| `getItemid()` | ID of the uddeIM menu item | 2 |
| `getLinkToBox($box, $sef = 0)` | Address of a page. `$box`: `inbox`, `outbox`, `archive`, `trashcan`, `settings`, `compose` or `contacts` | 1 |
| `getConfiguration()` | Object with the uddeIM settings | 2 |
| `sendNewMessage(...)` | ID of the message | 1 |
| `sendNewMessageDelayed(...)` | ID of the message | 4 |
| `sendNewSysMessage(...)` | `0` = sent, `1` = no recipients found | 1 |
| `isAttachmentAvailable()` | `1` if attachments are available in this version. It does not tell whether they are turned on | 2 |
| `appendAttachment(...)` | Nothing | 2 |
| `registerHook($event, $callback)` | `true` if the hook was registered | 5 |

"Since" is the version of the API.

### sendNewMessage

```php
sendNewMessage($fromid, $toid, $message, $sendnotification = 0, $updatelastsent = 0, $delayed = 0)
```

| Parameter | Meaning |
| --- | --- |
| `$fromid`, `$toid` | User IDs of sender and recipient |
| `$message` | Text, may contain BB code |
| `$sendnotification` | `1` = send an e-mail notification according to the settings of the recipient |
| `$updatelastsent` | `1` = count this message for the pause between two messages |
| `$delayed` | `1` = hold the message for approval in the Message Control Center |

Autoforwarding works. The autoresponder and "copy to me" do not.

`sendNewMessageDelayed()` takes the first five parameters and always holds the message.

### sendNewSysMessage

```php
sendNewSysMessage($fromid, $recipients, $message, $systemmsg = 0, $validfor = 0,
    $sendnotification = 0, $forceembedded = 0, $onerecipient = 0)
```

| Parameter | Meaning |
| --- | --- |
| `$fromid` | User ID of the sender |
| `$recipients` | `'all'`, `'online'`, `'special'`, `'admins'`, `'one'` or the ID of a user group |
| `$message` | Text, may contain BB code |
| `$systemmsg` | `1` = system message: uddeIM shows the name from "System messages username" and replies are not possible |
| `$validfor` | Number of hours before the message expires, `0` = does not expire |
| `$sendnotification` | `1` = send e-mail notifications |
| `$forceembedded` | `1` = put the message in the e-mail, whatever the settings say |
| `$onerecipient` | User ID, only used with `'one'` |

### Attachments

Put the file in `/images/uddeimfiles` first, under a name that nobody can guess. Then connect it to the message:

```php
$name = 'file_' . bin2hex(random_bytes(16)) . '.pdf';
copy($source, JPATH_SITE . '/images/uddeimfiles/' . $name);

$id = $uddeim->sendNewMessage(62, 97, 'Here is the document.');
$uddeim->appendAttachment($id, $name, 'document.pdf', bin2hex(random_bytes(16)));
```

The parameters are the ID of the message, the name of the file in the folder, the name that the user sees and a unique key of 32 characters. The API does not check the type and size of the file.

## Joomla events

uddeIM sends events to Joomla plugins. Use a plugin of the group "system" that subscribes to the event. The plugin `plug_uddeim_hooks` is not needed for this.

```php
public static function getSubscribedEvents(): array
{
    return ['onUddeimAfterSaveMessage' => 'messageSaved'];
}

public function messageSaved(\Joomla\Event\Event $event): void
{
    $id = $event->getArgument('id');
}
```

### onUddeimAfterSaveMessage

uddeIM sends this event when a message has been stored, once for each recipient. It is also sent for messages of visitors and for messages that an extension sends with the API.

| Argument | Meaning |
| --- | --- |
| `id` | ID of the message |
| `fromid` | User ID of the sender, 0 = visitor |
| `toid` | User ID of the recipient, 0 = visitor |
| `replyid` | ID of the message that this one answers, or 0 |
| `held` | `true` = the message waits for approval |
| `system` | `true` = system or general message |

There is no event for a copy to the sender, a forwarded copy, an automatic reply, or a message sent by the Community Builder plugin of uddeIM.

An error in your plugin does not stop the message. It goes to the Joomla log if "Log Almost Everything" is on in the Global Configuration.

### Other events

| Event | When | Arguments |
| --- | --- | --- |
| `onUddeimInbox`, `onUddeimOutbox`, `onUddeimPostbox`, `onUddeimTrashcan`, `onUddeimArchive` | A user opens this page | `userid` |
| `onUddeimCompose`, `onUddeimSettings`, `onUddeimHelp` | A user opens this page | `userid` |
| `onUddeimSaveMessage` | Just before a message of a user is stored | `fromid`, `toid`, `replyid` |
| `onUddeimSaveMessageAttachment` | Just before the attachments of a message are stored | `num`, `fromid`, `toid`, `replyid` |
| `onUddeimSavePublicMessage` | Just before a reply to a visitor is stored | `fromid`, `toid` (always 0), `replyid` |

## Hooks

This is the older system, kept for existing extensions. Use the Joomla events for new extensions.

An extension can have its own function called when something happens in uddeIM. For this, the plugin `plug_uddeim_hooks` must be installed and enabled. Register the hook early, for example in a system plugin:

```php
$uddeim->registerHook('onSaveMessage', function (array $params) {
    // $params['fromid'], $params['toid'], $params['replyid']
});
```

| Event | When | Parameters |
| --- | --- | --- |
| `onInbox`, `onOutbox`, `onPostbox`, `onTrashcan`, `onArchive` | A user opens this page | `userid` |
| `onCompose`, `onSettings`, `onHelp` | A user opens this page | `userid` |
| `onSaveMessage` | Just before a message of a user is stored | `fromid`, `toid`, `replyid` |
| `onSaveMessageAttachment` | Just before the attachments of a message are stored | `num`, `fromid`, `toid`, `replyid` |
| `onSavePublicMessage` | Just before a reply to a visitor is stored | `fromid`, `toid` (always 0), `replyid` |

`replyid` is 0 if the message is not a reply. A hook cannot change or stop a message. Messages sent through the API do not call the hooks. The event `onAbout` no longer exists.

## Links to uddeIM

Use `Route::_()` for these addresses, and add the `Itemid` from `getItemid()` if needed.

| Page | Address |
| --- | --- |
| Inbox | `index.php?option=com_uddeim&task=inbox` |
| Settings | `index.php?option=com_uddeim&task=settings` |
| New message | `index.php?option=com_uddeim&task=new` |
| New message to user 123 | `index.php?option=com_uddeim&task=new&recip=123` |
| New message to a name | `index.php?option=com_uddeim&task=new&runame=jane` |

`runame` is the username, or the real name if uddeIM shows real names.

Add `&nouserlist=` to simplify the compose page:

| Value | Effect |
| --- | --- |
| 1 | Hides the list of users |
| 2 | Hides connections and contact lists |
| 4 | Fixes the recipient, so that the user cannot change it |

You can add the values: `nouserlist=7` does all three.

`&pm=` puts a text in the message. This only works if "allow text in compose link" is on in the settings, on the tab System.

## BB code tags

| Tag | Result |
| --- | --- |
| `[b]`, `[i]`, `[u]` | Bold, italic, underlined |
| `[color=#336699]text[/color]` | Coloured text |
| `[size=1]` to `[size=7]` | Size of the text |
| `[ul]`, `[ol]`, `[li]` | Lists |
| `[url]https://example.com[/url]`, `[url=https://example.com]text[/url]` | Link in a new window |
| `[topurl]`, `[topurl=...]` | Link in the same window |
| `[img]https://example.com/a.png[/img]`, `[img size=120]` | Image, optionally with a width of 10 to 999 pixels |

Links and images need "Allow BB code tags" on "yes".

## Database tables

`#__` stands for the table prefix of the site. Dates are Unix timestamps in UTC, plus the difference in "Adjust timezone".

| Table | Contents |
| --- | --- |
| `#__uddeim` | Messages |
| `#__uddeim_emn` | Settings per user |
| `#__uddeim_blocks` | Who (`blocker`) has blocked whom (`blocked`) |
| `#__uddeim_userlists` | Contact lists |
| `#__uddeim_spam` | Reported messages |
| `#__uddeim_attachments` | Attachments; `mid` is the ID of the message |
| `#__uddeim_config`, `#__uddeim_config_backups` | Settings of the component and copies of older settings |

One record in `#__uddeim` is the message for both the sender and the recipient. Do not delete a record if one of them can still see it.

| Field of `#__uddeim` | Meaning |
| --- | --- |
| `fromid`, `toid` | Sender and recipient. `fromid` is 0 for a visitor, see `publicname` and `publicemail` |
| `replyid` | ID of the message that this one answers, or 0 |
| `message` | Text, encrypted or not, see `cryptmode` |
| `datum` | Date of sending |
| `toread` | 1 = read by the recipient |
| `flagged` | 1 = flagged by the recipient |
| `archived` | 1 = in the archive of the recipient |
| `totrash`, `totrashdate` | 1 = in the trash of the recipient, and since when |
| `totrashoutbox`, `totrashdateoutbox` | The same for the sender |
| `expires` | Date on which the message expires, or 0 |
| `disablereply` | 1 = no reply possible |
| `systemflag` | 0 = normal, 1 = system or general message, 2 = copy to the sender |
| `systemmessage` | Sender name of a system or general message |
| `delayed` | Not 0 = waits for approval, not visible to the recipient |
| `cryptmode` | 0 = none, 1 = obfuscated, 2 = password, 3 = Base64, 4 = OpenSSL and password, 5 = key file |
| `crypthash` | Tells which key was used |

| Field of `#__uddeim_emn` | Meaning |
| --- | --- |
| `userid` | User |
| `status` | E-mail notification: 0 = none, 1 = always, 2 = when offline, 10 and 20 = the same as 1 and 2, but not for replies |
| `popup` | 1 = show pop-ups |
| `public` | 1 = receives messages from visitors |
| `autoresponder`, `autorespondertext` | Automatic reply |
| `autoforward`, `autoforwardid` | Forwarding, and to whom |
| `locked` | 1 = the user cannot use uddeIM |
| `moderated` | 1 = messages of this user wait for approval |
| `remindersent`, `lastsent` | Date of the last visit to the inbox or reminder, and of the last message sent |
