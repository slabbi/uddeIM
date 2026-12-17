<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\About;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** Version, credits and licence. */
class HtmlView extends LegacyHtmlView
{
    public $versionstring;
    public $configversion;
    public $usedlanguage;

    protected function prepare(array $legacy): void
    {
        $this->versionstring = $legacy['versionstring'];
        $this->configversion = $legacy['configversion'];
        $this->usedlanguage = $legacy['usedlanguage'];
    }

    protected function pageTitle(): string
    {
        return _UDDEADM_ABOUT;
    }
}
