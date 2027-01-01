<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service\Overview;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use Uddeim\Component\Uddeim\Site\Service\OnlineStatus;

/** The newest conversations of one user, the messages with a star, and the unread notices of the forum and other extensions. */
final class Messages
{
    private const TEXT_LENGTH = 90;

    /** Messages with a password, see the setting "Encryption" */
    private const WITH_PASSWORD = [2, 4];

    /** Conditions for received messages "a" that are in the inbox */
    private string $received;

    public function __construct(
        private DatabaseInterface $db,
        private \uddeIMAPI $api,
        private object $config,
        private int $userId,
        private Pictures $pictures
    ) {
        $this->received = 'a.toid = ' . $userId . ' AND a.totrash = 0 AND a.archived = 0 AND a.' . $db->quoteName('delayed') . ' = 0'
            . \uddeIMnotExpired('a.');
    }

    /**
     * @return object unread (number of messages), inbox, compose (addresses) and items: id (of the other user, 0 for a
     *                visitor), name, picture, online, text, date (Unix time), unread, mine (the user wrote the newest message),
     *                url and quick (attributes of a link for a short answer, can be empty)
     */
    public function getConversations(int $limit): object
    {
        $newest = $this->findNewest($limit);
        $rows   = $this->load(array_column($newest, 'id'));
        $users  = array_filter(array_map(static fn (object $item): int => max(0, (int) $item->partner), $newest));
        $items  = [];
        $this->pictures->prepare($users);

        if ($this->config->showonline) {
            OnlineStatus::preload($users, $this->config);
        }

        foreach ($newest as $item) {
            $row = $rows[$item->id] ?? null;

            if (!$row) {
                continue;
            }

            $partner = max(0, (int) $item->partner);
            $mine    = $partner && (int) $row->fromid === $this->userId;
            $write   = $partner && ($mine ? $row->toname : $row->fromname) !== null
                && $this->api->canShowMessageLink($this->userId, $partner);
            $items[] = (object) [
                'id'      => $partner,
                'name'    => $mine
                    ? (string) \uddeIMevaluateUsername($row->toname, $row->toid, null)
                    : (string) \uddeIMevaluateUsername($row->fromname, $row->fromid, $row->publicname),
                'picture' => $this->pictures->get($partner),
                'online'  => $partner && $this->config->showonline && OnlineStatus::isOnline($partner, $this->config),
                'text'    => $this->shorten($row),
                'date'    => $this->getTime($row),
                'unread'  => (int) $item->unread,
                'mine'    => $mine,
                'url'     => $this->getUrl($row, $partner, $mine),
                'compose' => $write ? $this->api->getLinkToCompose($partner, 2) : '',
                'quick'   => $write ? $this->api->getQuickMessageAttributes($partner, 'inline') : '',
            ];
        }

        return (object) [
            'unread'  => $this->count('a.toread = 0 AND a.systemflag <> 1'),
            'inbox'   => $this->api->getLinkToBox('inbox', 2),
            'compose' => $this->api->getLinkToBox('compose', 2),
            'items'   => $items,
        ];
    }

    /**
     * The newest messages in the inbox that the user gave a star.
     *
     * @return ?object total, url (all these messages, empty without the filter of the inbox) and items: name, text, date (Unix
     *                 time), unread, url. null without such messages, or when the administrator does not allow stars.
     */
    public function getFlagged(int $limit): ?object
    {
        $total = $this->config->allowflagged ? $this->count('a.flagged <> 0') : 0;

        if (!$total) {
            return null;
        }

        $items = [];

        foreach ($this->load($this->findIds('a.flagged <> 0', $limit)) as $row) {
            $items[] = (object) [
                'name'   => $row->systemflag ? $this->getSystemName($row) : (string) \uddeIMevaluateUsername($row->fromname, $row->fromid, $row->publicname),
                'text'   => $this->shorten($row),
                'date'   => $this->getTime($row),
                'unread' => !$row->toread,
                // The message itself: in a conversation, it can be far back.
                'url'    => $this->getUrl($row, 0, false),
            ];
        }

        $itemId = $this->api->getItemid();
        $query  = \uddeIMmailboxListQuery(['filter_flagged' => 1, 'filter_kind' => 0]) . ($itemId ? '&Itemid=' . (int) $itemId : '');

        return (object) [
            'total' => $total,
            'url'   => $this->config->enablefilter ? Route::_('index.php?option=com_uddeim&task=inbox' . $query, false) : '',
            'items' => $items,
        ];
    }

    /**
     * Unread messages that no user wrote, such as those of the forum, an event or the administrator.
     *
     * @return ?object total, url (all messages) and items: name, text, date (Unix time), url. null without unread notices.
     */
    public function getNotices(int $limit): ?object
    {
        $total = $this->count('a.toread = 0 AND a.systemflag = 1');

        if (!$total) {
            return null;
        }

        $items = [];

        foreach ($this->load($this->findIds('a.toread = 0 AND a.systemflag = 1', $limit)) as $row) {
            $items[] = (object) [
                'name' => $this->getSystemName($row),
                'text' => $this->shorten($row),
                'date' => $this->getTime($row),
                'url'  => $this->getUrl($row, 0, false),
            ];
        }

        return (object) ['total' => $total, 'url' => $this->api->getLinkToBox('inboxall', 2), 'items' => $items];
    }

