<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\About;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Version;
use Joomla\Database\DatabaseInterface;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** Version information, credits and licence. */
class HtmlView extends LegacyHtmlView
{
    /** @var string uddeIM version from the installed manifest */
    public $version;

    /** @var string configuration format version */
    public $configversion;

    /** @var string legacy language file in use */
    public $usedlanguage;

    /** @var string Joomla version */
    public $joomlaversion;

    /** @var string PHP version */
    public $phpversion;

    protected function prepare(array $legacy): void
    {
        $this->version = $this->installedVersion() ?: (string) ($legacy['versionstring'] ?? '');
        $this->configversion = (string) ($legacy['configversion'] ?? \UddeimConfigDefaults::CONFIG_VERSION);
        $this->usedlanguage = (string) $legacy['usedlanguage'];
        $this->joomlaversion = (new Version())->getShortVersion();
        $this->phpversion = PHP_VERSION;
    }

    protected function pageTitle(): string
    {
        return _UDDEADM_ABOUT;
    }

    /** Version as recorded by the Joomla installer, or '' when unknown. */
    private function installedVersion(): string
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('manifest_cache'))
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_uddeim'));
        $manifest = json_decode((string) $db->setQuery($query)->loadResult(), true);

        return \is_array($manifest) ? (string) ($manifest['version'] ?? '') : '';
    }
}
