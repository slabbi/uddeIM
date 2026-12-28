<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Settings;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\Helper\SettingsLayout;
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

    /** @var array<string, array<string, string[]>> tab => group => settings, see SettingsLayout */
    public $tabs = [];

    /** @var array<string, string> Unit shown after the field, per setting */
    public $units = [];

    /** @var array<string, string> Name of the tab each setting had in earlier versions, to find it again */
    public $formerTabs = [];

    /** @var string[] Groups that need an extension that is not installed */
    public $unavailable = [];

    /** @var string Text to search for, from the search field on the dashboard */
    public $search = '';

    /** @var string Form stamp: Save is refused when the settings changed in between */
    public $stamp;

    /** @var int|null Tables still to convert to utf8mb4, null when unknown */
    public $unicodeCount;

    /** @var bool Database tables are up to date */
    public $validDatabase;

    /** @var string[] Installed premium plugins that are out of date (legacy constants) */
    public $outdatedPlugins = [];

    /** @var string Warning about outdated Community Builder plugins, empty when there are none */
    public $communityBuilderWarning = '';

    /** @var bool A Joomla menu item for uddeIM exists */
    public $hasMenuItem;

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
            'maxarchive', 'perpage', 'maxrecipients', 'maxonlists', 'timedelay', 'pubtimedelay', 'pubmaxperhour', 'reportlifespan', 'noticelifespan',
            'holdlinks', 'holdsame', 'holdreports',
            'rows', 'cols', 'width', 'maxsizeattachment', 'inboxlimit', 'maxattachments',
            'sysm_username', 'groupsadmin', 'groupsspecial',
            'restrictcon', 'restrictrem', 'checkbanned', 'unblockCBconnections', 'rsslimit',
            'usecaptcha', 'captchatype', 'captchalen',
            'recaptchapub', 'recaptchaprv', 'cryptmode', 'cryptkey',
            'allowedextensions', 'unprotectdownloads', 'pubemail',
        ]);
        foreach ($storedFields as $name) $config->$name = $storedContext->$name;
        // Stored HTML-encoded; the field escapes it again and the writer compares decoded text.
        $config->sysm_username = html_entity_decode((string) $config->sysm_username, ENT_QUOTES, 'UTF-8');

        $publicPlugin = (bool) uddeIMcheckVersionPlugin('pfrontend');

        /** @var SettingsModel $model */
        $model      = $this->getModel();
        $this->form = $model->getSettingsForm($config, $publicPlugin, (bool) uddeIMcheckVersionPlugin('attachment'));

        foreach ($this->form->getFieldsets() as $fieldset) {
            foreach ($this->form->getFieldset($fieldset->name) as $field) {
                $this->formerTabs[substr($field->fieldname, 7)] = Text::_($fieldset->label);
            }
        }

        $this->tabs     = SettingsLayout::groups(array_keys($this->formerTabs));
        $this->units    = $model->getUnits();
        $this->search   = $app->getInput()->getString('search', '');
        $choices        = \ConfigContextPolicy::choices();

        foreach (SettingsLayout::NEEDS as $group => $name) {
            if ($choices[$name] === [0]) {
                $this->unavailable[] = $group;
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
        $plugins = ['postbox' => 'COM_UDDEIM_ADM_OOD_PB', 'mcp' => 'COM_UDDEIM_ADM_OOD_MCP', 'spamcontrol' => 'COM_UDDEIM_ADM_OOD_ASC',
            'rss' => 'COM_UDDEIM_ADM_OOD_RSS', 'pfrontend' => 'COM_UDDEIM_ADM_OOD_PF', 'attachment' => 'COM_UDDEIM_ADM_OOD_A'];
        foreach ($plugins as $plugin => $text) {
            if (uddeIMcheckPlugin($plugin) && !uddeIMcheckVersionPlugin($plugin)) {
                $this->outdatedPlugins[] = Text::_($text);
            }
        }

        try {
            $this->communityBuilderWarning = $app->bootComponent('com_uddeim')->getMVCFactory()
                ->createModel('Modules', 'Administrator', ['ignore_request' => true])->getCommunityBuilderWarning(uddeIMgetVersionArray()['version']);
        } catch (\Throwable $e) {
            // Keep the settings accessible.
        }

        $this->hasMenuItem = (bool) uddeIMgetItemidComponent('com_uddeim', $config);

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

    /** The other uddeIM pages are in the menu and on the dashboard. */
    protected function addToolbar(): void
    {
        ToolbarHelper::title(Text::_('COM_UDDEIM_ADM_UDDEIM') . ': ' . $this->pageTitle(), $this->pageIcon());
        ToolbarHelper::save('settings.save', Text::_('COM_UDDEIM_TOOLBAR_SAVE'));
        ToolbarHelper::cancel('settings.cancel', 'JTOOLBAR_CLOSE');

        // The Options hold the permissions, so they need more than access to these pages.
        if ($this->getCurrentUser()->authorise('core.admin', 'com_uddeim')) {
            ToolbarHelper::preferences('com_uddeim');
        }
    }
}
