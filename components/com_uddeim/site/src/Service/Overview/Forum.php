<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service\Overview;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\Database\DatabaseInterface;
use Kunena\Forum\Libraries\Factory\KunenaFactory;
use Kunena\Forum\Libraries\Forum\KunenaForum;
use Kunena\Forum\Libraries\Forum\Topic\KunenaTopicHelper;
use Kunena\Forum\Libraries\Route\KunenaRoute;
use Kunena\Forum\Libraries\User\KunenaUserHelper;

/** The Kunena forum, for one user. Kunena 6 or later decides which categories this user may read. */
final class Forum
{
    private ?bool $isReady = null;

    public function __construct(private DatabaseInterface $db, private int $userId)
    {
    }

    /**
     * Topics to which the user is subscribed, with replies of others that the user did not read yet.
     *
     * @return ?object total, url (page with all topics that the user is subscribed to) and items: title, count (new replies), name (of the last one who replied), date (Unix time), url.
     *                 null without a forum, or when the forum does not keep track of what users have read.
     */
    public function getNewReplies(int $limit): ?object
    {
        if ($limit < 1 || !$this->isAvailable()) {
            return null;
        }

        [$total, $topics] = KunenaTopicHelper::getLatestTopics(false, 0, $limit, [
            'subscribed' => 1,
            'where'      => ' AND EXISTS (SELECT 1 FROM ' . $this->db->quoteName('#__kunena_messages', 'm')
                . ' WHERE m.thread = tt.id AND ' . $this->getNewCondition() . ')',
        ]);
        $replies = $topics ? $this->describeReplies(array_map(static fn (object $topic): int => (int) $topic->id, $topics)) : [];
        $items   = [];

        foreach ($topics as $topic) {
            $reply = $replies[$topic->id] ?? null;

            if ($reply) {
                $items[] = (object) [
                    'title' => (string) $topic->subject,
                    'count' => (int) $reply->count,
                    'name'  => $this->getName($reply),
                    'date'  => (int) $reply->time,
                    // Kunena looks up the first unread reply when the user opens the topic.
                    'url'   => (string) $topic->getUrl(null, false, 'unread'),
                ];
            }
        }

        return (object) [
            'total' => (int) $total,
            'url'   => (string) KunenaRoute::_('index.php?option=com_kunena&view=topics&layout=user&mode=subscriptions', false),
            'items' => $items,
        ];
    }

    /** Is there a forum that keeps track of what users have read? */
    public function isAvailable(): bool
    {
        return $this->isReady() && KunenaFactory::getConfig()->showNew;
    }

    public function getProfileUrl(): string
    {
        return $this->isReady() ? (string) KunenaUserHelper::get($this->userId)->getURL(false) : '';
    }

    /** @return array<int, object> topic => count, and userid, name and time of the newest new reply */
    private function describeReplies(array $topicIds): array
    {
        $messages = $this->db->quoteName('#__kunena_messages', 'm');
        $query    = 'SELECT n.thread, n.count, l.userid, l.name, l.time FROM ('
            . 'SELECT m.thread, COUNT(*) AS count, MAX(m.id) AS last FROM ' . $messages
            . ' INNER JOIN ' . $this->db->quoteName('#__kunena_topics', 'tt') . ' ON tt.id = m.thread'
            . ' WHERE m.thread IN (' . implode(',', $topicIds) . ') AND ' . $this->getNewCondition() . ' GROUP BY m.thread'
            . ') AS n INNER JOIN ' . $this->db->quoteName('#__kunena_messages', 'l') . ' ON l.id = n.last';

        return $this->db->setQuery($query)->loadObjectList('thread');
    }

    /** Is message "m" of topic "tt" new for this user? The rules are those of KunenaTopicHelper::fetchNewStatus(). */
    private function getNewCondition(): string
    {
        $own = ' AND %1$s.user_id = ' . $this->userId;

        return 'm.hold = 0 AND m.moved = 0 AND m.userid <> ' . $this->userId
            . ' AND m.time > ' . (int) KunenaFactory::getSession()->getAllReadTime()
            . ' AND m.time > COALESCE((SELECT MAX(c.allreadtime) FROM ' . $this->db->quoteName('#__kunena_user_categories', 'c')
            . ' WHERE c.category_id = tt.category_id' . sprintf($own, 'c') . '), 0)'
            . ' AND m.time > COALESCE((SELECT MAX(r.time) FROM ' . $this->db->quoteName('#__kunena_user_read', 'r')
            . ' WHERE r.topic_id = tt.id' . sprintf($own, 'r') . '), 0)';
    }

    /** Kunena knows whether the forum shows names or user names. Guests and anonymous authors only have the name in the message. */
    private function getName(object $reply): string
    {
        $author = $reply->userid ? KunenaUserHelper::get((int) $reply->userid) : null;

        return $author && $author->exists() ? (string) $author->getName('', false) : (string) $reply->name;
    }

    private function isReady(): bool
    {
        if ($this->isReady === null) {
            $this->isReady = ComponentHelper::isEnabled('com_kunena') && class_exists(KunenaForum::class)
                && KunenaForum::installed() && KunenaForum::enabled();

            if ($this->isReady) {
                KunenaForum::setup();
            }
        }

        return $this->isReady;
    }
}
