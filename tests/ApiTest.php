<?php
/**
 * Behaviour test of the API (uddeim.api.php), as described in DEVELOPER/API.md.
 *
 * Usage: php tests/ApiTest.php /path/to/joomla
 *
 * This needs a Joomla site with uddeIM, only for testing: $live_site in configuration.php must be on localhost.
 * The test makes its own users and removes them and their messages at the end. It does not change the settings of
 * uddeIM, does not write to other users and sends no e-mail.
 */
use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\Mail\Mail;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Mail\MailerInterface;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\DI\Container;
use Joomla\Registry\Registry;
use Joomla\Session\SessionInterface;
use Uddeim\Component\Uddeim\Administrator\Helper\Attachments;

$root = rtrim((string) ($argv[1] ?? ''), '/');

if (PHP_SAPI !== 'cli' || !is_file($root . '/configuration.php')) {
    fwrite(STDERR, "Usage: php ApiTest.php /path/to/joomla\n");
    exit(2);
}

// ---------------------------------------------------------------- Joomla, as for a visitor of the site
$_SERVER += ['HTTP_HOST' => 'localhost', 'REQUEST_URI' => '/index.php', 'SCRIPT_NAME' => '/index.php', 'REQUEST_METHOD' => 'GET'];
define('_JEXEC', 1);
define('JPATH_BASE', $root);
require JPATH_BASE . '/includes/defines.php';
require JPATH_BASE . '/includes/framework.php';

if (!preg_match('~^https?://(localhost|127\.0\.0\.1)([:/]|$)~', (string) (new JConfig())->live_site)) {
    fwrite(STDERR, "This test only runs on a site with \$live_site on localhost\n");
    exit(2);
}

$container = Factory::getContainer();

foreach (['session', 'JSession', \Joomla\CMS\Session\Session::class, \Joomla\Session\Session::class, SessionInterface::class] as $alias) {
    $container->alias($alias, 'session.web.site');
}

$app = $container->get(SiteApplication::class);
Factory::$application = $app;
$app->createExtensionNamespaceMap();
$language = $container->get(LanguageFactoryInterface::class)->createLanguage('en-GB', false);
$app->loadLanguage($language);
Factory::$language = $language;
$db = $container->get('DatabaseDriver');

// Instead of sending e-mail, count it.
final class ApiTestMailer extends Mail
{
    public static int $sent = 0;

    public function Send()
    {
        self::$sent++;

        return true;
    }
}

// Joomla protects its own mailer, so replace it in a container on top.
Factory::$container = new Container($container);
Factory::$container->share(MailerFactoryInterface::class, static fn (): MailerFactoryInterface => new class () implements MailerFactoryInterface {
    public function createMailer(?Registry $settings = null): MailerInterface
    {
        return new ApiTestMailer();
    }
});

// ---------------------------------------------------------------- Helpers
$passed = $failed = 0;
$check = static function (string $name, $actual, $expected) use (&$passed, &$failed): void {
    if ($actual === $expected) {
        $passed++;
        return;
    }

    $failed++;
    echo "FAIL $name\n  expected: ", json_encode($expected), "\n  actual:   ", json_encode($actual), "\n";
};
$sql = static fn (string $query) => $db->setQuery($query)->execute();
$users = [];
$group = 0;
$file = '';
$makeUser = static function (string $name, int $userGroup = 2) use ($db, $sql, &$users): int {
    $username = 'uddeim_api_test_' . $name;
    $sql('INSERT INTO #__users (name, username, email, password, block, registerDate, params) VALUES ('
        . $db->quote("API's $name") . ', ' . $db->quote($username) . ', ' . $db->quote($username . '@example.org') . ", '', 0, '2020-01-01', '{}')");
    $id = $users[] = (int) $db->insertid();
    $sql("INSERT INTO #__user_usergroup_map (user_id, group_id) VALUES ($id, $userGroup)");

    return $id;
};
$cleanUp = static function () use ($db, $sql, &$users, &$group, &$file): void {
    if ($file !== '' && is_file($file)) {
        unlink($file);
    }

    if ($users) {
        $ids = implode(',', $users);
        $sql("DELETE FROM #__uddeim_attachments WHERE mid IN (SELECT id FROM #__uddeim WHERE fromid IN ($ids) OR toid IN ($ids))");
        $sql("DELETE FROM #__uddeim WHERE fromid IN ($ids) OR toid IN ($ids)");
        $sql("DELETE FROM #__uddeim_emn WHERE userid IN ($ids)");
        $sql("DELETE FROM #__uddeim_blocks WHERE blocker IN ($ids) OR blocked IN ($ids)");
        $sql("DELETE FROM #__user_usergroup_map WHERE user_id IN ($ids)");
        $sql("DELETE FROM #__users WHERE id IN ($ids)");
        $users = [];
    }

    if ($group) {
        $sql("DELETE FROM #__usergroups WHERE id = $group");
        $group = 0;
    }
};
register_shutdown_function($cleanUp);
$login = static fn (int $id) => $app->loadIdentity($container->get(UserFactoryInterface::class)->loadUserById($id));
$login(0);

$sql("INSERT INTO #__usergroups (parent_id, lft, rgt, title) VALUES (1, 0, 0, 'uddeIM API test')");
$group = (int) $db->insertid();
$anna = $makeUser('anna');
$bram = $makeUser('bram');
$carla = $makeUser('carla');
$member = $makeUser('member', $group);
$missing = 2000000000;

