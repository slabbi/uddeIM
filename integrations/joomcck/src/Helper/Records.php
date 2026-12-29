<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimJoomcck\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

/**
 * The records of JoomCCK, read from its tables: the helpers of JoomCCK only work after its own page has started.
 */
final class Records
{
    /** @var array<int, ?object> */
    private array $records = [];

    public function __construct(private DatabaseInterface $db)
    {
    }

    public function find(int $id): ?object
    {
        if ($id < 1) {
            return null;
        }

        if (!\array_key_exists($id, $this->records)) {
            $db    = $this->db;
            $query = $db->getQuery(true)
                ->select($db->quoteName(
                    ['r.id', 'r.title', 'r.user_id', 'r.published', 'r.hidden', 'r.access', 'r.ctime', 'r.extime', 'r.categories', 's.access', 's.published', 's.params', 't.published', 't.params'],
                    ['id', 'title', 'user_id', 'published', 'hidden', 'access', 'ctime', 'extime', 'categories', 'section_access', 'section_published', 'section_params', 'type_published', 'type_params']
                ))
                ->from($db->quoteName('#__js_res_record', 'r'))
                ->join('INNER', $db->quoteName('#__js_res_sections', 's'), $db->quoteName('s.id') . ' = ' . $db->quoteName('r.section_id'))
                ->join('INNER', $db->quoteName('#__js_res_types', 't'), $db->quoteName('t.id') . ' = ' . $db->quoteName('r.type_id'))
                ->where($db->quoteName('r.id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER);
            $this->records[$id] = $db->setQuery($query)->loadObject() ?: null;
        }

        return $this->records[$id];
    }

    /**
     * May this user open the record? Stricter than JoomCCK for moderators, because it does not know their extra rights.
     * The author can always open the own record.
     *
     * @param bool $publishing JoomCCK tells about a new record just before it stores that the record is published
     */
    public function mayRead(object $record, User $user, bool $publishing = false): bool
    {
        $levels = $user->getAuthorisedViewLevels();

        if (!$record->section_published || !$record->type_published || !\in_array((int) $record->section_access, $levels, true)) {
            return false;
        }

        // The administrator can take a section offline for everyone.
        if (!(new Registry((string) $record->section_params))->get('general.status', 1)) {
            return false;
        }

        if ($user->id && (int) $user->id === (int) $record->user_id) {
            return true;
        }

        $now = Factory::getDate()->toSql();

        return ($record->published || $publishing) && !$record->hidden && \in_array((int) $record->access, $levels, true)
            && (string) $record->ctime <= $now
            // Older versions of JoomCCK have a zero date for a record that does not expire.
            && (!$record->extime || str_starts_with($record->extime, '0000') || $record->extime > $now)
            && $this->mayReadCategories($record, $levels);
    }

    /**
     * May this user read the comment? Its author can choose an access level, or make it private. The same rules as the page of
     * JoomCCK, but stricter for moderators of one section.
     *
     * @param bool $isReply the ID is of the comment above it: JoomCCK does not tell the ID of the reply
     */
    public function mayReadComment(int $id, object $record, User $user, bool $isReply = false): bool
    {
        $db    = $this->db;
        $query = $db->getQuery(true)
            ->select($db->quoteName(['user_id', 'access', 'private']))
            ->from($db->quoteName('#__js_res_comments'))
            ->where($db->quoteName($isReply ? 'parent_id' : 'id') . ' = :id')
            ->order($db->quoteName('id') . ' DESC')
            ->bind(':id', $id, ParameterType::INTEGER);
        $comment = $db->setQuery($query, 0, 1)->loadObject();

        if (!$comment || (int) $comment->user_id === (int) $user->id) {
            return (bool) $comment;
        }

        $levels      = $user->getAuthorisedViewLevels();
        $params      = new Registry((string) $record->type_params);
        $isAuthor    = (int) $user->id === (int) $record->user_id;
        $isModerator = \in_array((int) $params->get('comments.comments_access_moderate'), $levels, true)
            || ($isAuthor && $params->get('comments.comments_approve_author'));

        return ($isModerator || \in_array((int) $comment->access, $levels, true))
            && ((int) $comment->private !== 1 || \in_array((int) $params->get('comments.comments_hide_access'), $levels, true)
                || ($isAuthor && $params->get('comments.comments_hide_access_author')));
    }

    /** The name as JoomCCK shows it in this section: the user name, or the real name when the section says so. */
    public static function getUserName(object $record, User $user): string
    {
        $mode = (new Registry((string) $record->section_params))->get('personalize.author_mode', 'username');

        return (string) ($mode === 'name' ? $user->name : $user->username);
    }

    /** The address without a menu item, so that it works after the menu has changed. */
    public static function getLink(int $id): string
    {
        return 'index.php?option=com_joomcck&view=record&id=' . $id;
    }

    /** JoomCCK refuses the page when one of the categories is not for this user. */
    private function mayReadCategories(object $record, array $levels): bool
    {
        $ids = array_filter(array_map('intval', array_keys((array) json_decode((string) $record->categories, true))));

        if (!$ids) {
            return true;
        }

        $db    = $this->db;
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__js_res_categories'))
            ->whereIn($db->quoteName('id'), $ids)
            ->whereNotIn($db->quoteName('access'), $levels);

        return !$db->setQuery($query)->loadResult();
    }
}
