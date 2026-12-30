<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Modules;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** The uddeIM modules and plugins, with links to the managers of Joomla and Community Builder. */
class HtmlView extends LegacyHtmlView
{
    /** @var object[] Types of modules with their modules */
    public $modules = [];

    /** @var object[] */
    public $plugins = [];

    /** @var object[] Add-ons that are installed or useful on this site */
    public $addons = [];

    /** @var object[] Plugins for Community Builder, empty when it is not in use */
    public $communityBuilder = [];

    protected function prepare(array $legacy): void
    {
        /** @var \Uddeim\Component\Uddeim\Administrator\Model\ModulesModel $model */
        $model = $this->getModel();

        $this->modules          = $model->getModules();
        $this->plugins          = $model->getPlugins();
        $this->addons           = $model->getAddons();
        $this->communityBuilder = $model->getCommunityBuilderPlugins();
    }

    protected function pageTitle(): string
    {
        return Text::_('COM_UDDEIM_DASHBOARD_MODULES');
    }

    protected function pageIcon(): string
    {
        return 'cube';
    }
}
