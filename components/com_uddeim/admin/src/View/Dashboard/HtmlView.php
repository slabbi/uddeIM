<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Dashboard;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Uddeim\Component\Uddeim\Administrator\Helper\Attachments;
use Uddeim\Component\Uddeim\Administrator\Model\DashboardModel;

/** uddeIM start page: what needs attention, the messages of the last days and the other pages. */
class HtmlView extends BaseHtmlView
{
    /** Number of days in the chart. */
    private const DAYS = 30;

    /** @var array<int, array{badge: string, icon: string, type: string, title: string, text: string, link: string, action: string}> */
    public $tasks = [];

    /** @var array<string, int> Date (Y-m-d) => number of messages */
    public $days = [];

    /** @var array<int, array{link: string, icon: string, title: string, text: string}> */
    public $pages = [];

    /** @var string Address of the logo */
    public $logoUrl = '';

    /** @var string Installed version, '' when unknown */
    public $version = '';

    /** @var bool Pages of features that are installed */
    private $hasHeld;
    private $hasReports;

    public function display($tpl = null)
    {
        $app = Factory::getApplication();

        // The pages for held and for reported messages only exist when their feature files are installed.
        $this->hasHeld    = is_file(JPATH_ADMINISTRATOR . '/components/com_uddeim/admin.mcp.php');
        $this->hasReports = is_file(JPATH_ADMINISTRATOR . '/components/com_uddeim/admin.spamcontrol.php');

        $this->prepareTasks();
        $this->preparePages();
        $this->days = $this->getModel()->getMessagesPerDay(self::DAYS);

        $this->logoUrl = Uri::root() . 'administrator/components/com_uddeim/uddeim-logo.svg';
        $this->version = (string) $app->bootComponent('com_uddeim')->getMVCFactory()
            ->createModel('About', 'Administrator', ['ignore_request' => true])->getInstalledVersion();

        $wa = $app->getDocument()->getWebAssetManager();
        $wa->registerAndUseStyle('com_uddeim.dashboard', Uri::root() . 'administrator/components/com_uddeim/admin.uddeim5.css');
        $wa->getRegistry()->addExtensionRegistryFile('com_uddeim');
        $wa->useStyle('com_uddeim.admin-pages');

        ToolbarHelper::title($this->pageTitle(), 'envelope');

        // The Options hold the permissions, so they need more than access to these pages.
        if ($this->getCurrentUser()->authorise('core.admin', 'com_uddeim')) {
            ToolbarHelper::preferences('com_uddeim');
        }

        parent::display($tpl);
    }

    /** What the administrator can do now, the messages of users first. */
    private function prepareTasks(): void
    {
        /** @var DashboardModel $model */
        $model  = $this->getModel();
        $config = $model->getConfig();
        $held   = $this->hasHeld ? $model->getHeldCount() : 0;
        $spam   = $this->hasReports ? $model->getReportedCount() : 0;

        if ($held) {
            $since = $model->getOldestHeld();
            $this->addTask('held', $this->pageUrl('mcp'), $since ? $this->dateText($since) : '', (string) $held);
        }

        if ($spam) {
            $this->addTask('reported', $this->pageUrl('reports'), '', (string) $spam);
        }

        if ($model->isCleanupStopped()) {
            $this->addTask('cleanup', $this->pageUrl('maintenance'), '', '', 'wrench');
        }

        if ($problem = Attachments::problem()) {
            $this->addTask('folder', $this->pageUrl('maintenance'), Text::_($problem), '', 'folder-open');
        }

        if (!$config->emailtrafficenabled) {
            $this->addTask('email', $this->pageUrl('settings') . '#uddeim-group-sending', Text::_('COM_UDDEIM_SETTING_EMAILTRAFFICENABLED_LABEL'), '', 'envelope');
        }

        if ((int) $config->enableattachment === 1 && trim((string) $config->attachmentgroups) === '') {
            $this->addTask('attachments', $this->pageUrl('settings') . '#uddeim-group-files', '', '', 'paperclip');
        }

        if ((int) $config->pubfrontend === 1 && !$config->usecaptcha) {
            $this->addTask('captcha', $this->pageUrl('settings') . '#uddeim-group-spam', '', '', 'shield-alt');
        }

        if (!$this->tasks) {
            $this->addTask('none', '', '', '', 'check', 'fine');
        }

        if ($last = $model->getLastCleanup()) {
            $this->addTask('cleaned', '', $this->dateText($last), '', 'check', 'fine');
        }
    }

    /**
     * @param   string  $name    COM_UDDEIM_DASHBOARD_TASK_<NAME> and _DESC
     * @param   string  $value   Inserted in the second line
     * @param   string  $number  Shown in place of the icon
     */
    private function addTask(string $name, string $link, string $value, string $number, string $icon = '', string $type = 'alert'): void
    {
        $key = 'COM_UDDEIM_DASHBOARD_TASK_' . strtoupper($name);

        $this->tasks[] = [
            'badge'  => $number,
            'icon'   => $icon,
            'type'   => $number === '' ? $type : '',
            'title'  => $number === '1' ? Text::_($key . '_1') : Text::_($key),
            'text'   => Text::sprintf($key . '_DESC', $value),
            'link'   => $link,
            'action' => $link === '' ? '' : Text::_('COM_UDDEIM_DASHBOARD_ACTION_OPEN'),
        ];
    }

    private function preparePages(): void
    {
        $pages = ['settings' => 'cog', 'mails' => 'paint-brush', 'usersettings' => 'users'];

        if ($this->hasHeld) {
            $pages['mcp'] = 'envelope';
        }

        if ($this->hasReports) {
            $pages['reports'] = 'flag';
        }

        $pages += ['maintenance' => 'wrench', 'modules' => 'cube', 'statistics' => 'chart'];

        // Only when a supported component was found and nothing was imported yet.
        if ($this->getModel()->isImportAvailable()) {
            $pages['import'] = 'upload';
        }

        // Like Joomla's own quick icons, all icons use the administrator template colour.
        foreach ($pages + ['about' => 'info-circle'] as $view => $icon) {
            $key           = 'COM_UDDEIM_DASHBOARD_' . strtoupper($view);
            $this->pages[] = ['link' => $this->pageUrl($view), 'icon' => $icon, 'title' => Text::_($key), 'text' => Text::_($key . '_DESC')];
        }
    }

    private function pageUrl(string $view): string
    {
        return 'index.php?option=com_uddeim&view=' . $view;
    }

    /** Date and time; the model gives them in the time zone of the administrator. */
    private function dateText(\DateTimeInterface $date): string
    {
        return HTMLHelper::_('date', $date->format('Y-m-d H:i:s'), Text::_('DATE_FORMAT_LC5'), null);
    }

    private function pageTitle(): string
    {
        return 'uddeIM: ' . Text::_('COM_UDDEIM_DASHBOARD_TITLE');
    }
}
