<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimChat\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Session\Session;
use Joomla\Database\DatabaseInterface;
use Kunena\Forum\Libraries\Forum\KunenaForum;
use Kunena\Forum\Libraries\Forum\Topic\KunenaTopicHelper;

/**
 * Users who belong to the page: who wrote in a topic of Kunena, and the organizer and attendees of an event of JEM.
 *
 * The page decides what the user may see. So the server signs the answer when it makes the page, and the browser sends it
 * back with the question who is online. For another extension, add a case to find() and to filter().
 */
final class PagePeople
{
    public function __construct(private CMSApplicationInterface $app, private DatabaseInterface $db)
    {
    }

    /** What the script has to send back, or an empty string if there is nobody to show for this page. */
    public function getKey(): string
    {
        try {
            $page = $this->find();
        } catch (\Throwable $e) {
            $page = '';     // an unknown version of the other extension: the list is the same as on other pages
        }

        return $page ? $page . '-' . $this->sign($page) : '';
    }

    /**
     * @param int[] $ids users who are online
     *
     * @return int[] those who belong to the page
     */
    public function filter(string $key, array $ids): array
    {
        [$type, $id, $hash] = explode('-', $key, 3) + ['', '', ''];
        $id = (int) $id;

        if (!$ids || $id < 1 || !hash_equals($this->sign($type . '-' . $id), $hash)) {
            return [];
        }

        $users   = ' IN (' . implode(',', array_map('intval', $ids)) . ')';
        $queries = [
            // Only messages that have the name of the user now. #__kunena_user_topics can be out of date.
            'topic'     => ['SELECT DISTINCT userid FROM #__kunena_messages WHERE thread = ' . $id . ' AND hold = 0 AND moved = 0 AND userid' . $users],
            'host'      => ["SELECT created_by FROM #__jem_events WHERE id = $id AND COALESCE(created_by_alias, '') = '' AND created_by" . $users],
            'attendees' => ['SELECT uid FROM #__jem_register WHERE event = ' . $id . ' AND status = 1 AND waiting = 0 AND uid' . $users],
        ];
        $queries['event'] = [...$queries['host'], ...$queries['attendees']];
        $found            = [];

        foreach ($queries[$type] ?? [] as $query) {
            array_push($found, ...$this->db->setQuery($query)->loadColumn());
        }

        return array_values(array_unique(array_map('intval', $found)));
    }

    private function find(): string
    {
        $input = $this->app->getInput();
        $id    = $input->getInt('id', 0);

        if ($id < 1) {
            return '';
        }

        $type = match ($input->getCmd('option') . '.' . $input->getCmd('view')) {
            'com_kunena.topic' => $this->canReadTopic($id) ? 'topic' : '',
            'com_jem.event'    => $this->findEventType(),
            default            => '',
        };

        return $type ? $type . '-' . $id : '';
    }

    private function canReadTopic(int $id): bool
    {
        if (!class_exists(KunenaForum::class)) {
            return false;
        }

        $topic = KunenaTopicHelper::get($id);

        return $topic->exists() && $topic->isAuthorised('read');
    }

    /** JEM has many rules for who sees the names. So look whether they are on the page. */
    private function findEventType(): string
    {
        $html = (string) $this->app->getDocument()->getBuffer('component');
        $host = str_contains($html, 'class="createdby');

        // With the setting "only the user" (4), the list has no other names.
        $attendees = str_contains($html, 'jem-registered-list') && class_exists(\JemHelper::class)
            && (int) \JemHelper::globalattribs()->get('event_show_attendeenames', 2) !== 4;

        return $host && $attendees ? 'event' : ($host ? 'host' : ($attendees ? 'attendees' : ''));
    }

    /** Only valid for this user, until the user logs out. */
    private function sign(string $page): string
    {
        return hash_hmac('sha256', 'uddeim_chat|' . $page . '|' . Session::getFormToken(), (string) $this->app->get('secret'));
    }
}
