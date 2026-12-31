<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimChat\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Uddeim\Component\Uddeim\Administrator\Helper\MessageFilter;
use Uddeim\Component\Uddeim\Administrator\Helper\Reports;

/**
 * The conversations of one user with other users. Texts, rules and sending come from the API of uddeIM.
 * System messages and messages of visitors have no conversation, so they are only in the inbox.
 */
final class Conversations
{
    private const MAX_CONVERSATIONS = 200;
    private const MAX_PEOPLE        = 10;
    private const PAGE              = 20;
    private const MAX_PAGE          = 100;

    /** Seconds that a request waits for another one that is sending a message */
    private const LOCK_TIME = 15;

    /** uddeIM keeps this name with each message from the window, and asks for its text with onUddeimGetOrigin. */
    public const ORIGIN = 'chat';

    /**
     * @param string $origin Only show messages with this origin. Empty: all messages of users
     * @param bool $pictures Without pictures, the window shows the initials
     */
    public function __construct(private \uddeIMAPI $api, private DatabaseInterface $db, private int $userId, private Online $online, private Presence $presence, private string $origin = '', private bool $pictures = true)
    {
    }

    public function getMaxLength(): int
    {
        return (int) $this->api->getConfiguration()->maxlength;
    }

    public function getLink(string $box): string
    {
        return $this->api->getLinkToBox($box, 2);
    }

    /** The window has no CAPTCHA, so it is not for users who have to solve one. */
    public function needsForm(): bool
    {
        return \uddeIMneedsCAPTCHA(\uddeIMgetGID($this->userId), $this->api->getConfiguration());
    }

    /** Unread messages of other users. */
    public function countUnread(): int
    {
        $query = 'SELECT COUNT(*) FROM ' . $this->db->quoteName('#__uddeim', 'a') . ' WHERE ' . $this->received() . $this->ofOrigin() . ' AND a.toread = 0';

        return (int) $this->db->setQuery($query)->loadResult();
    }

    /** The newest message that the user sent, or 0. */
    public function getLastSent(): int
    {
        $query = 'SELECT MAX(id) FROM ' . $this->db->quoteName('#__uddeim') . ' WHERE fromid = ' . $this->userId;

        return (int) $this->db->setQuery($query)->loadResult();
    }

    /** The newest conversations. "more": there are older ones. */
    public function getList(int $limit): array
    {
        $limit = max(self::PAGE, min(self::MAX_CONVERSATIONS, $limit));
        $table = $this->db->quoteName('#__uddeim', 'a');
        $query = 'SELECT partner, MAX(id) AS id, SUM(unread) AS unread FROM ('
            . 'SELECT a.fromid AS partner, a.id, CASE WHEN a.toread = 0 THEN 1 ELSE 0 END AS unread FROM ' . $table
            . ' WHERE ' . $this->received() . $this->ofOrigin()
            . ' UNION ALL SELECT a.toid AS partner, a.id, 0 AS unread FROM ' . $table
            . ' WHERE a.fromid = ' . $this->userId . ' AND a.toid > 0 AND a.toid <> ' . $this->userId
            . ' AND a.totrashoutbox = 0 AND a.systemflag = 0' . $this->ofOrigin()
            . ') AS m GROUP BY partner ORDER BY id DESC';
        $rows  = $this->db->setQuery($query, 0, $limit + 1)->loadObjectList();
        $more  = \count($rows) > $limit && $limit < self::MAX_CONVERSATIONS;
        $rows  = \array_slice($rows, 0, $limit);
        $list  = [];
        $this->preparePictures(array_column($rows, 'partner'));
        $online = $this->online->filter(array_column($rows, 'partner'));

        foreach ($rows as $row) {
            $message = $this->api->getMessage($this->userId, (int) $row->id);

            if (!$message) {
                continue;
            }

            $mine   = $message->fromid === $this->userId;
            $list[] = [
                'partner' => (int) $row->partner,
                'name'    => (string) ($mine ? $message->toname : $message->fromname),
                'mine'    => $mine,
                'text'    => $message->text === null ? Text::_('PLG_SYSTEM_UDDEIM_CHAT_LOCKED') : $this->getTeaser($message),
                'date'    => $message->date,
                'unread'  => (int) $row->unread,
                'picture' => $this->getPicture((int) $row->partner),
                'online'  => isset($online[(int) $row->partner]),
            ];
        }

        return ['conversations' => $list, 'more' => $more];
    }