/** An API with fixed settings, so that the settings of the site do not matter. */
$api = static function (array $settings = []) use ($app) {
    $api = $app->bootComponent('com_uddeim')->getApi();
    $settings += [
        'allowarchive' => 1, 'allowbb' => 1, 'allowemailnotify' => 1, 'allowsmile' => 0, 'apiread' => 2, 'autoforward' => 0, 'autoresponder' => 0,
        'badwords' => '', 'badwordshold' => 0, 'badwordswhole' => 0, 'blockgroups' => '', 'blocksystem' => 1, 'checkbanned' => 0, 'cryptmode' => 0,
        'emailtrafficenabled' => 0, 'emn_sendermail' => 'site@example.org', 'groupreplies' => 1, 'grouprules' => '', 'inboxlimit' => 0, 'mailsystem' => 1, 'maxlength' => 2500, 'modnewusers' => 0,
        'notifydefault' => 1, 'realnames' => 1, 'sysm_username' => 'System', 'timedelay' => 0, 'waitdays' => 0,
    ];

    foreach ($settings as $name => $value) {
        $api->config->$name = $value;
    }

    return $api;
};
$forget = static function () use ($sql, &$users): void {
    $ids = implode(',', $users);
    $sql("DELETE FROM #__uddeim WHERE fromid IN ($ids) OR toid IN ($ids)");
    $sql("DELETE FROM #__uddeim_emn WHERE userid IN ($ids)");
};
/** The result of sendUserMessage(): 'sent' or the reason. */
$send = static function ($api, int $from, int $to, $text = 'Hello', int $reply = 0, ...$options): string {
    $reason = null;
    $id = $api->sendUserMessage($from, $to, $text, $reply, $reason, ...$options);

    return $id > 0 && $reason === '' ? 'sent' : ($id === 0 ? (string) $reason : 'unexpected');
};
$ids = static fn (array $messages): array => array_map(static fn (object $message): int => $message->id, $messages);

