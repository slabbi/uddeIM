<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;

/** Version information for the About page. */
class AboutModel extends BaseDatabaseModel
{
    /** Version as recorded by the Joomla installer, or '' when unknown. */
    public function getInstalledVersion(): string
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('manifest_cache'))
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_uddeim'));
        $manifest = json_decode((string) $db->setQuery($query)->loadResult(), true);

        return \is_array($manifest) ? (string) ($manifest['version'] ?? '') : '';
    }
}
