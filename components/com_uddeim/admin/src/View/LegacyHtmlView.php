<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Uddeim\Component\Uddeim\Administrator\Helper\LegacyBootstrap;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/**
 * Shared base for administrator pages that still use legacy language
 * constants and helpers: loads them, the admin stylesheet and a toolbar
 * with a Back button to the page that opened this one, or the dashboard.
 */
abstract class LegacyHtmlView extends BaseHtmlView
{
    /** @var object uddeIM configuration */
    public $config;

    public function display($tpl = null)
    {
        $legacy = LegacyBootstrap::load();
        $this->config = $legacy['config'];
        uddeIMadminCSS($legacy['config'], $legacy['pathtouser'], $legacy['pathtoadmin'], $legacy['pathtosite']);
        $this->prepare($legacy);

        $this->addToolbar();

        parent::display($tpl);
    }

    /** Title and a Back button. */
    protected function addToolbar(): void
    {
        ToolbarHelper::title(Text::_('COM_UDDEIM_ADM_UDDEIM') . ': ' . $this->pageTitle(), $this->pageIcon());
        ToolbarHelper::link(ReturnUrl::back(), 'JTOOLBAR_BACK', 'arrow-left');
    }

    /** Collect the values the layout needs. */
    abstract protected function prepare(array $legacy): void;

    abstract protected function pageTitle(): string;

    /** The icon the page has on the uddeIM dashboard. */
    protected function pageIcon(): string
    {
        return 'envelope';
    }

    /** True when the Import page has something to offer: a supported source exists and no import was done. */
    protected function importAvailable(): bool
    {
        if ((int) $this->config->pmsimportdone > 1) {
            return false;
        }

        $model = Factory::getApplication()->bootComponent('com_uddeim')->getMVCFactory()
            ->createModel('Import', 'Administrator', ['ignore_request' => true]);

        return $model->getSources() !== [];
    }
}
