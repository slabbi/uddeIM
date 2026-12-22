<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Maintenance;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** Database and file maintenance, Unicode status, updates and statistics; layout "check" shows the check report. */
class HtmlView extends LegacyHtmlView
{
    /** @var int|null Number of tables still needing the Unicode update, null if unknown */
    public $unicodeCount;

    /** @var string Language key for the Unicode status */
    public $unicodeStatus;

    /** @var array|null Check report (layout "check") */
    public $report;

    protected function prepare(array $legacy): void
    {
        if ($this->getLayout() === 'check') {
            $this->report = $this->getModel()->getReport();

            return;
        }

        require_once $legacy['pathtoadmin'] . '/UnicodeSchemaMigration.php';

        try {
            $this->unicodeCount = count(\UddeimUnicodeSchemaMigration::inspect(uddeIMgetDatabase()));
        } catch (\Throwable $e) {
            // Keep the page accessible; no database details.
            $this->unicodeCount = null;
        }

        $this->unicodeStatus = $this->unicodeCount === null ? 'COM_UDDEIM_UNICODE_REVIEW'
            : ($this->unicodeCount ? 'COM_UDDEIM_UNICODE_PENDING' : 'COM_UDDEIM_UNICODE_READY');
    }

    protected function pageTitle(): string
    {
        return Text::_('COM_UDDEIM_DASHBOARD_MAINTENANCE');
    }

    protected function pageIcon(): string
    {
        return 'wrench';
    }

    /** The check report returns to the Maintenance page. */
    protected function addToolbar(): void
    {
        if ($this->getLayout() !== 'check') {
            parent::addToolbar();

            return;
        }

        ToolbarHelper::title(_UDDEADM_UDDEIM . ': ' . $this->pageTitle(), $this->pageIcon());
        ToolbarHelper::link(ReturnUrl::keep('index.php?option=com_uddeim&view=maintenance'), 'JTOOLBAR_BACK', 'arrow-left');
    }
}
