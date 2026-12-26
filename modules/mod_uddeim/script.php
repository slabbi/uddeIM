<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use Joomla\Registry\Registry;

class Mod_UddeimInstallerScript
{
    /** Files of the versions before 6.0. Joomla does not always remove them. */
    private const OLD_FILES = [
        'mod_uddeim.php', 'content.php', 'functions.php',
        'mod_uddeim/mail.gif', 'mod_uddeim/users.gif', 'mod_uddeim/close.gif',
        'mod_uddeim/domLib.js', 'mod_uddeim/domTT.js', 'mod_uddeim/domTT_drag.js',
        'mod_uddeim/popup.css', 'mod_uddeim/popupex.css', 'mod_uddeim/alert.mp3', 'mod_uddeim/alert.ogg',
    ];

    /**
     * Before 6.0 there were two kinds of boxes and two kinds of sound. Without this, the settings form would show
     * the old choices as "No".
     */
    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type !== 'update') {
            return true;
        }

        $this->removeOldFiles();

        $db    = Factory::getContainer()->get('DatabaseDriver');
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'params']))
            ->from($db->quoteName('#__modules'))
            ->where($db->quoteName('module') . ' = ' . $db->quote('mod_uddeim'));

        foreach ($db->setQuery($query)->loadObjectList() as $module) {
            $params  = new Registry($module->params);
            $changed = false;

            foreach (['uddeDHTMLpopup', 'uddeSound'] as $name) {
                if ((int) $params->get($name) === 1) {
                    $params->set($name, '2');
                    $changed = true;
                }
            }

            if ($changed) {
                $module->params = $params->toString();
                $db->updateObject('#__modules', $module, 'id');
            }
        }

        return true;
    }

    private function removeOldFiles(): void
    {
        $path = JPATH_SITE . '/modules/mod_uddeim/';

        foreach (self::OLD_FILES as $file) {
            if (is_file($path . $file)) {
                File::delete($path . $file);
            }
        }

        // The directory stays if the site has its own files there.
        if (is_dir($path . 'mod_uddeim') && !array_diff(scandir($path . 'mod_uddeim'), ['.', '..'])) {
            Folder::delete($path . 'mod_uddeim');
        }
    }
}
