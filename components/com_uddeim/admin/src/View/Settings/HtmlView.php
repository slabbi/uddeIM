<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Settings;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\Model\SettingsModel;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** Global settings. Saving and cancelling are handled by SettingsController. */
class HtmlView extends LegacyHtmlView
{
    /** @var object Stored settings, used for the form stamp */
    public $storedContext;

    /** @var string */
    public $versionstring;

    /** @var Form */
    public $form;

    /** @var array<string, string> fieldset name => tab title */
    public $tabs = [];

    /** @var string Form stamp: Save is refused when the settings changed in between */
    public $stamp;

    /** @var int|null Tables still to convert to utf8mb4, null when unknown */
    public $unicodeCount;

    /** @var bool Database tables are up to date */
    public $validDatabase;

    /** @var string[] Installed premium plugins that are out of date (legacy constants) */
    public $outdatedPlugins = [];

    /** @var bool A Joomla menu item for uddeIM exists */
    public $hasMenuItem;

    /** @var int|null Messages held for moderation; null without the Message Control Center */
    public $heldMessages;

    /** @var int|null Spam reports; null without spam control */
    public $spamReports;

    /** @var bool Show the choice what to do with archived messages */
    public $archiveDecision;

    protected function prepare(array $legacy): void
    {
        $app = Factory::getApplication();
        $this->storedContext = $legacy['storedContext'];
        $this->versionstring = $legacy['versionstring'];

        require_once JPATH_ADMINISTRATOR . '/components/com_uddeim/DatabaseConfigWriter.php';

        // The runtime normalizes some legacy values. Display stored values for editable
        // text/number settings so a Save of an unrelated option does not normalize them.
        $config = $this->config;
        $storedContext = $this->storedContext;
        $storedFields = array_merge(array_keys(\ConfigContextPolicy::choices()), \ConfigContextPolicy::LIFECYCLE_FIELDS, [
            'ReadMessagesLifespan', 'UnreadMessagesLifespan', 'SentMessagesLifespan',
            'TrashLifespan', 'waitdays', 'firstwordsinbox', 'longwaitingdays', 'maxlength',
            'maxarchive', 'perpage', 'maxrecipients', 'maxonlists', 'timedelay',
            'rows', 'cols', 'width', 'maxsizeattachment', 'inboxlimit', 'maxattachments',
            'charset', 'mailcharset', 'sysm_username', 'groupsadmin', 'groupsspecial',
            'restrictcon', 'restrictrem', 'checkbanned', 'unblockCBconnections', 'rsslimit',
            'usecaptcha', 'captchatype', 'captchalen',
            'recaptchapub', 'recaptchaprv', 'cryptmode', 'cryptkey',
            'allowedextensions', 'unprotectdownloads', 'pubemail', 'showigoogle',
        ]);
        foreach ($storedFields as $name) $config->$name = $storedContext->$name;
        // Stored HTML-encoded; the field escapes it again and the writer compares decoded text.
        $config->sysm_username = html_entity_decode((string) $config->sysm_username, ENT_QUOTES, 'UTF-8');

        $publicPlugin = (bool) uddeIMcheckVersionPlugin('pfrontend');

        /** @var SettingsModel $model */
        $model      = $this->getModel();
        $this->form = $model->getSettingsForm($config, $publicPlugin, (bool) uddeIMcheckVersionPlugin('attachment'));

        foreach (SettingsModel::TABS as $fieldset) {
            if ($fieldset !== 'public' || $publicPlugin) {
                $this->tabs[$fieldset] = Text::_('COM_UDDEIM_SETTING_TAB_' . strtoupper($fieldset));
            }
        }

        $db          = uddeIMgetDatabase();
        $this->stamp = (new \DatabaseConfigReader($db, $storedContext))->formStamp($storedContext, (string) $app->get('secret'));

        require_once JPATH_ADMINISTRATOR . '/components/com_uddeim/UnicodeSchemaMigration.php';
        try {
            $this->unicodeCount = \count(\UddeimUnicodeSchemaMigration::inspect($db));
        } catch (\Throwable $e) {
            // Keep the settings accessible; no database details.
            $this->unicodeCount = null;
        }

        $this->validDatabase = (bool) uddeIMcheckForValidDB('com_uddeim', 'settings', $this->versionstring, $config);

        // Premium plugins that are installed but older than this uddeIM version.
        $plugins = ['postbox' => '_UDDEADM_OOD_PB', 'mcp' => '_UDDEADM_OOD_MCP', 'spamcontrol' => '_UDDEADM_OOD_ASC',
            'rss' => '_UDDEADM_OOD_RSS', 'pfrontend' => '_UDDEADM_OOD_PF', 'attachment' => '_UDDEADM_OOD_A'];
        foreach ($plugins as $plugin => $text) {
            if (uddeIMcheckPlugin($plugin) && !uddeIMcheckVersionPlugin($plugin)) {
                $this->outdatedPlugins[] = \constant($text);
            }
        }

        $this->hasMenuItem = (bool) uddeIMgetItemidComponent('com_uddeim', $config);

        if (uddeIMcheckVersionPlugin('mcp')) {
            $this->heldMessages = (int) $db->setQuery('SELECT COUNT(id) FROM `#__uddeim` WHERE `delayed` != 0')->loadResult();
        }

        if (uddeIMcheckVersionPlugin('spamcontrol')) {
            $this->spamReports = (int) $db->setQuery('SELECT COUNT(a.id) FROM `#__uddeim_spam` AS a LEFT JOIN `#__uddeim` AS b ON a.mid = b.id')->loadResult();
        }

        $this->archiveDecision = $storedContext->allowarchive === 0 && $app->getSession()->get('com_uddeim.archive_decision');
    }

    /** Address of another uddeIM page whose Back button returns to the settings. */
    public function pageUrl(string $view): string
    {
        return ReturnUrl::from('index.php?option=com_uddeim&view=' . $view, 'index.php?option=com_uddeim&view=settings');
    }

    protected function pageTitle(): string
    {
        return Text::_('COM_UDDEIM_DASHBOARD_SETTINGS');
    }

    protected function pageIcon(): string
    {
        return 'cog';
    }

    /** Save and Close first, then the other uddeIM pages; Options is on the right, as on other Joomla pages. */
    protected function addToolbar(): void
    {
        ToolbarHelper::title(_UDDEADM_UDDEIM . ': ' . $this->pageTitle(), $this->pageIcon());
        ToolbarHelper::save('settings.save', _UDDEIM_TOOLBAR_SAVE);
        ToolbarHelper::cancel('settings.cancel', 'JTOOLBAR_CLOSE');
        ToolbarHelper::link($this->pageUrl('usersettings'), _UDDEIM_TOOLBAR_USERSETTINGS, 'edit');

        if ($this->importAvailable()) {
            ToolbarHelper::link($this->pageUrl('import'), _UDDEADM_IMPORT, 'upload');
        }

        ToolbarHelper::link($this->pageUrl('maintenance'), _UDDEADM_MAINTENANCE, 'wrench');
        ToolbarHelper::link($this->pageUrl('about'), _UDDEADM_ABOUT, 'info-circle');
        ToolbarHelper::preferences('com_uddeim');
    }
}