    /** Does uddeIM show names while the user types? */
    public function hasSuggestions(): bool
    {
        return (bool) $this->api->getConfiguration()->useautocomplete;
    }

    /**
     * Users to write to. The rules are those of the field for the recipient in uddeIM: without the setting "Use
     * autocomplete", only the full name finds somebody.
     */
    public function find(string $term): array
    {
        $term            = trim($term);
        $config          = clone $this->api->getConfiguration();
        $config->usergid = \uddeIMgetGID($this->userId);
        $names           = $term === '' ? [] : [$term];

        if ($names && $config->useautocomplete) {
            $config->autocompleter = 1;     // upper and lower case are the same
            $names = mb_strlen($term) < (int) $config->autocompletestart ? [] : \uddeIMcompleteUserName($this->userId, $config, $term);
        }

        $ids = [];

        foreach (\array_slice($names, 0, self::MAX_PEOPLE) as $name) {
            $id = (int) \uddeIMgetIDfromName($name, $config, true);

            if ($id && $id !== $this->userId) {
                $ids[] = $id;
            }
        }

        return $this->describePeople($ids, $this->online->filter($ids));
    }

    public function hasOnlineList(): bool
    {
        return $this->online->hasList();
    }

    /** Users who are online now and can get a message from this user. Those who belong to the page come first, see PagePeople. */
    public function getOnline(string $page = ''): array
    {
        $people = $this->online->getPeople($page);
        $ids    = array_filter(array_keys($people), fn (int $id): bool => $this->api->canShowMessageLink($this->userId, $id));
        $more   = isset($ids[Online::MAX_PEOPLE]);  // the keys are still the places in the list
        unset($ids[Online::MAX_PEOPLE]);
        $answer = $this->describePeople($ids, array_fill_keys($ids, true));

        return ['people' => array_map(static fn (array $person): array => $person + ['here' => $people[$person['id']]], $answer), 'more' => $more];
    }

    private function describePeople(array $ids, array $online): array
    {
        $config = $this->api->getConfiguration();
        $this->preparePictures($ids);

        return array_map(fn (int $id): array => [
            'id'      => $id,
            'name'    => (string) \uddeIMgetRecipientNameFromID($id, $config),
            'picture' => $this->getPicture($id),
            'online'  => isset($online[$id]),
        ], array_values($ids));
    }

    /** The user closed the conversation or the page, or went to another one. */
    public function leave(int $partner): array
    {
        $this->presence->leave($this->userId, $partner);

        return [];
    }

    /**
     * One conversation, the oldest message first.
     *
     * @param bool $read The messages are on the screen
     * @param bool $active The user did something on the page a short time ago
     */
    public function show(int $partner, int $start, bool $read, bool $active = false): array
    {
        if ($partner < 1 || $partner === $this->userId) {
            return ['messages' => [], 'more' => false, 'closed' => '', 'name' => ''];
        }

        if ($read && $active) {
            $this->presence->see($this->userId, $partner);
        }

        $this->presence->check($partner, $this->userId);

        // All unread messages are on the first page, so that none stays unread without the user knowing.
        $limit    = $start ? self::PAGE : min(self::MAX_PAGE, max(self::PAGE, (int) $this->api->getInboxUnreadMessages($this->userId, $partner)));
        $found    = $this->api->getConversation($this->userId, $partner, $limit, $start, $this->origin);
        $messages = array_filter($found, static fn (object $message): bool => $message->type === 'message');
        $files    = $this->countAttachments(array_column($messages, 'id'));
        $reported = $this->findReported(array_column($messages, 'id'));
        $result   = [];

        foreach ($messages as $message) {
            $mine = $message->fromid === $this->userId;

            // A message with a password can only be read in uddeIM.
            if ($read && !$mine && !$message->read && $message->text !== null && $this->api->markAsRead($this->userId, $message->id)) {
                $message->read = true;
            }

            $result[] = $this->describe($message, $mine, $files[$message->id] ?? 0) + ['reported' => isset($reported[$message->id])];
        }

        return [
            'messages' => array_reverse($result),
            'more'     => \count($found) === $limit,
            'start'    => $start + \count($found),
            'name'     => (string) \uddeIMgetNameFromID($partner, $this->api->getConfiguration()),
            'picture'  => $start ? '' : $this->getPicture($partner),
            'online'   => !$start && isset($this->online->filter([$partner])[$partner]),
            'closed'   => $start ? '' : $this->whyNotWrite($partner),
            'block'    => $start ? '' : $this->getBlockState($partner),
            'compose'  => $this->api->getLinkToCompose($partner, 2),
        ];
    }

