# uddeIM – information for developers

[Back to the main page](../README.md) · [FAQ](../README/FAQ.md)

This page is for developers who want to use uddeIM from another extension on Joomla 5 or 6. It replaces the chapter "Developer information" of the FAQ of 2017.

- [The API](#the-api)
- [Examples for your extension](#examples-for-your-extension)
- [Joomla events](#joomla-events)
- [Hooks (legacy)](#hooks-legacy)
- [Links to uddeIM](#links-to-uddeim)
- [BB code tags](#bb-code-tags)
- [Database tables](#database-tables)
- [Test the API](#test-the-api)

Use the API to send messages. Do not write to the tables of uddeIM yourself: notifications, forwarding and encryption are then skipped.

## The API

```php
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;

if (ComponentHelper::isEnabled('com_uddeim')) {
    $uddeim = Factory::getApplication()->bootComponent('com_uddeim')->getApi();
    $id = $uddeim->sendUserMessage(62, 97, "Hello!\nThis is [b]important[/b].");
}
```

This sends a message from user 62 to user 97, as if user 62 wrote it in uddeIM.

`getApi()` exists since version 7 of the API. This also works with older versions:

```php
$file = JPATH_SITE . '/components/com_uddeim/uddeim.api.php';

if (is_file($file)) {
    require_once $file;
    $uddeim = new uddeIMAPI();
}
```

The API works on the site, in the administrator, in web services and on the command line, for example in a scheduled task. For links and e-mails from the command line, set `$live_site` in `configuration.php`.

The API does not check who is logged in. Use the ID of the current user where the user acts, and check the form token in your own forms.

### Which method sends my message?

| Method | Use it when | Rules |
| --- | --- | --- |
| `sendUserMessage()` | A user writes to another user through your extension | The same as in the uddeIM form |
| `sendNewMessage()` | Your extension writes in the name of a user | Only checks that the recipient exists |
| `sendNewSysMessage()` | Your site informs one user, a group or everybody | None |
| `sendNotice()` | Your extension tells one user that something happened | Not if the mailbox is full or the recipient blocks the user who caused it |

The text is plain text with BB code. HTML tags are removed, also `<br>` and `<p>`, so make new lines of them first. Other text between `<` and `>`, such as an e-mail address, stays without these signs.

### Methods

| Method | Result | Since |
| --- | --- | --- |
| `version()` | API version, now 7 | 1 |
| `mainVersion()` | Array with `version`, `hotfix` and `text` of uddeIM | 3 |
| `canSendMessage($fromid, $toid, &$reason)` | `true` if the user may write to the other user | 7 |
| `canShowMessageLink($fromid, $toid)` | `true` if a page should show a link to write to the other user. Fast on pages with many links | 7 |
| `isInboxLimitReached($userid)` | `true` if the mailbox is full, with the limit of the user, the user group or the general setting | 1 |
| `getInboxUnreadMessages($userid, $fromid = 0)` | Number of unread messages in the inbox. `$fromid`: only from this user (since 7) | 2 |
| `getInboxTotalMessages($userid)` | Number of messages in the inbox | 2 |
| `canReadMessages($userid)` | `true` if the settings let you read the messages of this user | 7 |
| `getMessage($userid, $messageid)` | One message, or `null` | 7 |
| `getMessages($userid, $box, $limit, $start, $unread)` | List of messages | 7 |
| `getInboxSummary($limit = 10)` | Newest messages of the logged-in user without their text, or `null`, see [Inbox summary](#inbox-summary) | 7 |
| `getConversation($userid, $partnerid, $limit, $start, $origin = '')` | List of the messages between two users. `$origin`: only the messages with this origin | 7 |
| `getMessageHtml($message)` | Text of a message as safe HTML | 7 |
| `markAsRead($userid, $messageid, $read = true)` | `true` if the message was marked as read or unread | 7 |
| `markNoticesAsRead($userid, $sender, array $texts)` | Number of unread notices of this sender that are now read | 7 |
| `getItemid()` | ID of the uddeIM menu item, or `null` | 2 |
| `getLinkToBox($box, $sef = 0)` | Address of a page. `$box`: `inbox`, `inboxall` (with the notices of the forum, also when the inbox opens without them), `outbox`, `archive`, `trashcan`, `settings`, `compose` or `contacts` | 1 |
| `getLinkToMessage($messageid, $sef = 0)` | Address of a received message | 7 |
| `getLinkToCompose($toid, $sef = 0)` | Address of the form for a new message to this user | 7 |
| `getQuickMessageAttributes($toid, $display = 'window')` | Attributes that let a link open a short form on the same page | 7 |
| `getConfiguration()` | Object with the uddeIM settings | 2 |
| `sendUserMessage(...)` | ID of the message, or 0 if it was refused | 7 |
| `sendNewMessage(...)` | ID of the message, or 0 if the recipient does not exist (0 since 7) | 1 |
| `sendNewMessageDelayed(...)` | The same as `sendNewMessage()` | 4 |
| `sendNewSysMessage(...)` | `0` = sent, `1` = no recipients found | 1 |
| `sendNotice(...)` | `true` if the user has the notice | 7 |
| `sendNotices(...)` | Array with the IDs of the users who have the notice | 7 |
| `isAttachmentAvailable()` | `1` if attachments are available in this version. It does not tell whether they are turned on | 2 |
| `appendAttachment(...)` | `false` if the message or the file does not exist (since 7) | 2 |
| `registerHook($event, $callback)` | `true` if the hook was registered | 5 |

"Since" is the version of the API. Check `version()` before you use a newer method:

```php
if ($uddeim->version() >= 7) {
    // ...
}
```

### Links

`$sef` is the kind of address:

| Value | Address |
| --- | --- |
| 0 | Internal, such as `index.php?option=com_uddeim&task=inbox`. Use `Route::_()` on it |
| 1 | Complete address for HTML |
| 2 | Complete address for redirects, e-mails and JSON (since 7) |

Since version 7, 1 and 2 always give the address on the site, also in the administrator.

For example, a button on a profile page:

```php
$user = $app->getIdentity();

if ($uddeim->canSendMessage($user->id, $profileId)) {
    echo '<a class="btn btn-primary" href="' . $uddeim->getLinkToCompose($profileId, 1) . '">Send a message</a>';
}
```

### Short form on the same page

A link can open a short form, so that the user stays on the page. Add the attributes to a normal link:

```php
echo '<a href="' . $uddeim->getLinkToCompose($profileId, 1) . '"'
    . $uddeim->getQuickMessageAttributes($profileId) . '>Send a message</a>';
```

The method also loads the script and the style. `$display` is `window` (above the page) or `inline` (in the page, below the link).

If the link is in a narrow column, name a better place for the `inline` form with `data-uddeim-quick-place` on the link. The value is a CSS selector. The form appears at the end of the nearest element around the link that matches it, for example `data-uddeim-quick-place=".message"`.

To name the page that the message is about, add `data-uddeim-quick-about` with a reference such as `myextension:12`, and `data-uddeim-quick-about-title` with its title. The form then has a checkbox to add a link to this page above the text. Your plugin has to answer the event [onUddeimGetReference](#onuddeimgetreference). For the full form, add the same reference to the address as `&about=myextension:12`.

A user can also quote from your page. Name the element with the text of the item in `data-uddeim-quick-quote`, a CSS selector, for example `data-uddeim-quick-quote=".message-text"`. If there are several items on the page, uddeIM looks in the element of `data-uddeim-quick-place`. When the user selects text there and clicks the link, the form shows it as a quote, with a checkbox to leave it out. Your plugin has to give the text of the page in the same event.

The result is empty for guests, for users who have to solve a CAPTCHA, and for users who cannot write now. The link then opens the full form, as it does without JavaScript. Call the method while Joomla builds the page: it does not work in output that you keep in a cache for several users.

### sendUserMessage

```php
sendUserMessage($fromid, $toid, $message, $replyid = 0, &$reason = null, $sendnotification = 1, $checkdelay = 1, $reference = '', $origin = '', $quote = '')
```

| Parameter | Meaning |
| --- | --- |
| `$fromid`, `$toid` | User IDs of sender and recipient |
| `$message` | Text, may contain BB code if the settings allow it |
| `$replyid` | ID of the message that this one answers, or 0 |
| `$reason` | Receives the reason if the message was refused, otherwise an empty text |
| `$sendnotification` | `0` = no e-mail notification, for example because your extension sends its own e-mail |
| `$checkdelay` | `0` = do not check the pause between two messages, see [Several recipients](#several-recipients) |
| `$reference` | Reference to the page that the message is about, see [onUddeimGetReference](#onuddeimgetreference) |
| `$origin` | Short name of your extension, if messages that users write there should have an icon in the mailbox, see [onUddeimGetOrigin](#onuddeimgetorigin) |
| `$quote` | Words that the user selected on the page of `$reference`. uddeIM leaves out lines that are not on that page, and shortens a long quote |

Notifications, forwarding, the autoresponder, the maximum length, the pause between messages, the badwords list and the approval of moderated users work as in uddeIM. A message that waits for approval also gets an ID. "Copy to me", captcha and passwords are not used.

If the message cannot be stored, for example because the key file for secure storage is missing, all methods that send throw an exception.

```php
$id = $uddeim->sendUserMessage($user->id, $toid, $text, 0, $reason);

if (!$id && $reason === 'toosoon') {
    // ask the user to wait
}
```

| Reason | Meaning |
| --- | --- |
| `sender` | The sender does not exist or is disabled |
| `locked` | The sender cannot use uddeIM |
| `newmember` | The sender has to wait after registration |
| `full` | The mailbox of the sender is full |
| `daylimit` | The sender has sent the maximum number of messages for today, see the setting "Rules per user group" |
| `recipient` | The recipient does not exist or is disabled |
| `self` | Sender and recipient are the same user |
| `banned` | The recipient is banned in Community Builder |
| `blocked` | The recipient blocks the sender |
| `group` | The sender may not write to the group of the recipient. With the setting "Always allow replies", a message with a valid `$replyid` is not refused by the rules per user group |
| `empty` | There is no text |
| `toosoon` | The pause between two messages is not over |
| `badword` | The text contains a word of the badwords list |
| `reply` | The message to answer is not between these users, or it cannot be answered |

A message that waits for approval is announced when it is approved, also if `$sendnotification` was `0`. The administrator finds it in the Message Control Center. If a filter held it, such as the badwords list, it is also on the page "Reported messages".

The result says that the message is stored, not that an e-mail was sent. If the e-mail fails, you still get the ID.

A text that is longer than the setting `maxlength` is cut off without a reason. If your form allows longer texts, compare the length with `$uddeim->getConfiguration()->maxlength` first.

#### Several recipients

Send one message to several users with one call for each recipient. The uddeIM form checks the pause between two messages once, however many recipients there are. Do the same: leave `$checkdelay` out for the first recipient and use `0` for the others. Otherwise the second message is refused with `toosoon`.

```php
$checkdelay = 1;

foreach ($recipients as $toid) {
    $id = $uddeim->sendUserMessage($user->id, $toid, $text, checkdelay: $checkdelay, reason: $reason);

    if (!$id && $reason === 'toosoon') {
        break; // ask the user to wait
    }

    if ($id) {
        $checkdelay = 0;
    }
}
```

All other rules still apply to every recipient. The API does not limit the number of recipients, so do that in your extension.

`canSendMessage()` checks the reasons up to `group`. It does not know about a reply, so it can return `false` for a user who may only answer.

On a page with links to many users, such as a forum topic, use `canShowMessageLink($fromid, $toid)`. It returns `false` only for `banned` and `group`. For the other reasons, the uddeIM form tells the user why the message cannot be sent, and a hidden block stays hidden. It remembers the answers until the page is ready, so do not use it to decide whether a message can be sent.

#### When the recipient blocks the sender

Only tell a user about `blocked` if the setting "Blocked user information" (`blockalert`) is on. If it is off, uddeIM shows the form and the text "Message sent", although nothing is sent. An error message, or a button that is missing for one user only, would give the block away. To do the same as uddeIM:

```php
$hideBlock = !$uddeim->getConfiguration()->blockalert;

// Show the button?
$show = $uddeim->canSendMessage($user->id, $toid, $reason) || ($reason === 'blocked' && $hideBlock);

// After sending: which text does the user see?
$id = $uddeim->sendUserMessage($user->id, $toid, $text, 0, $reason);
$sent = $id || ($reason === 'blocked' && $hideBlock);
```

### Reading messages

The administrator decides with **Integration > Other extensions may read messages** which messages you can read. The default is "Only of the logged in user":

| Setting | Effect |
| --- | --- |
| No | You cannot read messages |
| Only of the logged in user | `$userid` must be the user who is logged in. Not possible on the command line |
| Of all users | You can read the messages of every user, for example in a scheduled task |

Check this with `canReadMessages()`. If reading is not allowed, `getMessage()` returns `null`, the lists are empty and `markAsRead()` returns `false`. Sending, links and the number of unread messages always work.

```php
if ($uddeim->canReadMessages($user->id)) {
    $messages = $uddeim->getMessages($user->id);
}
```

The setting prevents that an extension reads messages without permission of the administrator. It is not a protection against a malicious extension, because every installed extension can read the database.

A user can only read messages in the own mailbox. Messages in the trash, and received messages that wait for approval, are left out. The newest message comes first.

- `getMessages()`: `$box` is `inbox` (default), `outbox` or `archive`. `$limit` is 20 and `$start` is 0 by default. `$unread = true` gives only unread messages.
- `getConversation()`: sent and received messages, as on the Postbox page. Archived messages are left out.

Each message is an object:

| Property | Meaning |
| --- | --- |
| `id`, `replyid` | ID of the message, and of the message that it answers (or 0) |
| `type` | `message`, `system` (system or general message) or `copy` (copy to the sender) |
| `fromid`, `fromname` | Sender. `fromid` is 0 for a visitor |
| `toid`, `toname` | Recipient |
| `date` | Unix time |
| `text` | Text with BB code, or `null` if the message needs a password or cannot be decrypted |
| `read`, `archived`, `held` | `true` or `false`. `held`: waits for approval |
| `origin` | Short name of the extension where the user wrote it, or empty, see [onUddeimGetOrigin](#onuddeimgetorigin) |

Names and texts come from users. Use `htmlspecialchars()` for the names and `getMessageHtml()` for the text:

```php
foreach ($uddeim->getMessages($user->id, 'inbox', 5, 0, true) as $message) {
    echo '<h3>' . htmlspecialchars($message->fromname) . '</h3>';
    echo $uddeim->getMessageHtml($message);
}
```

Reading a message with the API does not mark it as read. Use `markAsRead()` for that.

When the user has seen on your own page what a notice of `sendNotice()` is about, use `markNoticesAsRead()`. It marks the unread notices that contain one of the texts, such as the end of a link. It works without permission to read messages:

```php
$uddeim->markNoticesAsRead($user->id, 'Calendar', ['/event/5]']);
```

#### Inbox summary

`getInboxSummary()` is for a small list with links, for example in a module. `$limit` is 1 to 50. The result is `null` for guests, for users who cannot use uddeIM, and if reading is not allowed. Otherwise it is an array:

| Key | Meaning |
| --- | --- |
| `unread` | Number of unread messages in the inbox |
| `inboxUrl` | Address of the inbox |
| `items` | List of messages, newest first. Each one is an array with `id`, `sender_id` (0 for a visitor, a system message or a general message), `sender`, `timestamp` (Unix time), `unread` (`true` or `false`) and `url` |

The names and addresses are not escaped:

```php
$summary = $uddeim->getInboxSummary(5);

foreach ($summary['items'] ?? [] as $item) {
    echo '<a href="' . htmlspecialchars($item['url']) . '">' . htmlspecialchars($item['sender']) . '</a>';
}
```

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
| `$fromid` | User ID of the sender. Can be 0 if `$systemmsg` is `1` |
| `$recipients` | `'all'`, `'online'`, `'special'`, `'admins'`, `'one'` or the ID of a user group |
| `$message` | Text, may contain BB code |
| `$systemmsg` | `1` = system message: uddeIM shows the name from "System messages username" and replies are not possible |
| `$validfor` | Number of hours before the message expires, `0` = does not expire |
| `$sendnotification` | `1` = send e-mail notifications |
| `$forceembedded` | `1` = put the message in the e-mail, whatever the settings say |
| `$onerecipient` | User ID, only used with `'one'` (both since version 6 of the API) |

For example, your site tells one user that an event has moved, with an e-mail notification:

```php
$uddeim->sendNewSysMessage(0, 'one', 'The event has moved to Friday.', systemmsg: 1, sendnotification: 1, onerecipient: 97);
```

### sendNotice

```php
sendNotice($toid, $sender, $message, $causedby = 0, $validfor = 0, $once = '', $isuseful = null)
```

| Parameter | Meaning |
| --- | --- |
| `$toid` | User ID of the recipient |
| `$sender` | Name that uddeIM shows as the sender, for example the name of your extension. Always use the same name |
| `$message` | Text, may contain BB code |
| `$causedby` | User ID of the user who is the reason for the notice. Nothing is sent if the recipient blocks this user |
| `$validfor` | Number of hours before the unread notice expires, `0` = does not expire |
| `$once` | Part of the text, such as an address. Nothing is sent while an unread notice with this text is in the inbox |
| `$isuseful` | `Closure` that gets the text of such an unread notice, for example to check that its link still works. If it returns `false`, the notice does not count |

A notice is a system message: replies are not possible, and uddeIM sends no e-mail.

The same text from the same sender is not stored twice, also if the user has read or deleted the earlier notice. An unread notice that has expired does not count. The result is then `true`, but the user sees nothing new. If something can happen more than once, add something that is different each time, such as the date.

BB code for links and images always works in a notice, whatever the setting "Allow BB code tags" says. Remove `[` and `]` from texts that users wrote, such as a name or a title.

```php
$uddeim->sendNotice(97, 'Calendar', 'The event has moved to [url=https://example.com/event/5]Friday[/url].', once: '/event/5]');
```

To tell many users the same, use `sendNotices()`. It handles all users together, so it is much faster than `sendNotice()` in a loop. The parameters are the same, but the first one is an array of user IDs:

```php
$told = $uddeim->sendNotices([97, 98, 99], 'Calendar', 'The event has moved to [url=https://example.com/event/5]Friday[/url].', once: '/event/5]');
```

### Attachments

The administrator can move the folder for attachments, so ask uddeIM where it is. Put the file there first, under a name that nobody can guess. Then connect it to the message:

```php
use Uddeim\Component\Uddeim\Administrator\Helper\Attachments;

$name = 'file_' . bin2hex(random_bytes(16)) . '.pdf';
copy($source, Attachments::path($name));

$id = $uddeim->sendNewMessage(62, 97, 'Here is the document.');
$uddeim->appendAttachment($id, $name, 'document.pdf', bin2hex(random_bytes(16)));
```

The parameters are the ID of the message, the name of the file in the folder, the name that the user sees and a unique key of 32 characters. The API does not check the type and size of the file.

## Examples for your extension

These examples are for a component where a user writes to another user, for example an event calendar or a marketplace.

### Send a message from your own form

This code also works with uddeIM 5.6.3, which has version 6 of the API. That version does not check the rules of uddeIM.

```php
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Session\Session;

$app    = Factory::getApplication();
$sender = (int) $app->getIdentity()->id;
$file   = JPATH_SITE . '/components/com_uddeim/uddeim.api.php';

if (!$sender || !Session::checkToken()) {
    throw new RuntimeException('Not allowed', 403);
}

if (!ComponentHelper::isEnabled('com_uddeim') || !is_file($file)) {
    throw new RuntimeException('uddeIM is not available', 503);
}

require_once $file;
$uddeim = new uddeIMAPI();
$text   = trim($app->getInput()->post->getString('message', ''));

// Find the recipient on the server, for example the owner of the item. Do not trust an ID from the browser.
$recipient = $this->getOwnerId();
$reason    = '';

if ($uddeim->version() >= 7) {
    $id = $uddeim->sendUserMessage($sender, $recipient, $text, 0, $reason);
} elseif ($text === '') {
    $id     = 0;
    $reason = 'empty';
} else {
    $id = $uddeim->sendNewMessage($sender, $recipient, $text, 1, 1);
}

if (!$id) {
    $error = match ($reason) {
        'empty'   => 'Write a message first.',
        'toosoon' => 'Wait a moment before you send another message.',
        'badword' => 'Your message contains a word that is not allowed.',
        'sender', 'locked', 'newmember', 'full', 'daylimit' => 'You cannot send messages now.',
        default   => 'This user cannot receive your message.',
    };
}
```

Use your own language strings for these texts. The last text does not name the block, but the sender can still guess it. See [When the recipient blocks the sender](#when-the-recipient-blocks-the-sender).

### Show a conversation

```php
if ($uddeim->version() >= 7 && $uddeim->canReadMessages($user->id)) {
    foreach (array_reverse($uddeim->getConversation($user->id, $partnerId, 10)) as $message) {
        if ($message->text === null) {
            // Needs a password, so only uddeIM can show it.
            echo '<p><a href="' . $uddeim->getLinkToBox('inbox', 1) . '">Read this message in uddeIM</a></p>';
            continue;
        }

        echo '<h4>' . htmlspecialchars($message->fromname) . '</h4>';
        echo '<div>' . $uddeim->getMessageHtml($message) . '</div>';

        if ($message->toid === (int) $user->id && !$message->read) {
            $uddeim->markAsRead($user->id, $message->id);
        }
    }
} else {
    echo '<a href="' . $uddeim->getLinkToBox('inbox', 1) . '">Open your inbox</a>';
}
```

The administrator has to allow this, see [Reading messages](#reading-messages). Show a link to the inbox when it is not allowed, and tell the administrator about the setting on your own settings page.

### Send your own e-mail

Send the message with `$sendnotification = 0`. Do not send your e-mail right after that, because the message can still wait for approval. Use the event [onUddeimAfterSaveMessage](#onuddeimaftersavemessage) and stop if `held` is `true`. After the approval, uddeIM sends its own e-mail.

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

There is no event for a copy to the sender, a forwarded copy, or an automatic reply.

An error in your plugin does not stop the message. It goes to the Joomla log if "Log Almost Everything" is on in the Global Configuration.

If `held` is `true`, the recipient cannot see the message yet. Wait for the next event.

If your plugin sends a message itself from this event, uddeIM sends the event again. Make sure that this stops.

### onUddeimAfterApproveMessage

uddeIM sends this event when an administrator has approved a message and the recipient can see it. Arguments: `id`, `fromid`, `toid` and `replyid`, as above.

For example, a plugin that sends push messages:

```php
public static function getSubscribedEvents(): array
{
    return [
        'onUddeimAfterSaveMessage'    => 'notify',
        'onUddeimAfterApproveMessage' => 'notify',
    ];
}

public function notify(\Joomla\Event\Event $event): void
{
    if ($event->getArgument('held', false) || !$event->getArgument('toid')) {
        return;
    }

    $uddeim = $this->getApplication()->bootComponent('com_uddeim')->getApi();
    $this->push($event->getArgument('toid'), $uddeim->getLinkToMessage($event->getArgument('id'), 2));
}
```

### onUddeimAfterAction

uddeIM sends this event when an administrator or a user has done something other than sending or reading a message. The plugin `plug_uddeim_actionlog` uses it for the action log of Joomla.

| Argument | Meaning |
| --- | --- |
| `action` | Name of the action, see below |
| `userid` | User ID of the person who did it |
| `users` | Array with the IDs of the users it is about, 0 = visitor |
| `data` | Array with more information, see below. It never contains the text of a message |

| `action` | Meaning | `users` | `data` |
| --- | --- | --- | --- |
| `settings.save` | Changed the settings | - | `settings`: names of the settings |
| `settings.unarchive` | Moved all archived messages to the inbox | - | - |
| `mails.save` | Changed the e-mail templates | - | - |
| `messages.deliver`, `messages.delete` | Delivered or deleted messages that waited for approval | senders | `number` |
| `reports.reopen`, `reports.start`, `reports.handle` | Changed the status of reports | reported users | `number` |
| `reports.remove` | Removed reports | reported users | `number` |
| `reports.deletemessages` | Deleted reported messages | senders | `number`, `reports` |
| `reports.deleteforeveryone` | Deleted reported messages for all recipients | senders | `number` of recipients, `reports` |
| `reports.download` | Downloaded an attachment of a reported message | sender | - |
| `users.save` | Changed the settings of a user | the user | - |
| `users.reset`, `users.trash`, `users.restore` | Default settings, all messages to the trash, messages back from the trash | the users | `number` |
| `maintenance.repair` | Repaired the database | - | `result`: text |
| `maintenance.prune`, `maintenance.fileprune`, `maintenance.tasks`, `maintenance.folder`, `maintenance.unicode` | Other actions on the page Maintenance | - | - |
| `import.run` | Imported messages | - | `source` |
| `system.send` | Sent a message to all users or a group | - | `number` of recipients |
| `report.add`, `report.recall` | A user reported a message or withdrew the report | sender | - |
| `block.add`, `block.remove` | A user blocked or unblocked another user | the other user | - |
| `forward.on`, `forward.off` | A user turned forwarding on or off | who receives the messages | - |
| `responder.on`, `responder.off` | A user turned the autoresponder on or off | - | - |

New versions of uddeIM can add actions, so ignore names that you do not know. An error in your plugin does not stop the action.

### onUddeimGetStyle

uddeIM sends this event for each page of the frontend, before it makes the page. A plugin can choose another uddeIM template for this page. The setting does not change.

| Argument | Meaning |
| --- | --- |
| `style` | Name of a folder in `components/com_uddeim/templates`. uddeIM ignores a name that does not exist. |

### onUddeimIsInForum

uddeIM sends this event when the notices of the Kunena forum are hidden outside the forum. A plugin that shows the pages of uddeIM inside the forum answers it, on each page of the site. The inbox then opens with the notices.

| Argument | Meaning |
| --- | --- |
| `inForum` | Set this to `true` when the inbox of the current user is inside the forum |

### onUddeimGetReference

A user writes a message about something on your pages, such as a post in the forum. uddeIM puts the title above the text, as a link. It asks your plugin for the title and the address, when it shows the form and again when the user sends the message.

| Argument | Meaning |
| --- | --- |
| `reference` | The reference from the form: letters, a colon and a number, such as `kunena:12`. Ignore the references of other extensions |
| `title` | Set the title as plain text |
| `link` | Set the internal address, such as `index.php?option=com_kunena&view=topic&catid=2&id=3`. It has a `view`, the IDs and, if needed, `layout=show`. uddeIM ignores other addresses |
| `quote` | The text that the user selected on your page. Usually empty |
| `text` | If `quote` is not empty, set this to the text of the page as HTML, as the current user sees it. uddeIM only quotes lines that are in it. Without this text there is no quote |

The reference comes from the browser. Only set the title when the current user may read the page. Without a title, the message is sent without a link.

### onUddeimGetOrigin

A user wrote a message in your extension, such as a chat window, and you gave its short name to `sendUserMessage()`. uddeIM stores the name with the message and shows an icon at it, for the sender and the recipient. It asks your plugin for the text of the icon, once for each page.

| Argument | Meaning |
| --- | --- |
| `origin` | The short name: small letters, numbers and `_`, starting with a letter, at most 30 characters. Ignore the names of other extensions |
| `label` | Set the text as plain text, in the language of the user, such as "Written in the chat window" |
| `short` | Optional: one word, such as "Chat". The template `modern` shows it next to the icon. Older versions of uddeIM ignore it |

Without a text there is no icon, so it disappears when your extension is removed.

### Other events

| Event | When | Arguments |
| --- | --- | --- |
| `onUddeimInbox`, `onUddeimOutbox`, `onUddeimPostbox`, `onUddeimTrashcan`, `onUddeimArchive` | A user opens this page | `userid` |
| `onUddeimCompose`, `onUddeimSettings`, `onUddeimHelp` | A user opens this page | `userid` |
| `onUddeimSaveMessage` | Just before a message of a user is stored | `fromid`, `toid`, `replyid` |
| `onUddeimSaveMessageAttachment` | Just before the attachments of a message are stored | `num`, `fromid`, `toid`, `replyid` |
| `onUddeimSavePublicMessage` | Just before a reply to a visitor is stored | `fromid`, `toid` (always 0), `replyid` |

## Hooks (legacy)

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

A visitor who is not logged in needs one of the last two links, with `recip` or with the username in `runame`. The public frontend must be on, and the user must receive messages from visitors. With `recip`, the form does not tell visitors the name of the user. With `runame`, it shows the username from the link.

A menu item of the type "Contact form" (`index.php?option=com_uddeim&view=contact`) has its own recipients. This address only works with the `Itemid` of such a menu item.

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

Links and images need "Allow BB code tags" on "yes". They always work in a system or general message and in a [notice](#sendnotice).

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
| `#__uddeim_guests` | Messages that guests sent in the last hour, for the limits. `sender` is a code made from the IP address, not the address itself |
| `#__uddeim_config`, `#__uddeim_config_backups` | Settings of the component and copies of older settings |

One record in `#__uddeim` is the message for both the sender and the recipient. Do not delete a record if one of them can still see it.

| Field of `#__uddeim` | Meaning |
| --- | --- |
| `fromid`, `toid` | Sender and recipient. `fromid` is 0 for a visitor, see `publicname` and `publicemail` |
| `replyid` | ID of the message that this one answers, or 0 |
| `message` | Text, encrypted or not, see `cryptmode` |
| `datum` | Date of sending |
| `toread` | 1 = read by the recipient |
| `toreaddate` | Date of reading. 0 = not read, or read before uddeIM 6.0 |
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
| `origin` | Short name of the extension where the user wrote the message, or empty |

| Field of `#__uddeim_emn` | Meaning |
| --- | --- |
| `userid` | User. There is one row per user |
| `status` | E-mail notification: 0 = none, 1 = always, 2 = when offline, 10 and 20 = the same as 1 and 2, but not for replies |
| `popup` | 1 = show pop-ups |
| `public` | 1 = receives messages from visitors |
| `autoresponder`, `autorespondertext` | Automatic reply |
| `autoforward`, `autoforwardid` | Forwarding, and to whom |
| `locked` | 1 = the user cannot use uddeIM |
| `moderated` | 1 = messages of this user wait for approval |
| `forumnotices` | 1 = notices of the Kunena forum come in the inbox |
| `forumnoticesoff` | Kinds of these notices that the user switched off, with commas, such as `thanks,follow` |
| `showoverview` | 1 = the page "My overview" is in the menu of uddeIM, when the administrator put it there |
| `mailboxlimit` | Limit of the mailbox for this user. `NULL` = the limit of the user group or the general setting |
| `listview` | Template modern: 0 = the list beside the message, 1 = over the full width. `NULL` = the setting of the administrator |
| `overview` | Blocks of the page "My overview" with their number of lines, 0 = off, such as `messages=5,notices=0`. Blocks that are not in it, and `NULL`, have the setting of the administrator |
| `remindersent`, `lastsent` | Date of the last visit to the inbox or reminder, and of the last message sent |
| `sentday`, `daycount` | Day of the last counted message, such as 20261228, and the number of messages on that day. Only used for users with a maximum per day |

## Test the API

`tests/ApiTest.php` checks the API against this page: the parameters of the methods, the rules, reading, links and attachments. Run it after a change to the API, on a site that is only for testing:

```
php tests/ApiTest.php /path/to/joomla
```

The site needs uddeIM, and `$live_site` in `configuration.php` has to be on localhost. The test makes its own users and removes them at the end. It sends no e-mail and does not change your settings. It is not part of the installation package.