    private function count(string $where): int
    {
        $query = 'SELECT COUNT(*) FROM ' . $this->db->quoteName('#__uddeim', 'a') . ' WHERE ' . $this->received . ' AND ' . $where;

        return (int) $this->db->setQuery($query)->loadResult();
    }

    /** @return int[] the newest received messages first */
    private function findIds(string $where, int $limit): array
    {
        $query = 'SELECT a.id FROM ' . $this->db->quoteName('#__uddeim', 'a') . ' WHERE ' . $this->received . ' AND ' . $where
            . ' ORDER BY a.datum DESC, a.id DESC';

        return $this->db->setQuery($query, 0, $limit)->loadColumn();
    }

    /** The name of the system is stored with HTML entities. */
    private function getSystemName(object $row): string
    {
        return html_entity_decode((string) $row->systemmessage, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Every message of a visitor is on its own, because visitors have no account.
     *
     * @return object[] partner (ID of the user, for a visitor a negative number), id (newest message), unread
     */
    private function findNewest(int $limit): array
    {
        $table = $this->db->quoteName('#__uddeim', 'a');
        $query = 'SELECT partner, MAX(id) AS id, SUM(unread) AS unread FROM ('
            . 'SELECT CASE WHEN a.fromid > 0 THEN a.fromid ELSE -a.id END AS partner, a.id, CASE WHEN a.toread = 0 THEN 1 ELSE 0 END AS unread FROM ' . $table
            . ' WHERE ' . $this->received . ' AND a.fromid <> ' . $this->userId . ' AND a.systemflag = 0'
            . ' UNION ALL SELECT a.toid AS partner, a.id, 0 AS unread FROM ' . $table
            . ' WHERE a.fromid = ' . $this->userId . ' AND a.toid > 0 AND a.toid <> ' . $this->userId
            . ' AND a.totrashoutbox = 0 AND a.systemflag = 0'
            . ') AS m GROUP BY partner ORDER BY id DESC';

        return $this->db->setQuery($query, 0, $limit)->loadObjectList();
    }

    /** @return array<int, object> messages with fromname and toname, in the order of the IDs */
    private function load(array $ids): array
    {
        if (!$ids) {
            return [];
        }

        $name  = $this->config->realnames ? 'name' : 'username';
        $query = 'SELECT a.*, f.' . $name . ' AS fromname, t.' . $name . ' AS toname FROM ' . $this->db->quoteName('#__uddeim', 'a')
            . ' LEFT JOIN ' . $this->db->quoteName('#__users', 'f') . ' ON f.id = a.fromid'
            . ' LEFT JOIN ' . $this->db->quoteName('#__users', 't') . ' ON t.id = a.toid'
            . ' WHERE a.id IN (' . implode(',', array_map('intval', $ids)) . ')';

        $rows = $this->db->setQuery($query)->loadObjectList('id');

        return array_intersect_key(array_replace(array_flip($ids), $rows), $rows);
    }

    private function getTime(object $row): int
    {
        return (int) $row->datum - (int) ((float) $this->config->timezone * 3600);
    }

    /** The conversation if uddeIM has that page, otherwise the message. */
    private function getUrl(object $row, int $partner, bool $mine): string
    {
        $itemId = $this->api->getItemid();
        $itemId = $itemId ? '&Itemid=' . (int) $itemId : '';

        if ($partner && $this->config->enablepostbox) {
            return Route::_('index.php?option=com_uddeim&task=postboxuser&recip=' . $partner . $itemId, false);
        }

        $task = ($mine ? 'showout' : 'show') . (\in_array((int) $row->cryptmode, self::WITH_PASSWORD, true) ? 'pass' : '');

        return Route::_('index.php?option=com_uddeim&task=' . $task . '&messageid=' . (int) $row->id . $itemId, false);
    }

    /** The start of the message in plain text, without the earlier message that an answer can have below it. */
    private function shorten(object $row): string
    {
        $text = \uddeIMgetMessage($row->message, '', $row->cryptmode, $row->crypthash, $this->config->cryptkey, $isReadable);

        if (!$isReadable) {
            return Text::_('COM_UDDEIM_OVERVIEW_LOCKED');
        }

        $text    = stripslashes((string) $text);

        // As in the inbox: the first line of a message from the site itself says what it is about.
        if ((int) $row->systemflag === 1 && !$row->fromid) {
            $text = explode("\n", ltrim($text), 2)[0];
        }

        $divider = (string) $this->config->quotedivider;
        $parts   = $divider === '' ? [$text] : explode($divider, $text, 2);
        $html    = $this->api->getMessageHtml((object) [
            // An answer below the earlier message: show that text instead of nothing.
            'text' => trim($parts[0]) === '' && isset($parts[1]) ? $parts[1] : $parts[0],
            'type' => (int) $row->systemflag === 1 ? 'system' : 'message',
        ]);
        $text = html_entity_decode(strip_tags(str_replace('<br />', ' ', $html)), ENT_QUOTES, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

        return mb_strlen($text) > self::TEXT_LENGTH ? rtrim(mb_substr($text, 0, self::TEXT_LENGTH - 1)) . '…' : ($text ?: '…');
    }
}