    /** Moves a message to the trash of this user. The other user keeps it, as with deleting in the mailbox. */
    public function delete(int $id): array
    {
        $message = $this->findOwn($id);

        if (!$message) {
            return ['done' => false];
        }

        $now = \uddetime($this->api->getConfiguration()->timezone);

        if ($message->fromid === $this->userId) {
            \uddeIMdeleteMessageFromOutbox($this->userId, $id, $now);
        } else {
            \uddeIMdeleteMessageFromInbox($this->userId, $id, $now);
        }

        return ['done' => true];
    }

    /** The reasons that the user can choose, or an empty list if the administrator turned off reporting. */
    public function getReportReasons(): array
    {
        $config = $this->api->getConfiguration();
        $list   = [];

        foreach ($config->reportspam ? Reports::reasons($config) : [] as $reason => $text) {
            $list[] = ['value' => (string) $reason, 'text' => $text];
        }

        return $list;
    }

    /** Reports a received message to the administrators, in the same way as the mailbox. */
    public function report(int $id, string $reason): array
    {
        $config  = $this->api->getConfiguration();
        $message = $this->findOwn($id);

        if (!$message || $message->toid !== $this->userId || !\in_array($reason, array_column($this->getReportReasons(), 'value'), true)) {
            return ['done' => false];
        }

        $row = \uddeIMselectInboxMessage($this->userId, $id, $config, 0)[0] ?? null;

        if ($row && !\uddeIMgetSpamStatus($id)) {
            Reports::add($row, $reason, $config);
            \uddeIMnotifySpam($this->userId, 0, $row->fromid, $row->toid, $config, $row->publicname, $reason);
        }

        return ['done' => (bool) $row];
    }

    public function block(int $partner, bool $isBlocked): array
    {
        $state = $this->getBlockState($partner);

        if ($state === 'no' && $isBlocked) {
            \uddeIMinsertBlockerBlocked($this->userId, $partner);
        } elseif ($state === 'yes' && !$isBlocked) {
            \uddeIMpurgeBlockerBlocked($this->userId, $partner);
        }

        return ['done' => $state !== ''];
    }

    /** Did this user block the other one? "yes", "no", or an empty string if that is not possible, as with administrators. */
    private function getBlockState(int $partner): string
    {
        $config = $this->api->getConfiguration();

        if (!$config->blocksystem || $partner < 1 || $partner === $this->userId || !\uddeIMgetUserExists($partner)) {
            return '';
        }

        if (\uddeIMcheckBlockerBlocked($this->userId, $partner)) {
            return 'yes';
        }

        $group = \uddeIMgetGID($partner);

        return \uddeIMisAdmin($group) || \uddeIMisAdmin2($group, $config) ? '' : 'no';
    }

    /** A message that this user has in a conversation, or null. */
    private function findOwn(int $id): ?object
    {
        $message = $id > 0 ? $this->api->getMessage($this->userId, $id) : null;

        return $message && $message->type === 'message' && $message->fromid > 0 && $message->toid > 0 ? $message : null;
    }

    /** @return array<int, mixed> the messages that this user reported, as keys */
    private function findReported(array $ids): array
    {
        if (!$ids || !$this->api->getConfiguration()->reportspam) {
            return [];
        }

        $query = 'SELECT mid FROM ' . $this->db->quoteName('#__uddeim_spam') . ' WHERE toid = ' . $this->userId
            . ' AND reason <> ' . $this->db->quote(Reports::AUTOMATIC) . ' AND mid IN (' . implode(',', array_map('intval', $ids)) . ')';

        return array_flip(array_map('intval', $this->db->setQuery($query)->loadColumn()));
    }

    /**
     * @param string $about Reference to the page that the message is about, see onUddeimGetReference in the API
     * @param ?int $after The message can have been sent already, by an earlier try or another tab. This was the newest message
     *                    that the browser knew before
     * @param bool $old The message waited so long, for example in a closed browser, that the user has to decide
     * @param string $quote The text that the user selected on that page
     *
     * @return array sent, id and held, or wait (seconds before another try), or refused (text for the user)
     */
    public function send(int $partner, string $message, string $about = '', ?int $after = null, bool $old = false, string $quote = ''): array
    {
        // Several tabs can send the same message at the same time. One by one, the second request finds the message of the first.
        // The name is for the whole database server, where other sites can be.
        $name = "CONCAT('uddeim_chat_', MD5(CONCAT(DATABASE(), " . $this->db->quote('|' . $this->db->getPrefix() . '|' . $this->userId) . ')))';

        if (!$this->db->setQuery('SELECT GET_LOCK(' . $name . ', ' . self::LOCK_TIME . ')')->loadResult()) {
            throw new \RuntimeException('Another request of this user is still sending a message.');     // the browser tries again
        }

        try {
            return $this->sendNow($partner, $message, $about, $after, $old, $quote);
        } finally {
            $this->db->setQuery('SELECT RELEASE_LOCK(' . $name . ')')->loadResult();
        }
    }

