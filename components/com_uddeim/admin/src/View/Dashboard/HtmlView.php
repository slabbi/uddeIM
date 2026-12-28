<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Dashboard;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Uddeim\Component\Uddeim\Administrator\Helper\Attachments;
use Uddeim\Component\Uddeim\Administrator\Model\DashboardModel;

/** uddeIM start page with grouped administrator shortcuts. */
class HtmlView extends BaseHtmlView
{
    /** @var string uddeIM administrator logo URL */
    public $logoUrl = '';

    /** @var array<int, array{title: string, buttons: array<int, array{link: string, image: string, name: string, waiting: string}>}> */
    public $groups = [];

    /** @var bool Whether the settings wait for a scheduled task that is not there */
    public $cleanupStopped = false;

    /** @var string Language key of a problem with the folder of the attachments, or '' */
    public $folderProblem = '';

    public function display($tpl = null)
    {
        $this->logoUrl = Uri::root() . 'administrator/components/com_uddeim/uddeim-logo.svg';
        $this->prepareGroups();
        $this->cleanupStopped = $this->getModel()->isCleanupStopped();
        $this->folderProblem = Attachments::problem();

        $document = Factory::getApplication()->getDocument();
        $document->getWebAssetManager()->registerAndUseStyle(
            'com_uddeim.dashboard',
            Uri::root() . 'administrator/components/com_uddeim/admin.uddeim5.css'
        );

        ToolbarHelper::title($this->pageTitle(), 'envelope');

        // The Options hold the permissions, so they need more than access to these pages.
        if ($this->getCurrentUser()->authorise('core.admin', 'com_uddeim')) {
            ToolbarHelper::preferences('com_uddeim');
        }

        parent::display($tpl);
    }

    private function prepareGroups(): void
    {
        /** @var DashboardModel $model */
        $model = $this->getModel();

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
            $button('mails', $view('mails'), 'paint-brush'),
            $button('usersettings', $view('usersettings'), 'users'),
        ];
        $tools = [];

        // The pages for held and for reported messages only exist when their feature files are installed.
        if (is_file(JPATH_ADMINISTRATOR . '/components/com_uddeim/admin.mcp.php')) {
            $tools[] = $button('mcp', $view('mcp'), 'envelope', $this->waiting('COM_UDDEIM_DASHBOARD_HELD', $model->getHeldCount()));
        }

        if (is_file(JPATH_ADMINISTRATOR . '/components/com_uddeim/admin.spamcontrol.php')) {
            $tools[] = $button('reports', $view('reports'), 'flag', $this->waiting('COM_UDDEIM_DASHBOARD_REPORTED', $model->getReportedCount()));
        }

        // Only when a supported component was found and nothing was imported yet.
        if ($model->isImportAvailable()) {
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

    /** Text with the number of rows that wait for the administrator, or '' when there are none. */
    private function waiting(string $text, int $count): string
    {
        return $count ? Text::sprintf($text, $count) : '';
    }

    private function pageTitle(): string
    {
        return 'uddeIM: ' . Text::_('COM_UDDEIM_DASHBOARD_TITLE');
    }
}
