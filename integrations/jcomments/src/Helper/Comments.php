<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimJcomments\Helper;

defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * What the plugin needs to know from JComments.
 */
final class Comments
{
    public function __construct(private DatabaseInterface $db)
    {
    }

    /**
     * A comment that visitors can see, with the page it is on. parent_userid is empty without a visible parent on the
     * same page: the ID of the parent comes from the browser. JComments does not store the access level of the category.
     */
    public function get(int $id): ?object
    {
        $db    = $this->db;
        $query = $db->getQuery(true)
            ->select($db->quoteName(['c.id', 'c.userid', 'c.name', 'c.comment', 'o.title', 'o.link', 'o.access']))
            ->select($db->quoteName(['p.userid', 'o.userid', 'k.access'], ['parent_userid', 'owner_userid', 'category_access']))
            ->from($db->quoteName('#__jcomments', 'c'))
            ->join(
                'INNER',
                $db->quoteName('#__jcomments_objects', 'o'),
                $db->quoteName('o.object_id') . ' = ' . $db->quoteName('c.object_id')
                . ' AND ' . $db->quoteName('o.object_group') . ' = ' . $db->quoteName('c.object_group')
                . ' AND ' . $db->quoteName('o.lang') . ' = ' . $db->quoteName('c.lang')
            )
            ->join(
                'LEFT',
                $db->quoteName('#__jcomments', 'p'),
                $db->quoteName('p.id') . ' = ' . $db->quoteName('c.parent')
                . ' AND ' . $db->quoteName('p.object_id') . ' = ' . $db->quoteName('c.object_id')
                . ' AND ' . $db->quoteName('p.object_group') . ' = ' . $db->quoteName('c.object_group')
                . ' AND ' . $db->quoteName('p.published') . ' = 1 AND ' . $db->quoteName('p.deleted') . ' = 0'
            )
            ->join(
                'LEFT',
                $db->quoteName('#__content', 'a'),
                $db->quoteName('c.object_group') . ' = ' . $db->quote('com_content')
                . ' AND ' . $db->quoteName('a.id') . ' = ' . $db->quoteName('c.object_id')
            )
            ->join('LEFT', $db->quoteName('#__categories', 'k'), $db->quoteName('k.id') . ' = ' . $db->quoteName('a.catid'))
            ->where($db->quoteName('c.id') . ' = :id')
            ->where($db->quoteName('c.published') . ' = 1')
            ->where($db->quoteName('c.deleted') . ' = 0')
            ->bind(':id', $id, ParameterType::INTEGER);

        return $db->setQuery($query)->loadObject();
    }
}
