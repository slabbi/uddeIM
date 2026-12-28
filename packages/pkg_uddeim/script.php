<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScript;
use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseInterface;

class pkg_uddeimInstallerScript extends InstallerScript
{
	protected $minimumJoomla = '5.0';
	protected $minimumPhp    = '8.1';

	// Older Simple Notifier versions registered their own update server. The package updates all extensions.
	private const OBSOLETE_UPDATE_SITE = 'http://michal.prochaczek.pl/joomla/mod_uddeim_simple_notifier_update.xml';

	/** Whether uddeIM is new on this site */
	private bool $newSite = false;

	public function preflight($type, $parent)
	{
		if (!parent::preflight($type, $parent)) {
			return false;
		}

		$db    = Factory::getContainer()->get(DatabaseInterface::class);
		$query = $db->getQuery(true)
			->select('COUNT(*)')
			->from($db->quoteName('#__extensions'))
			->where($db->quoteName('type') . ' = ' . $db->quote('component'))
			->where($db->quoteName('element') . ' = ' . $db->quote('com_uddeim'));
		$this->newSite = $type === 'install' && !$db->setQuery($query)->loadResult();

		return true;
	}

	public function postflight(string $type, InstallerAdapter $adapter): void
	{
		if ($type === 'uninstall') {
			return;
		}

		if ($this->newSite) {
			$this->setupScheduledTasks();
		}

		$db       = Factory::getContainer()->get(DatabaseInterface::class);
		$location = self::OBSOLETE_UPDATE_SITE;
		$query    = $db->getQuery(true)
			->select($db->quoteName('update_site_id'))
			->from($db->quoteName('#__update_sites'))
			->where($db->quoteName('location') . ' = :location')
			->bind(':location', $location);
		$ids = $db->setQuery($query)->loadColumn();

		foreach ($ids as $id) {
			foreach (['#__updates', '#__update_sites_extensions', '#__update_sites'] as $table) {
				$db->setQuery($db->getQuery(true)->delete($db->quoteName($table))->where($db->quoteName('update_site_id') . ' = ' . (int) $id))->execute();
			}
		}
	}

	/**
	 * On a new site the scheduled tasks clean up. An update never does this: the administrator may have disabled the
	 * plugin on purpose. When it fails, the inbox cleans up and Maintenance has a button to try again.
	 */
	private function setupScheduledTasks(): void
	{
		try {
			// Joomla does not know the classes of a component that was installed in this request yet.
			\JLoader::registerNamespace('Uddeim\\Component\\Uddeim\\Administrator', JPATH_ADMINISTRATOR . '/components/com_uddeim/src');
			Factory::getApplication()->bootComponent('com_uddeim')->getMVCFactory()
				->createModel('Maintenance', 'Administrator', ['ignore_request' => true])->setupScheduledTasks();
		} catch (\Throwable $e) {
			Log::add('uddeIM: the scheduled tasks could not be created: ' . $e->getMessage(), Log::WARNING, 'jerror');
		}
	}
}
