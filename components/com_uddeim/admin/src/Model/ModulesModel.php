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
        'privacy/uddeim'             => 'Privacy - uddeIM',
        'actionlog/uddeim'           => 'Action Log - uddeIM',
        'system/uddeimmodern'        => 'uddeIM Modern for Kunena',
    ];

    /** Separate downloads: group/element, with the name and the extension it is for ('' = works without another extension). */
    private const ADDONS = [
        'system/uddeim_joomcck'     => ['uddeIM JoomCCK', 'com_joomcck'],
        'system/uddeim_joomgallery' => ['uddeIM JoomGallery', 'com_joomgallery'],
        'system/uddeim_hikashop'    => ['uddeIM HikaShop', 'com_hikashop'],
        'system/uddeim_jem'         => ['uddeIM JEM', 'com_jem'],
        'system/uddeim_jcomments'   => ['uddeIM JComments', 'com_jcomments'],
        'ats/uddeim_ats'            => ['uddeIM Akeeba Ticket System', 'com_ats'],
        'system/uddeim_chat'        => ['uddeIM Chat', ''],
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
     * @return object[] name, text, id (0 = not installed), enabled, items (id, title, position, published, publish_up, publish_down)
     */
    public function getModules(): array
    {
        $db    = $this->getDatabase();
        $types = [];

        foreach (self::MODULES as $element => $name) {
            $types[$element] = (object) ['name' => $name, 'text' => Text::_('COM_UDDEIM_MODULES_DESC_' . strtoupper($element)), 'id' => 0, 'enabled' => false, 'items' => []];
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
     * @return object[] name, text, group, id (0 = not installed), enabled
     */
    public function getPlugins(): array
    {
        $plugins = $this->findPlugins(self::PLUGINS);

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
     * The add-ons that are installed, that are for an extension on this site, or that work without one.
     *
     * @return object[] name, text, group, id (0 = not installed), enabled
     */
    public function getAddons(): array
    {
        $addons = $this->findPlugins(array_map(static fn (array $addon): string => $addon[0], self::ADDONS));

        foreach (self::ADDONS as $key => [, $extension]) {
            if (!$addons[$key]->id && $extension !== '' && !ComponentHelper::isEnabled($extension)) {
                unset($addons[$key]);
            }
        }

        return array_values($addons);
    }

    /**
     * Every uddeIM plugin for Community Builder, or nothing when Community Builder is not in use.
     *
     * @return object[] name, id (0 = not installed), enabled, version ('' = not installed or unknown)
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
            $plugins[$element] = (object) ['name' => $name, 'id' => 0, 'enabled' => false, 'version' => ''];
        }

        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'element', 'folder', 'published']))
            ->from($db->quoteName('#__comprofiler_plugin'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('user'))
            ->whereIn($db->quoteName('element'), array_keys(self::COMMUNITY_BUILDER), ParameterType::STRING);

        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $plugins[$row->element]->id      = (int) $row->id;
            $plugins[$row->element]->enabled = (int) $row->published === 1;
            $plugins[$row->element]->version = $this->getCommunityBuilderVersion((string) $row->folder, $row->element);
        }

        return array_values($plugins);
    }

    /**
     * A warning about enabled Community Builder plugins that are older than uddeIM. They are not in the
     * package of uddeIM, so the administrator has to update them in Community Builder.
     *
     * @param string $current Version of uddeIM
     *
     * @return string Empty when there is nothing to update
     */
    public function getCommunityBuilderWarning(string $current): string
    {
        $outdated = [];

        foreach ($this->getCommunityBuilderPlugins() as $plugin) {
            if ($plugin->enabled && $plugin->version !== '' && version_compare($plugin->version, $current, '<')) {
                $outdated[] = $plugin->name . ' ' . $plugin->version;
            }
        }

        if (!$outdated) {
            return '';
        }

        // The installer shows this text too, and only knows the .sys file.
        Factory::getApplication()->getLanguage()->load('com_uddeim.sys', JPATH_ADMINISTRATOR);

        return Text::sprintf('COM_UDDEIM_CB_PLUGINS_OUTDATED', $current, implode(', ', $outdated));
    }

    /** Version of an installed Community Builder plugin, or '' when its manifest cannot be read. */
    private function getCommunityBuilderVersion(string $folder, string $element): string
    {
        $file = JPATH_SITE . '/components/com_comprofiler/plugin/user/' . $folder . '/' . $element . '.xml';

        if (!is_file($file) || !is_readable($file)) {
            return '';
        }

        $previous = libxml_use_internal_errors(true);
        $manifest = simplexml_load_string((string) file_get_contents($file));
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$manifest) {
            return '';
        }

        // <version> is the version of Community Builder. The plugins for Community Builder 1 have no <release>.
        $version = trim((string) $manifest->release) ?: trim((string) $manifest->version);

        return preg_match('/^\d[\w.+-]*$/D', $version) ? $version : '';
    }

    /**
     * @param string[] $names Name by group/element
     *
     * @return object[] By group/element: name, text, group, id (0 = not installed), enabled
     */
    private function findPlugins(array $names): array
    {
        $plugins = [];

        foreach ($names as $key => $name) {
            [$group] = explode('/', $key);
            $plugins[$key] = (object) ['name' => $name, 'text' => Text::_('COM_UDDEIM_MODULES_DESC_' . strtoupper(str_replace('/', '_', $key))), 'group' => $group, 'id' => 0, 'enabled' => false];
        }

        $elements = array_map(static fn (string $key): string => explode('/', $key)[1], array_keys($names));

        foreach ($this->getInstalled('plugin', $elements) as $row) {
            $key = $row->folder . '/' . $row->element;

            if (isset($plugins[$key])) {
                $plugins[$key]->id      = (int) $row->extension_id;
                $plugins[$key]->enabled = (bool) $row->enabled;
            }
        }

        return $plugins;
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