try {
    // ------------------------------------------------------------ The methods and their parameters
    $uddeim = $api();
    $check('version', $uddeim->version(), 7);
    $check('mainVersion', array_diff(['version', 'hotfix', 'text'], array_keys($uddeim->mainVersion())), []);

    $signatures = [
        'canSendMessage' => 'fromid,toid,reason?',
        'canShowMessageLink' => 'fromid,toid',
        'isInboxLimitReached' => 'userid',
        'getInboxUnreadMessages' => 'userid,fromid?',
        'getInboxTotalMessages' => 'userid',
        'canReadMessages' => 'userid',
        'getMessage' => 'userid,messageid',
        'getMessages' => 'userid,box?,limit?,start?,unread?',
        'getConversation' => 'userid,partnerid,limit?,start?,origin?',
        'getMessageHtml' => 'message',
        'getInboxSummary' => 'limit?',
        'markAsRead' => 'userid,messageid,read?',
        'markNoticesAsRead' => 'userid,sender,texts',
        'getItemid' => '',
        'getLinkToBox' => 'box,sef?',
        'getLinkToMessage' => 'messageid,sef?',
        'getLinkToCompose' => 'toid,sef?',
        'getQuickMessageAttributes' => 'toid,display?',
        'getConfiguration' => '',
        'sendUserMessage' => 'fromid,toid,message,replyid?,reason?,sendnotification?,checkdelay?,reference?,origin?,quote?',
        'sendNewMessage' => 'fromid,toid,message,sendnotification?,updatelastsent?,delayed?',
        'sendNewMessageDelayed' => 'fromid,toid,message,sendnotification?,updatelastsent?',
        'sendNewSysMessage' => 'fromid,recipients,message,systemmsg?,validfor?,sendnotification?,forceembedded?,onerecipient?',
        'sendNotice' => 'toid,sender,message,causedby?,validfor?,once?,isuseful?',
        'sendNotices' => 'toids,sender,message,causedby?,validfor?,once?,isuseful?',
        'isAttachmentAvailable' => '',
        'appendAttachment' => 'messageID,filename,originalname,id',
        'registerHook' => 'event,callback',
    ];

    foreach ($signatures as $method => $expected) {
        // Other extensions call these. Only add optional parameters at the end.
        $parameters = method_exists($uddeim, $method) ? (new ReflectionMethod($uddeim, $method))->getParameters() : null;
        $check("parameters of $method", $parameters === null ? null : implode(',', array_map(
            static fn (ReflectionParameter $parameter): string => $parameter->getName() . ($parameter->isOptional() ? '?' : ''),
            $parameters
        )), $expected);
    }

    // ------------------------------------------------------------ sendUserMessage: the text
    $texts = ["It's", 'back\\slash', "'); DROP TABLE x;-- ", 'caf€ and 1 < 2', "two\nlines", '[b]bold[/b]'];

    foreach ([0, 1, 3] as $mode) {
        $uddeim = $api(['cryptmode' => $mode]);

        foreach ($texts as $text) {
            $id = $uddeim->sendUserMessage($anna, $bram, $text);
            $check("text is kept, cryptmode $mode: $text", $uddeim->getMessage($bram, $id)?->text, trim($text));
        }
    }

    $uddeim = $api();
    foreach (['Jan <jan@example.com>, <https://example.com/?a=1>' => 'Jan jan@example.com, https://example.com/?a=1', 'Dear <name> <b>x</b><script>y</script>' => 'Dear name xy', 'a <jan b' => 'a jan b'] as $text => $kept) {
        $check("text between < and >: $text", $uddeim->getMessage($bram, $uddeim->sendUserMessage($anna, $bram, $text))->text, $kept);
    }

    $uddeim = $api(['maxlength' => 5]);
    $check('text is cut at the maximum length', $uddeim->getMessage($bram, $uddeim->sendUserMessage($anna, $bram, '1234567'))->text, '12345');
    $uddeim = $api(['allowbb' => 0]);
    $check('BB code is removed when it is off', $uddeim->getMessage($bram, $uddeim->sendUserMessage($anna, $bram, '[b]x[/b]'))->text, 'x');

    // ------------------------------------------------------------ sendUserMessage: the rules
    $uddeim = $api();
    $forget();
    $check('allowed', [$uddeim->canSendMessage($anna, $bram, $reason), $reason, $send($uddeim, $anna, $bram)], [true, '', 'sent']);
    $check('empty', $send($uddeim, $anna, $bram, '  '), 'empty');
    $check('self', $send($uddeim, $anna, $anna), 'self');
    $check('unknown sender', $send($uddeim, $missing, $bram), 'sender');
    $check('unknown recipient', $send($uddeim, $anna, $missing), 'recipient');

    $sql("UPDATE #__users SET block = 1 WHERE id = $bram");
    $check('disabled recipient', [$uddeim->canSendMessage($anna, $bram, $reason), $reason, $send($uddeim, $anna, $bram)], [false, 'recipient', 'recipient']);
    $check('disabled sender', $send($uddeim, $bram, $anna), 'sender');
    $sql("UPDATE #__users SET block = 0 WHERE id = $bram");

    $sql("INSERT INTO #__uddeim_blocks (blocker, blocked) VALUES ($bram, $anna)");
    $check('blocked by the recipient', $send($uddeim, $anna, $bram), 'blocked');
    $check('the recipient can write', $send($uddeim, $bram, $anna), 'sent');
    $check('blocking turned off', $send($api(['blocksystem' => 0]), $anna, $bram), 'sent');
    // Without "blockalert" the sender gets the same answer as for a recipient who does not block.
    $hidden = ['blockalert' => 0, 'badwords' => 'hello', 'blockgroups' => (string) $group];
    $check('hidden block: forbidden word and empty text', [$send($api($hidden), $anna, $bram), $send($api($hidden), $anna, $bram, '  ')], ['badword', 'empty']);
    $sql("INSERT INTO #__uddeim_blocks (blocker, blocked) VALUES ($member, $anna)");
    $check('hidden block: group first', $send($api($hidden), $anna, $member), 'group');
    $check('block that the sender may know first', $send($api(['blockalert' => 1] + $hidden), $anna, $member), 'blocked');
    $sql("DELETE FROM #__uddeim_blocks WHERE blocker = $member");
    $forget();
    $check('hidden block: pause', [$send($api(['blockalert' => 0, 'timedelay' => 3600]), $anna, $bram), $send($api(['blockalert' => 0, 'timedelay' => 3600]), $anna, $carla)], ['blocked', 'toosoon']);
    $sql("UPDATE #__uddeim_emn SET lastsent = 0 WHERE userid = $anna");
    $sql("DELETE FROM #__uddeim_blocks WHERE blocker = $bram");

    $sql("UPDATE #__uddeim_emn SET locked = 1 WHERE userid = $anna");
    $check('locked', $send($uddeim, $anna, $bram), 'locked');
    $sql("UPDATE #__uddeim_emn SET locked = 0 WHERE userid = $anna");

    $check('blocked group', $send($api(['blockgroups' => (string) $group]), $anna, $member), 'group');
    // Rules per user group
    $rules = '{"2":{"to":[2]}}';
    $uddeim = $api(['grouprules' => $rules]);
    $check('rule: allowed group', $send($uddeim, $anna, $bram), 'sent');
    $check('rule: other group', [$send($uddeim, $anna, $member), $uddeim->canSendMessage($anna, $member, $reason), $reason], ['group', false, 'group']);
    $check('link: only to users of an allowed group', [$uddeim->canShowMessageLink($anna, $bram), $uddeim->canShowMessageLink($anna, $member)], [true, false]);
    $received = $api()->sendNewMessage($member, $anna, 'Question');
    $check('rule: a reply is allowed', $send($uddeim, $anna, $member, 'Answer', $received), 'sent');
    $check('rule: only a reply to this user', $send($uddeim, $anna, $member, 'Answer', $uddeim->sendUserMessage($bram, $anna, 'Hello')), 'group');
    $check('rule: replies turned off', $send($api(['grouprules' => $rules, 'groupreplies' => 0]), $anna, $member, 'Answer', $received), 'group');
    $forget();
    $uddeim = $api(['grouprules' => '{"2":{"max":2}}']);
    $check('rule: refused messages do not count', $send($uddeim, $anna, $bram, '  '), 'empty');
    $check('rule: maximum per day', [$send($uddeim, $anna, $bram), $send($uddeim, $anna, $carla), $send($uddeim, $anna, $bram)], ['sent', 'sent', 'daylimit']);
    $check('rule: maximum, canSendMessage', [$uddeim->canSendMessage($anna, $bram, $reason), $reason], [false, 'daylimit']);
    $check('rule: maximum of another user', $send($uddeim, $bram, $anna), 'sent');
    $sql("UPDATE #__uddeim_emn SET sentday = sentday - 1 WHERE userid = $anna");
    $check('rule: the next day', $send($uddeim, $anna, $bram), 'sent');
    $forget();

    $check('new member', $send($api(['waitdays' => 36500]), $anna, $bram), 'newmember');
    $check('forbidden word', $send($api(['badwords' => 'hello']), $anna, $bram), 'badword');

    $forget();
    $uddeim = $api(['inboxlimit' => 1, 'maxarchive' => 1]);
    $check('mailbox not full', [$send($uddeim, $anna, $bram), $send($uddeim, $anna, $bram), $uddeim->isInboxLimitReached($anna)], ['sent', 'sent', false]);
    $check('mailbox full', [$uddeim->isInboxLimitReached($bram), $send($uddeim, $bram, $anna)], [true, 'full']);
    $sql("UPDATE #__uddeim SET fromid = 0, systemflag = 1, systemmessage = 'Forum' WHERE toid = $bram");
    $check('mailbox: forum notices do not count', [$uddeim->isInboxLimitReached($bram), $send($uddeim, $bram, $anna)], [false, 'sent']);
    $sql("UPDATE #__uddeim SET archived = 1 WHERE toid = $bram");
    $check('mailbox: forum notices in the archive count', $uddeim->isInboxLimitReached($bram), true);
    $sql("UPDATE #__uddeim SET archived = 0, systemmessage = 'Test' WHERE toid = $bram");
    $check('mailbox: other system messages count', $uddeim->isInboxLimitReached($bram), true);

    // Limit of the user, of the group (Registered) and of the site
    $full = static fn (array $settings): bool => $api($settings + ['inboxlimit' => 1, 'maxarchive' => 1])->isInboxLimitReached($bram);
    $fill = static function (int $number) use ($sql, $anna, $bram): void {
        $sql("DELETE FROM #__uddeim WHERE toid = $bram");
        $sql('INSERT INTO #__uddeim (fromid, toid, message, datum) VALUES ' . implode(',', array_fill(0, $number, "($anna, $bram, 'Test', " . time() . ')')));
    };
    $group10 = ['grouprules' => '{"2":{"stored":10}}'];
    $fill(10);
    $check('mailbox: limit of the group', [$full([]), $full($group10)], [true, false]);
    $fill(11);
    $check('mailbox: above the limit of the group', [$full($group10), $full($group10 + ['maxarchive' => 100])], [true, true]);
    $check('mailbox: a limit that is too low is not a rule', $full(['grouprules' => '{"2":{"stored":9}}', 'maxarchive' => 100]), false);
    $sql("UPDATE #__uddeim_emn SET mailboxlimit = 11 WHERE userid = $bram");
    $check('mailbox: the limit of the user goes first', [$full([]), $full($group10)], [false, false]);
    $check('mailbox: the limit of another user', $api(['inboxlimit' => 1, 'maxarchive' => 100])->isInboxLimitReached($anna), false);
    $fill(12);
    $check('mailbox: above the limit of the user', [$full(['maxarchive' => 100]), $send($api(['inboxlimit' => 1, 'maxarchive' => 100]), $bram, $anna)], [true, 'full']);
    $check('mailbox: no limit for administrators', $full(['groupsadmin' => '2']), false);
    $sql("UPDATE #__uddeim_emn SET mailboxlimit = NULL WHERE userid = $bram");
    $check('mailbox: the general setting again', [$full(['maxarchive' => 100]), $full(['maxarchive' => 11])], [false, true]);

    $forget();
    $uddeim = $api();
    $question = $uddeim->sendUserMessage($anna, $bram, 'Question');
    $check('reply', $send($uddeim, $bram, $anna, 'Answer', $question), 'sent');
    $check('reply knows its message', $uddeim->getMessages($anna)[0]->replyid, $question);
    $check('reply to a message of others', $send($uddeim, $carla, $bram, 'Answer', $question), 'reply');

    // ------------------------------------------------------------ sendUserMessage: what the message is about
    $forget();
    $uddeim = $api(['allowbb' => 1]);
    $about = static function ($event): void {
        if ($event->getArgument('reference') === 'apitest:12') {
            $event->setArgument('title', 'My page');
            $event->setArgument('link', 'index.php?option=com_content&view=article&id=12');
        }
    };
    $app->getDispatcher()->addListener('onUddeimGetReference', $about);
    $id = $uddeim->sendUserMessage($anna, $bram, 'Hello', reference: 'apitest:12');
    $text = $uddeim->getMessage($bram, $id)->text;
    $check('reference: title above the text', [str_contains($text, 'My page'), str_ends_with($text, "\n\nHello")], [true, true]);
    $check('unknown reference: only the text', $uddeim->getMessage($bram, $uddeim->sendUserMessage($anna, $bram, 'Hello', reference: 'apitest:13'))->text, 'Hello');
    $app->getDispatcher()->removeListener('onUddeimGetReference', $about);

    // The quote comes from the browser: only what is on the page counts.
    $asked = null;
    $page  = static function ($event) use (&$asked): void {
        $asked = $event->getArgument('quote');
        $event->setArgument('title', 'My page');
        $event->setArgument('link', 'index.php?option=com_content&view=article&id=15');
        $event->setArgument('text', '<p>The <b>red</b>&nbsp;bike [b]is[/b] &lt;5 years&gt; old &amp; fast.</p><p hidden>Hidden</p><p>Second line</p><p>' . str_repeat('word ', 200) . '</p>');
    };
    $app->getDispatcher()->addListener('onUddeimGetReference', $page);
    $quote = static fn (string $selected, $by = null): string => ($by ?? $uddeim)->getMessage(
        $bram, ($by ?? $uddeim)->sendUserMessage($anna, $bram, 'Hello', reference: 'apitest:15', quote: $selected)
    )->text;
    $check('quote: below the title', str_ends_with($quote("red  bike\r\nSecond line"), "[/topurl]\n[quote]red  bike\nSecond line[/quote]\n\nHello"), true);
    $check('quote: the page gets the selected text', $asked, "red  bike\r\nSecond line");
    $check('quote: no BB code', str_contains($quote('bike [b]is[/b] <5 years> old & fast.'), '[quote]bike (b)is(/b) <5 years> old & fast.[/quote]'), true);
    $check('quote: only lines of the page', str_contains($quote("Second line\nI hate you"), '[quote]Second line[/quote]'), true);
    $check('quote: nothing of the page', str_contains($quote('I hate you'), '[quote]'), false);
    $check('quote: not longer than the maximum', preg_match('~\[quote\](.*)…\[/quote\]~', $quote(str_repeat('word ', 200)), $match) ? mb_strlen($match[1]) <= 499 : null, true);
    $text = $quote('Second line');
    $check('quote: HTML', str_contains($uddeim->getMessageHtml((object) ['text' => $text, 'type' => 'message', 'fromid' => $anna]), '</a><blockquote class="uddeim-quote">Second line</blockquote>Hello'), true);
    $check('quote: e-mail', str_ends_with(uddeIMgetPlainMailText($text), "id=15)\n> Second line\n\nHello"), true);
    $check('quote: without BB code', str_ends_with($quote('Second line', $api(['allowbb' => 0])), "id=15)\n> Second line\n\nHello"), true);
    $app->getDispatcher()->removeListener('onUddeimGetReference', $page);
    $uddeim = $api(['allowbb' => 1]);

    $pageTitle = '';
    $other     = static function ($event) use (&$pageTitle): void {
        if ($event->getArgument('reference') === 'apitest:14') {
            $event->setArgument('title', $pageTitle);
            $event->setArgument('link', 'index.php?option=com_content&view=article&id=14');
        }
    };
    $app->getDispatcher()->addListener('onUddeimGetReference', $other);

    foreach (['Bike <26 inch & 3 > 2' => '[b]Bike <26 inch & 3 > 2[/b]', '<script>alert(1)</script>Bike <26' => '[b]alert(1)Bike <26[/b]', '<img src=x onerror=alert(1)>Bike' => '[b]Bike[/b]'] as $pageTitle => $expected) {
        $text = $uddeim->getMessage($bram, $uddeim->sendUserMessage($anna, $bram, 'Hello', reference: 'apitest:14'))->text;
        $check('reference: title ' . $pageTitle, str_contains($text, $expected), true);
    }

    $app->getDispatcher()->removeListener('onUddeimGetReference', $other);

    // ------------------------------------------------------------ sendUserMessage: where the user wrote the message
    $origin = static fn (int $id): string => (string) $db->setQuery('SELECT origin FROM #__uddeim WHERE id = ' . $id)->loadResult();
    $check('origin is stored', $origin($uddeim->sendUserMessage($anna, $bram, 'Hello', origin: 'apitest')), 'apitest');
    $check('no origin', $origin($uddeim->sendUserMessage($anna, $bram, 'Hello')), '');
    $check('wrong name: no origin', $origin($uddeim->sendUserMessage($anna, $bram, 'Hello', origin: 'Api test')), '');

    // ------------------------------------------------------------ sendUserMessage: pause, several recipients, e-mail
    $forget();
    $uddeim = $api(['timedelay' => 3600]);
    $check('pause', [$send($uddeim, $anna, $bram), $send($uddeim, $anna, $carla)], ['sent', 'toosoon']);
    $check('several recipients', [$send($uddeim, $anna, $carla, 'Hello', 0, 1, 0), $send($uddeim, $anna, $member, 'Hello', 0, 1, 0)], ['sent', 'sent']);
    $sql("INSERT INTO #__uddeim_blocks (blocker, blocked) VALUES ($bram, $anna)");
    $check('without the pause, other rules still apply', $send($uddeim, $anna, $bram, 'Hello', 0, 1, 0), 'blocked');
    $sql("DELETE FROM #__uddeim_blocks WHERE blocker = $bram");

    $forget();
    $uddeim = $api(['emailtrafficenabled' => 1]);
    ApiTestMailer::$sent = 0;
    $check('e-mail', [$send($uddeim, $anna, $bram), ApiTestMailer::$sent], ['sent', 1]);
    $check('no e-mail when the extension does not want it', [$send($uddeim, $anna, $bram, 'Hello', 0, 0), ApiTestMailer::$sent], ['sent', 1]);
    $sql("UPDATE #__uddeim_emn SET status = 0 WHERE userid = $bram");
    $check('no e-mail when the recipient does not want it', [$send($uddeim, $anna, $bram), ApiTestMailer::$sent], ['sent', 1]);

    // ------------------------------------------------------------ Approval
    $forget();
    $uddeim = $api(['emailtrafficenabled' => 1]);
    $uddeim->sendUserMessage($anna, $bram, 'First');
    ApiTestMailer::$sent = 0;
    $sql("UPDATE #__uddeim_emn SET moderated = 1 WHERE userid = $anna");
    $held = $uddeim->sendUserMessage($anna, $bram, 'Wait');
    $check('held message has an ID', $held > 0, true);
    $check('recipient does not see it', [$uddeim->getMessage($bram, $held), count($uddeim->getMessages($bram)), $uddeim->getInboxTotalMessages($bram)], [null, 1, 1]);
    $check('sender sees that it is held', $uddeim->getMessage($anna, $held)?->held, true);
    $check('no e-mail yet', ApiTestMailer::$sent, 0);
    $check('sendNewMessageDelayed holds', $uddeim->getMessage($carla, $uddeim->sendNewMessageDelayed($carla, $bram, 'Wait'))?->held, true);

    // ------------------------------------------------------------ Event
    $forget();
    $events = [];
    $listener = static function ($event) use (&$events, $anna): void {
        if ((int) $event->getArgument('fromid') === $anna) {
            $events[] = [(int) $event->getArgument('id'), (int) $event->getArgument('toid'), (bool) $event->getArgument('held'), (bool) $event->getArgument('system')];
        }
    };
    $app->getDispatcher()->addListener('onUddeimAfterSaveMessage', $listener);
    $uddeim = $api();
    $first = $uddeim->sendUserMessage($anna, $bram, 'One');
    $second = $uddeim->sendNewMessageDelayed($anna, $carla, 'Two');
    $app->getDispatcher()->removeListener('onUddeimAfterSaveMessage', $listener);
    $check('event for each stored message', $events, [[$first, $bram, false, false], [$second, $carla, true, false]]);

    // ------------------------------------------------------------ sendNewMessage and sendNewSysMessage
    $forget();
    $sql("INSERT INTO #__uddeim_blocks (blocker, blocked) VALUES ($bram, $anna)");
    $check('sendNewMessage does not check blocks', $uddeim->sendNewMessage($anna, $bram, 'Hello') > 0, true);
    $sql("DELETE FROM #__uddeim_blocks WHERE blocker = $bram");
    $check('sendNewMessage to nobody', $uddeim->sendNewMessage($anna, $missing, 'Hello'), 0);

    $forget();
    $check('system message to one user', $uddeim->sendNewSysMessage($anna, 'one', "It's", 1, 0, 0, 0, $bram), 0);
    $message = $uddeim->getMessages($bram)[0];
    $check('as the site', [$message->type, $message->fromname, $message->text], ['system', 'System', "It's"]);
    $check('no reply to a system message', $send($uddeim, $bram, $anna, 'Answer', $message->id), 'reply');
    $named = $api();
    $named->config->sysm_username = 'Sport &amp; Games';        // as the settings page stores it
    uddeIMcheckConfig($named->pathtouser, $named->pathtoadmin, $named->config);
    $named->sendNewSysMessage(0, 'one', 'Hello', 1, 0, 0, 0, $bram);
    $check('name of the site in plain text', $named->getMessages($bram)[0]->fromname, 'Sport & Games');
    $check('message to a group', [$uddeim->sendNewSysMessage($anna, (string) $group, 'Group'), $uddeim->getMessages($member)[0]->fromname], [0, "API's anna"]);
    $check('only to that group', count($uddeim->getMessages($carla)), 0);
    $check('no recipients', $uddeim->sendNewSysMessage($anna, 'nobody', 'Hello', 1), 1);

    // ------------------------------------------------------------ Reading: who
    $forget();
    $id = $uddeim->sendUserMessage($anna, $bram, 'Secret');
    // Setting, who is logged in, whose messages => allowed.
    $cases = [[0, $bram, $bram, false], [1, $bram, $bram, true], [1, $carla, $bram, false], [1, 0, $bram, false], [2, 0, $bram, true], [2, $bram, 0, false]];

    foreach ($cases as [$setting, $identity, $reader, $allowed]) {
        $login($identity);
        $uddeim = $api(['apiread' => $setting]);
        $check("reading: setting $setting, " . ($identity ? ($identity === $reader ? 'own' : 'other user') : 'nobody logged in'), [
            $uddeim->canReadMessages($reader),
            $uddeim->getMessage($reader, $id) !== null,
            count($uddeim->getMessages($reader)),
            count($uddeim->getConversation($reader, $anna)),
        ], [$allowed, $allowed, (int) $allowed, (int) $allowed]);
        $check("marking: setting $setting", $uddeim->markAsRead($reader, $id, false), $allowed);
    }

    $login(0);
    $uddeim = $api();
    $check('no message of others', [$uddeim->getMessage($carla, $id), $uddeim->markAsRead($carla, $id)], [null, false]);
    $check('the sender cannot mark it', $uddeim->markAsRead($anna, $id), false);

    // ------------------------------------------------------------ Reading: which messages
    $forget();
    $one = $uddeim->sendUserMessage($anna, $bram, 'One');
    $two = $uddeim->sendUserMessage($bram, $anna, 'Two');
    $three = $uddeim->sendUserMessage($carla, $bram, 'Three');
    $four = $uddeim->sendUserMessage($anna, $bram, 'Four');
    $check('inbox, newest first', $ids($uddeim->getMessages($bram)), [$four, $three, $one]);
    $check('outbox', $ids($uddeim->getMessages($bram, 'outbox')), [$two]);
    $check('unknown box', $uddeim->getMessages($bram, "inbox' OR 1=1"), []);
    $check('limit and start', $ids($uddeim->getMessages($bram, 'inbox', 1, 1)), [$three]);
    $check('conversation', $ids($uddeim->getConversation($bram, $anna)), [$four, $two, $one]);
    $sql('UPDATE #__uddeim SET origin = ' . $db->quote('apitest') . " WHERE id IN ($two, $four)");
    $check('conversation: only of one origin', $ids($uddeim->getConversation($bram, $anna, origin: 'apitest')), [$four, $two]);
    $check('origin of a message', [$uddeim->getMessage($bram, $two)->origin, $uddeim->getMessage($bram, $one)->origin], ['apitest', '']);
    $check('mark as read', [$uddeim->markAsRead($bram, $four), $uddeim->getMessage($bram, $four)->read], [true, true]);
    $check('unread', $ids($uddeim->getMessages($bram, 'inbox', 20, 0, true)), [$three, $one]);
    $check('numbers', [$uddeim->getInboxTotalMessages($bram), $uddeim->getInboxUnreadMessages($bram), $uddeim->getInboxUnreadMessages($bram, $anna)], [3, 2, 1]);
    $readDate = static fn (): int => (int) $db->setQuery("SELECT toreaddate FROM #__uddeim WHERE id = $four")->loadResult();
    $check('date of reading', abs($readDate() - uddetime($uddeim->getConfiguration()->timezone)) < 60, true);
    $sql("UPDATE #__uddeim SET toreaddate = 5 WHERE id = $four");
    $uddeim->markAsRead($bram, $four);
    $check('reading again keeps the date', $readDate(), 5);
    $check('mark as unread', [$uddeim->markAsRead($bram, $four, false), $uddeim->getMessage($bram, $four)->read, $readDate()], [true, false, 0]);
    foreach ([0, 1, 3] as $mode) {
        $notices = $api(['cryptmode' => $mode, 'apiread' => 0]);
        $notices->sendNotice($bram, "Test's", "It's \\ [url=http://localhost/?id=1#1]x[/url] $mode");
        $notices->sendNotice($bram, "Test's", "Other [url=http://localhost/?id=11#11]x[/url] $mode");
        $notices->sendNotice($carla, "Test's", "Hers [url=http://localhost/?id=1#1]x[/url] $mode");
        $marked = [
            $notices->markNoticesAsRead($bram, "Test's", []), $notices->markNoticesAsRead($bram, 'Another', ['?id=1#1]']),
            $notices->markNoticesAsRead($anna, "Test's", ['?id=1#1]']), $notices->markNoticesAsRead($bram, "Test's", ['', '\\ [url', '?id=1#1]']),
            $notices->markNoticesAsRead($bram, "Test's", ['?id=1#1]']), $notices->getInboxUnreadMessages($carla), $notices->markNoticesAsRead($bram, "Test's", ['?id=11#11]']),
        ];
        $check("mode $mode: mark notices as read", $marked, [0, 0, 0, 1, 0, 1, 1]);
        $sql("DELETE FROM #__uddeim WHERE systemflag = 1 AND toid IN ($bram, $carla)");
    }
    $check('date is Unix time', abs($uddeim->getMessage($bram, $four)->date - time()) < 60, true);
    $check('date with another time zone', abs($api(['timezone' => 3])->getMessage($bram, $four)->date - (time() - 10800)) < 60, true);

    $sql("UPDATE #__uddeim SET archived = 1 WHERE id = $three");
    $sql("UPDATE #__uddeim SET totrash = 1 WHERE id = $one");
    $check('archive', [$ids($uddeim->getMessages($bram, 'archive')), $ids($uddeim->getMessages($bram))], [[$three], [$four]]);
    $check('trash is left out', [$uddeim->getMessage($bram, $one), $ids($uddeim->getConversation($bram, $anna))], [null, [$four, $two]]);
    $check('the sender still sees it', $uddeim->getMessage($anna, $one)?->text, 'One');
    $sql("UPDATE #__uddeim SET cryptmode = 2, crypthash = 'x' WHERE id = $four");
    $check('message with a password has no text', $uddeim->getMessage($bram, $four)?->text, null);
    $check('and links to the password page', str_contains($uddeim->getLinkToMessage($four), 'task=showpass'), true);

    // ------------------------------------------------------------ Summary of the inbox
    $forget();
    $one = $uddeim->sendUserMessage($anna, $bram, 'One');
    $two = $uddeim->sendUserMessage($carla, $bram, 'Two');
    $three = $uddeim->sendUserMessage($anna, $bram, 'Three');
    $sql("UPDATE #__uddeim SET toread = 1 WHERE id = $three");
    $sql("UPDATE #__uddeim SET cryptmode = 2 WHERE id = $two");
    $check('no summary when nobody is logged in', $uddeim->getInboxSummary(), null);
    $login($bram);
    $summary = $uddeim->getInboxSummary();
    $check('summary, newest first', [$summary['unread'], array_column($summary['items'], 'id'), array_column($summary['items'], 'unread')], [2, [$three, $two, $one], [false, true, true]]);
    $check('summary: sender', [$summary['items'][0]['sender_id'], $summary['items'][0]['sender']], [$anna, "API's anna"]);
    $check('summary: Unix time', abs($summary['items'][0]['timestamp'] - time()) < 60, true);
    $check('summary: addresses', [str_contains($summary['items'][1]['url'], 'task=showpass'), str_contains($summary['inboxUrl'], 'task=inbox')], [true, true]);
    $check('summary: limit', count($uddeim->getInboxSummary(1)['items']), 1);
    $check('no summary when reading is off', $api(['apiread' => 0])->getInboxSummary(), null);
    $sql("UPDATE #__uddeim_emn SET locked = 1 WHERE userid = $bram");
    $check('no summary for a locked user', $uddeim->getInboxSummary(), null);
    $sql("UPDATE #__uddeim_emn SET locked = 0 WHERE userid = $bram");
    $login(0);

    // ------------------------------------------------------------ Safe HTML
    $html = static fn (string $text, int $bb): string => $api(['allowbb' => $bb])->getMessageHtml((object) ['text' => $text, 'type' => 'message']);
    $check('HTML is escaped', $html('<b onclick="x">a</b> & b', 1), '&lt;b onclick=&quot;x&quot;&gt;a&lt;/b&gt; &amp; b');
    $check('new lines', str_contains($html("a\nb", 1), '<br'), true);
    $check('BB code', [$html('[b]a[/b]', 1), $html('[b]a[/b]', 0)], ['<span style="font-weight: bold">a</span>', '[b]a[/b]']);

    // A system or general message can have links, whatever users may do.
    $notice = static fn (int $from): string => $api(['allowbb' => 1])->getMessageHtml((object) ['text' => '[topurl=http://localhost/]a[/topurl]', 'type' => 'system', 'fromid' => $from]);
    $check('links in system messages', [$notice(0), $notice($anna)], array_fill(0, 2, '<a href="http://localhost/">a</a>'));

    // ------------------------------------------------------------ Notices
    foreach ([0, 1, 3] as $mode) {
        $uddeim = $api(['cryptmode' => $mode, 'blocksystem' => 1, 'inboxlimit' => 0]);
        $count = static fn (): int => count(array_filter($uddeim->getMessages($bram, 'inbox', 100), static fn (object $message): bool => $message->fromname === "Test's"));
        $before = $count();
        $text = "It's \\ [b]new[/b] $mode [url=http://localhost/?id=$mode#]x[/url]";
        $check("mode $mode: notice", [$uddeim->sendNotice($bram, "Test's", $text), $count() - $before], [true, 1]);
        $check("mode $mode: the same notice", [$uddeim->sendNotice($bram, "Test's", $text), $count() - $before], [true, 1]);
        $check("mode $mode: once", [$uddeim->sendNotice($bram, "Test's", "Other $text", once: "?id=$mode#"), $count() - $before], [true, 1]);
        $check("mode $mode: another notice", [$uddeim->sendNotice($bram, "Test's", "Other $text"), $count() - $before], [true, 2]);
        $check("mode $mode: once, still useful", [$uddeim->sendNotice($bram, "Test's", "Third $text", once: "?id=$mode#", isuseful: static fn (string $notice): bool => str_contains($notice, "It's")), $count() - $before], [true, 2]);
        $check("mode $mode: once, not useful anymore", [$uddeim->sendNotice($bram, "Test's", "Third $text", once: "?id=$mode#", isuseful: static fn (): bool => false), $count() - $before], [true, 3]);
    }
    $sql("UPDATE #__uddeim SET toread = 1, totrash = 1, totrashdate = datum WHERE toid = $bram AND systemflag = 1");
    $before = $count();
    $check('the same notice after deleting it', [$uddeim->sendNotice($bram, "Test's", $text), $count() - $before], [true, 0]);
    $check('no notice for an unknown user', $uddeim->sendNotice(999999999, "Test's", 'x'), false);

    foreach ([0, 1, 3] as $mode) {
        $uddeim = $api(['cryptmode' => $mode, 'blocksystem' => 1, 'inboxlimit' => 0]);
        $tell = static function (array $users, string $text, ...$options) use ($uddeim): array {
            $told = $uddeim->sendNotices($users, "Test's", $text, ...$options);
            sort($told);

            return $told;
        };
        $two = [min($bram, $carla), max($bram, $carla)];
        $before = $count();
        $check("mode $mode: notice for more users", [$tell([$bram, $carla, $bram, 0, 999999999], "All \\ $mode"), $count() - $before], [$two, 1]);
        $check("mode $mode: only new for one of them", [$uddeim->sendNotice($carla, "Test's", "Some $mode"), $tell([$bram, $carla], "Some $mode"), $count() - $before], [true, $two, 2]);
        $check("mode $mode: the same notice for more users", [$tell([$bram, $carla], "All \\ $mode"), $count() - $before], [$two, 2]);
        $check("mode $mode: once for more users", [$tell([$bram, $carla], "More $mode", once: "All \\ $mode"), $count() - $before], [$two, 2]);
        $sql("INSERT INTO #__uddeim_blocks (blocker, blocked) VALUES ($bram, $anna)");
        $check("mode $mode: not for a user who blocks the cause", $tell([$bram, $carla], "Block $mode", causedby: $anna), [$carla]);
        $sql("DELETE FROM #__uddeim_blocks WHERE blocker = $bram");
    }
    $check('notice for nobody', $uddeim->sendNotices([], "Test's", 'x'), []);

    // ------------------------------------------------------------ Links
    $check('link inside Joomla', str_starts_with($uddeim->getLinkToCompose($bram), "index.php?option=com_uddeim&task=new&recip=$bram"), true);
    $check('link for HTML', [str_starts_with($uddeim->getLinkToMessage($two, 1), 'http'), preg_match('/&(?!amp;)/', $uddeim->getLinkToMessage($two, 1))], [true, 0]);
    $check('link for e-mail', [str_starts_with($uddeim->getLinkToMessage($two, 2), 'http'), str_contains($uddeim->getLinkToMessage($two, 2), '&amp;')], [true, false]);

    foreach (['inbox' => 'inbox', 'outbox' => 'outbox', 'archive' => 'archive', 'trashcan' => 'trashcan', 'settings' => 'settings', 'compose' => 'new', 'contacts' => 'showlists'] as $box => $task) {
        $check("link to $box", str_contains($uddeim->getLinkToBox($box) . '&', "&task=$task&"), true);
    }

    // ------------------------------------------------------------ Attachments
    $id = $uddeim->sendUserMessage($anna, $bram, 'File');
    $name = 'file_' . bin2hex(random_bytes(16)) . '.txt';
    $check('attachment without a file', $uddeim->appendAttachment($id, $name, 'a.txt', bin2hex(random_bytes(16))), false);
    $check('attachment outside the folder', $uddeim->appendAttachment($id, '../../../configuration.php', 'a.txt', bin2hex(random_bytes(16))), false);
    $file = Attachments::path($name);

    if (is_writable(dirname($file))) {
        file_put_contents($file, 'test');
        $check('attachment without a message', $uddeim->appendAttachment($missing, $name, 'a.txt', bin2hex(random_bytes(16))), false);
        $check('attachment', $uddeim->appendAttachment($id, $name, "Anna's.txt", bin2hex(random_bytes(16))), true);
        $check('attachment is stored', $db->setQuery("SELECT filename FROM #__uddeim_attachments WHERE size = 4 AND mid = $id")->loadColumn(), ["Anna's.txt"]);
    } else {
        echo "SKIP attachments: the folder cannot be written\n";
    }
} catch (Throwable $e) {
    $failed++;
    echo 'FAIL ', get_class($e), ': ', $e->getMessage(), ' in ', $e->getFile(), ':', $e->getLine(), "\n";
}

echo "$passed passed, $failed failed\n";
exit($failed ? 1 : 0);
