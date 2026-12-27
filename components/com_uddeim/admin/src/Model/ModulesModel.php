<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;

/**
 * The uddeIM modules and plugins on this site, found by their type. A title
 * can be changed by the administrator, so it says nothing about the type.
 */
class ModulesModel extends BaseDatabaseModel
{
    /** Site modules that belong to uddeIM. */
    private const MODULES = [
        'mod_uddeim'                 => 'uddeIM Notifier',
        'mod_uddeim_mailbox'         => 'uddeIM Mailbox',
        'mod_uddeim_simple_notifier' => 'uddeIM Simple Notifier (legacy)',
        'mod_uddeim_statistics'      => 'uddeIM Statistics',
        'mod_uddeimmodern'           => 'uddeIM Modern Inbox',
    ];

    /** Plugins that belong to uddeIM: group/element. */
    private const PLUGINS = [
        'content/uddeim_contentlink' => 'uddeIM Content Link',
        'system/uddeim_hooks'        => 'uddeIM Hooks (legacy)',
        'search/uddeim_searchbot'    => 'uddeIM Searchbot (legacy)',
        'user/uddeim'                => 'User - uddeIM',
        'kunena/uddeim_kunena'       => 'uddeIM Kunena',
        'task/uddeim'                => 'Task - uddeIM',
        'system/uddeimmodern'        => 'uddeIM Modern for Kunena',
    ];

    /** Community Builder plugins that belong to uddeIM. Community Builder keeps them in its own table. */
    private const COMMUNITY_BUILDER = [
        'pms.uddeim'             => 'Private Messaging System (uddeIM PMS)',
        'pms.showinbox'          => 'PMS uddeIM Inbox',
        'blocking.uddeim'        => 'uddeIM Blocking Plugin',
        'pms.uddeim.profilelink' => 'uddeIM Profilelink',
    ];

    /**
     * Every type of uddeIM module with the modules made of it.
     *
     * @return object[] name, id (0 = not installed), enabled, items (id, title, position, published, publish_up, publish_down)
     */
    public function getModules(): array
    {
        $db    = $this->getDatabase();
        $types = [];

        foreach (self::MODULES as $element => $name) {
            $types[$element] = (object) ['name' => $name, 'id' => 0, 'enabled' => false, 'items' => []];
        }

        foreach ($this->getInstalled('module', array_keys(self::MODULES)) as $row) {
            Factory::getApplication()->getLanguage()->load($row->element . '.sys', JPATH_SITE)
                || Factory::getApplication()->getLanguage()->load($row->element . '.sys', JPATH_SITE . '/modules/' . $row->element);
            $types[$row->element]->name    = Text::_($row->name);
            $types[$row->element]->id      = (int) $row->extension_id;
            $types[$row->element]->enabled = (bool) $row->enabled;
        }

        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'title', 'module', 'position', 'published', 'publish_up', 'publish_down']))
            ->from($db->quoteName('#__modules'))
            ->where([$db->quoteName('client_id') . ' = 0', $db->quoteName('published') . ' IN (0, 1)'])
            ->whereIn($db->quoteName('module'), array_keys(self::MODULES), ParameterType::STRING)
            ->order($db->quoteName(['position', 'ordering', 'id']));
        $user = $this->getCurrentUser();

        // As in Joomla's module manager.
        if (!$user->authorise('core.admin')) {
            $query->whereIn($db->quoteName('access'), $user->getAuthorisedViewLevels());
        }

        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            // Joomla does not list modules of a type that is not installed either.
            if ($types[$row->module]->id) {
                $types[$row->module]->items[] = $row;
            }
        }

        return array_values($types);
    }

    /**
     * Every uddeIM plugin for Joomla.
     *
     * @return object[] name, group, id (0 = not installed), enabled
     */
    public function getPlugins(): array
    {
        $plugins = [];

        foreach (self::PLUGINS as $key => $name) {
            [$group] = explode('/', $key);
            $plugins[$key] = (object) ['name' => $name, 'group' => $group, 'id' => 0, 'enabled' => false];
        }

        $elements = array_map(static fn (string $key): string => explode('/', $key)[1], array_keys(self::PLUGINS));

        foreach ($this->getInstalled('plugin', $elements) as $row) {
            $key = $row->folder . '/' . $row->element;

            if (isset($plugins[$key])) {
                $plugins[$key]->id      = (int) $row->extension_id;
                $plugins[$key]->enabled = (bool) $row->enabled;
            }
        }

        // The searchbot is no longer part of the release: uddeIM has its own message search.
        if (!$plugins['search/uddeim_searchbot']->id) {
            unset($plugins['search/uddeim_searchbot']);
        }

        if (!$plugins['kunena/uddeim_kunena']->id && !ComponentHelper::isEnabled('com_kunena')) {
            unset($plugins['kunena/uddeim_kunena']);
        }

        return array_values($plugins);
    }

    /**
     * Every uddeIM plugin for Community Builder, or nothing when Community Builder is not in use.
     *
     * @return object[] name, id (0 = not installed), enabled
     */
    public function getCommunityBuilderPlugins(): array
    {
        $db    = $this->getDatabase();
        $table = $db->getPrefix() . 'comprofiler_plugin';

        if (!ComponentHelper::isEnabled('com_comprofiler') || !\in_array($table, $db->getTableList(), true)) {
            return [];
        }

        $plugins = [];

        foreach (self::COMMUNITY_BUILDER as $element => $name) {
            $plugins[$element] = (object) ['name' => $name, 'id' => 0, 'enabled' => false];
        }

        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'element', 'published']))
            ->from($db->quoteName('#__comprofiler_plugin'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('user'))
            ->whereIn($db->quoteName('element'), array_keys(self::COMMUNITY_BUILDER), ParameterType::STRING);

        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $plugins[$row->element]->id      = (int) $row->id;
            $plugins[$row->element]->enabled = (int) $row->published === 1;
        }

        return array_values($plugins);
    }

    /** @return object[] extension_id, name, element, folder, enabled */
    private function getInstalled(string $type, array $elements): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['extension_id', 'name', 'element', 'folder', 'enabled']))
            ->from($db->quoteName('#__extensions'))
            ->where([$db->quoteName('type') . ' = :type', $db->quoteName('client_id') . ' = 0', $db->quoteName('state') . ' = 0'])
            ->whereIn($db->quoteName('element'), $elements, ParameterType::STRING)
            ->bind(':type', $type);

        return $db->setQuery($query)->loadObjectList();
    }
}
