<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Dashboard;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** uddeIM start page: one icon per administrator page, in Joomla's quick icon style. */
class HtmlView extends LegacyHtmlView
{
    /** @var array[] buttons for HTMLHelper icons.buttons */
    public $buttons = [];

    protected function prepare(array $legacy): void
    {
        // Like Joomla's own quick icons, all icons use the administrator template colour.
        $button = static fn (string $key, string $link, string $icon): array => [
            'link'  => $link,
            'image' => 'icon-' . $icon,
            'name'  => 'COM_UDDEIM_DASHBOARD_' . strtoupper($key),
        ];
        $view = static fn (string $name): string => 'index.php?option=com_uddeim&view=' . $name;

        $this->buttons = [
            $button('settings', $view('settings'), 'cog'),
            $button('usersettings', $view('usersettings'), 'users'),
        ];

        // The MCP and spam control pages only exist when their feature files are installed.
        if (uddeIMcheckPlugin('mcp')) {
            $this->buttons[] = $button('mcp', $view('mcp'), 'envelope');
        }

        if (uddeIMcheckPlugin('spamcontrol')) {
            $this->buttons[] = $button('spamcontrol', $view('spamcontrol'), 'flag');
        }

        // Same rule as the Import button on the settings page.
        if ((int) $legacy['config']->pmsimportdone <= 1) {
            $this->buttons[] = $button('import', $view('import'), 'upload');
        }

        $this->buttons[] = $button('statistics', $view('statistics'), 'chart');
        $this->buttons[] = $button('maintenance', $view('maintenance'), 'wrench');
        $this->buttons[] = $button('modules', 'index.php?option=com_modules&view=modules&client_id=0&filter[search]=uddeim', 'cube');
        $this->buttons[] = $button('about', $view('about'), 'info-circle');
    }

    protected function pageTitle(): string
    {
        return Text::_('COM_UDDEIM_DASHBOARD_TITLE');
    }

    /** The start page has no Back button; Options opens Joomla's permissions screen. */
    protected function addToolbar(): void
    {
        ToolbarHelper::title(_UDDEADM_UDDEIM . ': ' . $this->pageTitle(), 'envelope');
        ToolbarHelper::preferences('com_uddeim');
    }
}
