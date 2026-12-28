<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View;

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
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

        $wa = $this->getDocument()->getWebAssetManager();
        $wa->getRegistry()->addExtensionRegistryFile('com_uddeim');
        $wa->useStyle('com_uddeim.admin-pages');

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

    /**
     * A short label in a colour.
     *
     * @param string $type good, warn, wrong, plain or '' for the colour of the template
     */
    protected function chip(string $text, string $type = '', string $icon = ''): string
    {
        return '<span class="uim-chip' . ($type === '' ? '' : ' uim-' . $type) . '">'
            . ($icon === '' ? '' : '<span class="icon-' . $icon . '" aria-hidden="true"></span>') . $this->escape($text) . '</span>';
    }

    /** The initials of a user in a circle. The same name always has the same colour. */
    protected function avatar(string $name, string $size = ''): string
    {
        $words    = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
        $initials = mb_substr($words[0], 0, 1) . (\count($words) > 1 ? mb_substr(end($words), 0, 1) : '');

        return '<span class="uim-avatar' . ($size === '' ? '' : ' uim-' . $size) . '" data-colour="' . crc32($name) % 6 . '" aria-hidden="true">' . $this->escape(mb_strtoupper($initials)) . '</span>';
    }

    /** The name of a sender or recipient: a visitor has no account, and an account can be deleted. */
    protected function personName(int $userId, ?string $name, ?string $visitor = ''): string
    {
        if ($userId === 0) {
            return trim((string) $visitor) !== '' ? (string) $visitor : Text::_('COM_UDDEIM_CHECK_VISITOR');
        }

        return $name ?? Text::sprintf('COM_UDDEIM_USERCHECK_DELETED_ID', $userId);
    }

    /** Date and time of a time that uddeIM stored, '' without a time. */
    protected function dateTime($time): string
    {
        return $time ? HTMLHelper::_('date', uddeIMlocalDate($time, $this->config)->format('Y-m-d H:i:s'), Text::_('DATE_FORMAT_LC5'), null) : '';
    }

    /** A whole number, written as in the language of the administrator. */
    protected function number(int $number): string
    {
        return number_format($number, 0, Text::_('DECIMALS_SEPARATOR'), Text::_('THOUSANDS_SEPARATOR'));
    }
}
