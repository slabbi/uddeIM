<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScript;
use Joomla\CMS\Table\Extension;
use Joomla\Database\DatabaseInterface;

/** Adds uddeIM to the extensions in the options of the action log, and removes it again. */
class PlgActionlogUddeimInstallerScript extends InstallerScript
{
	private const EXTENSION = 'com_uddeim';

	public function postflight(string $type, InstallerAdapter $adapter): void
	{
		if ($type === 'uninstall') {
			return;
		}

		$db    = Factory::getContainer()->get(DatabaseInterface::class);
		$query = $db->getQuery(true)
			->select('COUNT(*)')
			->from($db->quoteName('#__action_logs_extensions'))
			->where($db->quoteName('extension') . ' = ' . $db->quote(self::EXTENSION));

		// Only the first time: after that it is the choice of the administrator.
		if (!$db->setQuery($query)->loadResult()) {
			$row = (object) ['extension' => self::EXTENSION];
			$db->insertObject('#__action_logs_extensions', $row);
			$this->setLoggable(true);
		}
	}

	public function uninstall(InstallerAdapter $adapter): bool
	{
		$db    = Factory::getContainer()->get(DatabaseInterface::class);
		$query = $db->getQuery(true)
			->delete($db->quoteName('#__action_logs_extensions'))
			->where($db->quoteName('extension') . ' = ' . $db->quote(self::EXTENSION));
		$db->setQuery($query)->execute();
		$this->setLoggable(false);

		return true;
	}

	private function setLoggable(bool $isLoggable): void
	{
		$table = new Extension(Factory::getContainer()->get(DatabaseInterface::class));

		if (!$table->load(['type' => 'component', 'element' => 'com_actionlogs'])) {
			return;
		}

		$params = json_decode((string) $table->params, true) ?: [];

		// Without a list the plugin logs uddeIM, so there is nothing to change.
		if (!isset($params['loggable_extensions'])) {
			return;
		}

		$others                        = array_values(array_diff((array) $params['loggable_extensions'], [self::EXTENSION]));
		$params['loggable_extensions'] = $isLoggable ? [...$others, self::EXTENSION] : $others;
		$table->params                 = json_encode($params);
		$table->store();
	}
}
