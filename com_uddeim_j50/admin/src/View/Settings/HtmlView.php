<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Settings;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** Global settings. Saving and cancelling are handled by SettingsController. */
class HtmlView extends LegacyHtmlView
{
    /** @var object Stored settings, used for the form stamp */
    public $storedContext;

    /** @var string */
    public $versionstring;

    protected function prepare(array $legacy): void
    {
        // An outdated configuration must be converted first, as before.
        if ($legacy['config']->version != $legacy['configversion']) {
            Factory::getApplication()->redirect('index.php?option=com_uddeim&task=convertconfig');
        }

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
            'recaptchapub', 'recaptchaprv', 'cryptmode',
            'allowedextensions', 'unprotectdownloads', 'pubemail', 'csrfprotection', 'showigoogle',
        ]);
        foreach ($storedFields as $name) $config->$name = $storedContext->$name;
    }

    protected function pageTitle(): string
    {
        return '';
    }

    /** Same buttons as the former legacy settings toolbar. */
    protected function addToolbar(): void
    {
        ToolbarHelper::title(_UDDEADM_UDDEIM);
        ToolbarHelper::preferences('com_uddeim');
        ToolbarHelper::link('index.php?option=com_uddeim&view=usersettings', _UDDEIM_TOOLBAR_USERSETTINGS, 'edit');

        if ((int) $this->config->pmsimportdone <= 1) {
            ToolbarHelper::link('index.php?option=com_uddeim&view=import', _UDDEADM_IMPORT, 'upload');
        }

        ToolbarHelper::link('index.php?option=com_uddeim&view=maintenance', _UDDEADM_MAINTENANCE, 'wrench');
        ToolbarHelper::link('index.php?option=com_uddeim&view=about', _UDDEADM_ABOUT, 'info-circle');
        ToolbarHelper::save('settings.save', _UDDEIM_TOOLBAR_SAVE);
        ToolbarHelper::cancel('settings.cancel');
        ToolbarHelper::spacer();
    }
}
