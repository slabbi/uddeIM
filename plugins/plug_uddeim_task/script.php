<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScript;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

class PlgTaskUddeimInstallerScript extends InstallerScript
{
	/** Without this plugin Joomla cannot run the tasks any more, so they do not stay behind. */
	public function uninstall(InstallerAdapter $adapter): bool
	{
		try {
			$db    = Factory::getContainer()->get(DatabaseInterface::class);
			$query = $db->getQuery(true)
				->select($db->quoteName('id'))
				->from($db->quoteName('#__scheduler_tasks'))
				->whereIn($db->quoteName('type'), ['uddeim.messages', 'uddeim.files'], ParameterType::STRING);
			$table = Factory::getApplication()->bootComponent('com_scheduler')->getMVCFactory()->createTable('Task', 'Administrator');

			foreach ($db->setQuery($query)->loadColumn() as $id) {
				$table->delete((int) $id);
			}
		} catch (\Throwable $e) {
			// A task that stays behind is no reason to stop: the administrator can delete it under Scheduled Tasks.
		}

		return true;
	}
}