    private function sendNow(int $partner, string $message, string $about, ?int $after, bool $old, string $quote): array
    {
        $earlier = $after === null ? 0 : $this->findSent($partner, $message, $after, $about !== '');

        if ($earlier) {
            return ['sent' => true, 'id' => $earlier];
        }

        if ($old) {
            return ['refused' => $this->explain('old')];
        }

        $config = $this->api->getConfiguration();

        if ($this->needsForm()) {
            return ['refused' => $this->explain('captcha')];
        }

        // No e-mail while the recipient looks at this conversation.
        $notify = $this->presence->needsEmail($partner, $this->userId) ? 1 : 0;
        $reason = '';
        $id     = $this->api->sendUserMessage($this->userId, $partner, $message, $this->findReplyId($partner), $reason, $notify, 1, $about, self::ORIGIN, $quote);

        if ($reason === 'toosoon') {
            $passed = \uddetime($config->timezone) - (int) \uddeIMgetEMNlastsent($this->userId);

            return ['wait' => max(1, (int) $config->timedelay - $passed + 1)];
        }

        // Without this setting, the sender may not notice the block. The form of uddeIM does the same.
        if (!$id && !($reason === 'blocked' && !$config->blockalert)) {
            return ['refused' => $this->explain($reason)];
        }

        if ($id) {
            $this->presence->afterSending($partner, $this->userId, (int) $id);
        }

        return ['sent' => true, 'id' => (int) $id, 'held' => !$id && $this->wouldBeHeld($partner, $message)];
    }

    /** A message to a user with a hidden block is not stored, but it must look the same as a message to other users. */
    private function wouldBeHeld(int $partner, string $message): bool
    {
        return \uddeIMgetEMNmoderated($this->userId)
            || MessageFilter::check(trim(\uddeIMstripTags($message)), $this->userId, [$partner], $this->api->getConfiguration());
    }

    /** The message with this text that the user sent after the given one, or 0. */
    private function findSent(int $partner, string $message, int $after, bool $hasTitle): int
    {
        // uddeIM can store an emoji as a number, and removes tags that the user may not use.
        $simplify = static fn (string $text): string => preg_replace('/\s+/u', '', html_entity_decode($text, ENT_QUOTES, 'UTF-8')) ?? '';

        $message = $simplify($message);

        foreach ($this->api->getConversation($this->userId, $partner, self::PAGE) as $sent) {
            $text = $simplify((string) $sent->text);

            // The title of the page that the message is about is above the text.
            if ($sent->id > $after && $sent->fromid === $this->userId && ($text === $message || ($hasTitle && str_ends_with($text, $message)))) {
                return $sent->id;
            }
        }

        return 0;
    }

    /** Text for the user, or an empty string if the user can try to write. */
    private function whyNotWrite(int $partner): string
    {
        $config = $this->api->getConfiguration();

        if ($this->needsForm()) {
            return $this->explain('captcha');
        }

        if (
            $this->api->canSendMessage($this->userId, $partner, $reason)
            || ($reason === 'blocked' && !$config->blockalert)
            || ($reason === 'group' && $this->findReplyId($partner))      // an answer can be allowed
        ) {
            return '';
        }

        return $this->explain($reason);
    }

    private function explain(string $reason): string
    {
        $key = match ($reason) {
            'captcha'                                            => 'CAPTCHA',
            'old'                                                => 'OLD',
            'empty'                                              => 'EMPTYTEXT',
            'badword'                                            => 'BADWORD',
            'daylimit'                                           => 'DAYLIMIT',
            'full'                                               => 'FULL',
            'sender', 'locked', 'newmember'                      => 'NOTNOW',
            'recipient', 'self', 'banned', 'blocked', 'group'    => 'RECIPIENT',
            default                                              => 'ERROR',
        };

        return Text::_('PLG_SYSTEM_UDDEIM_CHAT_' . $key);
    }

