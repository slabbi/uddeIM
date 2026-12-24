<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Dashboard;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\Database\DatabaseInterface;

/** uddeIM start page with grouped administrator shortcuts. */
class HtmlView extends BaseHtmlView
{
    /** @var string uddeIM administrator logo URL */
    public $logoUrl = '';

    /** @var array<int, array{title: string, buttons: array<int, array{link: string, image: string, name: string, waiting: string}>}> */
    public $groups = [];

    public function display($tpl = null)
    {
        $this->logoUrl = Uri::root() . 'administrator/components/com_uddeim/uddeim-logo.svg';
        $this->prepareGroups();

        $document = Factory::getApplication()->getDocument();
        $document->getWebAssetManager()->registerAndUseStyle(
            'com_uddeim.dashboard',
            Uri::root() . 'administrator/components/com_uddeim/admin.uddeim5.css'
        );

        ToolbarHelper::title($this->pageTitle(), 'envelope');
        ToolbarHelper::preferences('com_uddeim');

        parent::display($tpl);
    }

    private function prepareGroups(): void
    {
        // Like Joomla's own quick icons, all icons use the administrator template colour.
        $button = static fn (string $key, string $link, string $icon, string $waiting = ''): array => [
            'link'    => $link,
            'image'   => 'icon-' . $icon,
            'name'    => 'COM_UDDEIM_DASHBOARD_' . strtoupper($key),
            'waiting' => $waiting,
        ];
        $view = static fn (string $name): string => 'index.php?option=com_uddeim&view=' . $name;

        $configuration = [
            $button('settings', $view('settings'), 'cog'),
            $button('usersettings', $view('usersettings'), 'users'),
        ];
        $tools = [];

        // The MCP and spam control pages only exist when their feature files are installed.
        if (is_file(JPATH_ADMINISTRATOR . '/components/com_uddeim/admin.mcp.php')) {
            $tools[] = $button('mcp', $view('mcp'), 'envelope', $this->waiting('COM_UDDEIM_DASHBOARD_HELD', '#__uddeim', 'delayed'));
        }

        if (is_file(JPATH_ADMINISTRATOR . '/components/com_uddeim/admin.spamcontrol.php')) {
            $tools[] = $button('spamcontrol', $view('spamcontrol'), 'flag', $this->waiting('COM_UDDEIM_DASHBOARD_REPORTED', '#__uddeim_spam'));
        }

        // Only when a supported component was found and nothing was imported yet.
        if ($this->importAvailable()) {
            $tools[] = $button('import', $view('import'), 'upload');
        }

        $tools[] = $button('maintenance', $view('maintenance'), 'wrench');
        $tools[] = $button('modules', $view('modules'), 'cube');

        $overview = [
            $button('statistics', $view('statistics'), 'chart'),
            $button('about', $view('about'), 'info-circle'),
        ];

        $this->groups = [
            ['title' => 'COM_UDDEIM_DASHBOARD_GROUP_CONFIGURATION', 'buttons' => $configuration],
            ['title' => 'COM_UDDEIM_DASHBOARD_GROUP_TOOLS', 'buttons' => $tools],
            ['title' => 'COM_UDDEIM_DASHBOARD_GROUP_OVERVIEW', 'buttons' => $overview],
        ];
    }

    /**
     * Text with the number of rows that wait for the administrator, or '' when there are none.
     *
     * @param string $text  Language key with %d
     * @param string $table Table to count
     * @param string $flag  Only rows where this column is not 0
     */
    private function waiting(string $text, string $table, string $flag = ''): string
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName($table));

        if ($flag !== '') {
            $query->where($db->quoteName($flag) . ' <> 0');
        }

        $count = (int) $db->setQuery($query)->loadResult();

        return $count ? Text::sprintf($text, $count) : '';
    }

    private function pageTitle(): string
    {
        return 'uddeIM: ' . Text::_('COM_UDDEIM_DASHBOARD_TITLE');
    }

    /** True when a supported source exists and no import has already been ruled out. */
    private function importAvailable(): bool
    {
        require_once JPATH_ADMINISTRATOR . '/components/com_uddeim/ConfigDefaults.php';
        require_once JPATH_ADMINISTRATOR . '/components/com_uddeim/DatabaseConfigReader.php';

        $defaults = new \UddeimConfigDefaults();
        $database = Factory::getContainer()->get(DatabaseInterface::class);
        $config   = (new \DatabaseConfigReader($database, $defaults))->read($defaults);

        if ((int) $config->pmsimportdone > 1) {
            return false;
        }

        /** @var \Uddeim\Component\Uddeim\Administrator\Model\ImportModel $model */
        $model = Factory::getApplication()->bootComponent('com_uddeim')->getMVCFactory()
            ->createModel('Import', 'Administrator', ['ignore_request' => true]);

        return $model->getSources() !== [];
    }
}
