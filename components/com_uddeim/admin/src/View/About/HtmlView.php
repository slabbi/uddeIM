<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\About;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Version;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/** Version information, credits and licence. */
class HtmlView extends BaseHtmlView
{
    /** @var string address of the logo */
    public $logoUrl;

    /** @var string uddeIM version from the installed manifest */
    public $version;

    /** @var string configuration format version */
    public $configversion;

    /** @var string Joomla administrator language tag */
    public $administratorLanguage;

    /** @var string Joomla version */
    public $joomlaversion;

    /** @var string PHP version */
    public $phpversion;

    public function display($tpl = null)
    {
        require_once JPATH_ADMINISTRATOR . '/components/com_uddeim/ConfigDefaults.php';

        $this->logoUrl = Uri::root() . 'administrator/components/com_uddeim/uddeim-logo.svg';
        $this->version = $this->getModel()->getInstalledVersion() ?: Text::_('COM_UDDEIM_ABOUT_VERSION_UNKNOWN');
        $this->configversion = \UddeimConfigDefaults::CONFIG_VERSION;
        $this->administratorLanguage = Factory::getApplication()->getLanguage()->getTag();
        $this->joomlaversion = (new Version())->getShortVersion();
        $this->phpversion = PHP_VERSION;

        $document = Factory::getApplication()->getDocument();
        $document->getWebAssetManager()->registerAndUseStyle(
            'com_uddeim.about',
            Uri::root() . 'administrator/components/com_uddeim/admin.uddeim5.css'
        );

        $document->getWebAssetManager()->getRegistry()->addExtensionRegistryFile('com_uddeim');
        $document->getWebAssetManager()->useStyle('com_uddeim.admin-pages')->useScript('com_uddeim.admin-about');

        ToolbarHelper::title(Text::_('COM_UDDEIM_DASHBOARD_ABOUT'), 'info-circle');
        ToolbarHelper::link(ReturnUrl::back(), 'JTOOLBAR_BACK', 'arrow-left');

        parent::display($tpl);
    }
}