    /** The newest message of the other user that can be answered, or 0. */
    private function findReplyId(int $partner): int
    {
        $query = 'SELECT MAX(a.id) FROM ' . $this->db->quoteName('#__uddeim', 'a') . ' WHERE ' . $this->received()
            . ' AND a.fromid = ' . $partner . ' AND a.disablereply = 0';

        return (int) $this->db->setQuery($query)->loadResult();
    }

    private function describe(object $message, bool $mine, int $files): array
    {
        [$text, $quote] = $this->splitQuote($message);

        return [
            'id'     => $message->id,
            'mine'   => $mine,
            'date'   => $message->date,
            'read'   => $message->read,
            'held'   => $message->held,
            'locked' => $message->text === null,
            'html'   => $this->toHtml($message, $text),
            'quote'  => $quote === '' ? '' : $this->toHtml($message, $quote),
            'files'  => $files,
            'url'    => $mine ? $this->getLink('outbox') : $this->api->getLinkToMessage($message->id, 2),
        ];
    }

    /** An answer written in uddeIM can have the earlier message below it. Here the user sees that message already. */
    private function splitQuote(object $message): array
    {
        $divider = (string) $this->api->getConfiguration()->quotedivider;
        $text    = (string) $message->text;
        $parts   = $divider === '' ? [$text] : explode($divider, $text, 2);

        return trim($parts[0]) === '' || !isset($parts[1]) ? [trim($text), ''] : [trim($parts[0]), trim($parts[1])];
    }

    private function toHtml(object $message, string $text): string
    {
        $part       = clone $message;
        $part->text = $text;

        return $this->api->getMessageHtml($part);
    }

    private function getTeaser(object $message): string
    {
        $html = str_replace('<br />', ' ', $this->toHtml($message, $this->splitQuote($message)[0]));
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8')) ?? '');

        return mb_strlen($text) > 80 ? mb_substr($text, 0, 79) . '…' : ($text ?: '…');
    }

    /** Loads the pictures of a list together, if the source can do that. */
    private function preparePictures(array $ids): void
    {
        $this->guardPicture(static fn (object $config) => \uddeIMpreloadPics($ids, $config));
    }

    /** Address of the picture from the source that is selected in uddeIM, for example Kunena. Empty if there is none. */
    private function getPicture(int $id): string
    {
        $html = $this->guardPicture(static fn (object $config) => \uddeIMgetPicOnly($id, $config, true));

        // The initials are clearer than a picture for "no picture". The style "modern" does the same.
        return preg_match('~<img\b[^>]*?\ssrc=(["\'])(.*?)\1~is', $html, $match) && !preg_match('~nophoto|noavatar|no_photo~i', $match[2])
            ? html_entity_decode($match[2], ENT_QUOTES, 'UTF-8') : '';
    }

    /** The pictures come from other extensions. Without them the window still works. */
    private function guardPicture(callable $action): string
    {
        $config = $this->api->getConfiguration();

        if (!$this->pictures || (!$config->showcbpic && !$config->gravatar)) {
            return '';
        }

        // If the site shows warnings of PHP, one from the source of the pictures would make the answer unreadable.
        ob_start();

        try {
            require_once JPATH_SITE . '/components/com_uddeim/getpiclink.php';

            return (string) $action($config);
        } catch (\Throwable $e) {
            return '';
        } finally {
            ob_end_clean();
        }
    }

    /** @return array<int, int> message => number of attachments */
    private function countAttachments(array $ids): array
    {
        if (!$ids) {
            return [];
        }

        $query = 'SELECT mid, COUNT(*) AS files FROM ' . $this->db->quoteName('#__uddeim_attachments')
            . ' WHERE mid IN (' . implode(',', array_map('intval', $ids)) . ') GROUP BY mid';

        return array_map('intval', $this->db->setQuery($query)->loadAssocList('mid', 'files'));
    }

    /** Messages of other users in the inbox, the same ones as in getConversation() of the API. */
    private function received(): string
    {
        return 'a.toid = ' . $this->userId . ' AND a.fromid > 0 AND a.fromid <> ' . $this->userId
            . ' AND a.totrash = 0 AND a.archived = 0 AND a.' . $this->db->quoteName('delayed') . ' = 0 AND a.systemflag = 0' . \uddeIMnotExpired('a.');
    }

    private function ofOrigin(): string
    {
        return $this->origin === '' ? '' : ' AND a.origin = ' . $this->db->quote($this->origin);
    }
}
