<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Maintenance;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** Database and file maintenance, Unicode status, version check and statistics. */
class HtmlView extends LegacyHtmlView
{
    /** @var int|null Number of tables still needing the Unicode update, null if unknown */
    public $unicodeCount;

    /** @var string Language key for the Unicode status */
    public $unicodeStatus;

    protected function prepare(array $legacy): void
    {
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
        return _UDDEADM_MAINTENANCE;
    }
}
