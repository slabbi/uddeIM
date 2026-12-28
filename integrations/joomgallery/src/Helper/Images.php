<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimJoomgallery\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * The images of JoomGallery, read from its tables: its models write messages and logs when an image is missing.
 */
final class Images
{
    /** @var array<int, ?object> */
    private array $images = [];

    public function __construct(private DatabaseInterface $db)
    {
    }

    public function find(int $id): ?object
    {
        if ($id < 1) {
            return null;
        }

        if (!\array_key_exists($id, $this->images)) {
            $db    = $this->db;
            $query = $db->getQuery(true)
                ->select($db->quoteName(
                    ['i.id', 'i.title', 'i.created_by', 'i.published', 'i.approved', 'i.access', 'c.lft', 'c.rgt'],
                    ['id', 'title', 'created_by', 'published', 'approved', 'access', 'lft', 'rgt']
                ))
                ->from($db->quoteName('#__joomgallery', 'i'))
                ->join('INNER', $db->quoteName('#__joomgallery_categories', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('i.catid'))
                ->where($db->quoteName('i.id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER);
            $this->images[$id] = $db->setQuery($query)->loadObject() ?: null;
        }

        return $this->images[$id];
    }

    /**
     * May this user open the image? The same rules as the page of JoomGallery, also for the owner.
     * An image behind a password is never readable here, because only the session knows who gave the password.
     */
    public function mayRead(object $image, User $user): bool
    {
        $levels = $user->getAuthorisedViewLevels();

        return (int) $image->published === 1 && (int) $image->approved === 1 && \in_array((int) $image->access, $levels, true)
            && $this->mayReadCategories($image, $levels);
    }

    /** The address without a menu item, so that it works after the menu has changed. */
    public static function getLink(int $id): string
    {
        return 'index.php?option=com_joomgallery&view=image&id=' . $id;
    }

    /** The category of the image and all categories above it, without the root. */
    private function mayReadCategories(object $image, array $levels): bool
    {
        $db    = $this->db;
        $left  = (int) $image->lft;
        $right = (int) $image->rgt;
        $query = $db->getQuery(true)
            ->select($db->quoteName(['published', 'access', 'password']))
            ->from($db->quoteName('#__joomgallery_categories'))
            ->where($db->quoteName('lft') . ' <= :left')
            ->where($db->quoteName('rgt') . ' >= :right')
            ->where($db->quoteName('level') . ' > 0')
            ->bind(':left', $left, ParameterType::INTEGER)
            ->bind(':right', $right, ParameterType::INTEGER);

        foreach ($db->setQuery($query)->loadObjectList() as $category) {
            if ((int) $category->published !== 1 || (string) $category->password !== '' || !\in_array((int) $category->access, $levels, true)) {
                return false;
            }
        }

        return true;
    }
}
