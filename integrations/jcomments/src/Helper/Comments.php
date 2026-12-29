<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimJcomments\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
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
     * same page: the ID of the parent comes from the browser. What JComments stores about an article can be out of date, and
     * it does not store the category or whether the article is published, so this comes from Joomla.
     */
    public function get(int $id): ?object
    {
        $db    = $this->db;
        $now   = Factory::getDate()->toSql();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['c.id', 'c.userid', 'c.name', 'c.comment', 'o.title', 'o.link', 'o.access']))
            ->select($db->quoteName(['p.userid', 'o.userid', 'a.access', 'k.access'], ['parent_userid', 'owner_userid', 'article_access', 'category_access']))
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
            // Comments on an article that visitors cannot open, or that is deleted, give no notice.
            ->where(
                '(' . $db->quoteName('c.object_group') . ' <> ' . $db->quote('com_content')
                . ' OR (' . $db->quoteName('a.state') . ' IN (1, 2) AND ' . $db->quoteName('k.published') . ' > 0'
                . ' AND (' . $db->quoteName('a.publish_up') . ' IS NULL OR ' . $db->quoteName('a.publish_up') . ' <= ' . $db->quote($now) . ')'
                . ' AND (' . $db->quoteName('a.publish_down') . ' IS NULL OR ' . $db->quoteName('a.publish_down') . ' >= ' . $db->quote($now) . ')))'
            )
            ->bind(':id', $id, ParameterType::INTEGER);

        return $db->setQuery($query)->loadObject();
    }
}
