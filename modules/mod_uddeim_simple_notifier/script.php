<?php
/**
@title mod_uddeim_simple_notifier
@description module install script
@version 5.3
@copyright 2010 - 2024 Michal Prochaczek
@license GNU/GPL2
@link http://michal.prochaczek.pl
@author michal (at ) prochaczek ( dot) pl
*/
// No direct access to this file
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
/**
 * Script file of uddeIM Simple Notifier module, for version 5.3.0
 */
class mod_uddeim_simple_notifierInstallerScript
{
	/**
	 * Method to install the extension
	 * $parent is the class calling this method
	 *
	 * @return void
	 */
	function install($parent) 
	{
		// $parent is the class calling this method
		// go to modules list
		// $parent->getParent()->setRedirectURL('index.php?option=com_modules');
		
		//echo '<p>' . JText::_('MOD_UDDEIM_SIMPLE_XML_DESCRIPTION') . '</p>';
		echo '<p>' . Text::_('MOD_UDDEIM_SIMPLE_INSTALL_TEXT') . '</p>';
		
	}
 
	/**
	 * Method to uninstall the extension
	 * $parent is the class calling this method
	 *
	 * @return void
	 */
	function uninstall($parent) 
	{
		// $parent is the class calling this method
		//echo '<p>' . JText::_('MOD_UDDEIM_SIMPLE_XML_DESCRIPTION') . '</p>';
		echo '<p>' . Text::_('MOD_UDDEIM_SIMPLE_UNINSTALL_TEXT') . '</p>';
	}
 
	/**
	 * Method to update the extension
	 * $parent is the class calling this method
	 *
	 * @return void
	 */
	function update($parent)
	{
		// $parent is the class calling this method
		//echo '<p>' . JText::_('MOD_UDDEIM_SIMPLE_XML_DESCRIPTION') . '</p>';
		echo '<p>' . Text::sprintf('MOD_UDDEIM_SIMPLE_UPDATE_TEXT', $parent->getManifest()->version) . '</p>';
	}
	/**
	 * Method to run before an install/update/uninstall method
	 * $parent is the class calling this method
	 * $type is the type of change (install, update or discover_install)
	 *
	 * @return void
	 */
	function preflight($type, $parent)
	{
		// $parent is the class calling this method
		// $type is the type of change (install, update or discover_install)
		echo '<p>' . Text::_('MOD_UDDEIM_SIMPLE_PREFLIGHT_' . $type . '_TEXT') . '</p>';
	}
 
	/**
	 * Method to run after an install/update/uninstall method
	 * $parent is the class calling this method
	 * $type is the type of change (install, update or discover_install)
	 *
	 * @return void
	 */
	function postflight($type, $parent) 
	{
		// $parent is the class calling this method
		// $type is the type of change (install, update or discover_install)
		echo '<p>' . Text::_('MOD_UDDEIM_SIMPLE_POSTFLIGHT_' . $type . '_TEXT') . '</p>';

		if ($type === 'update') {
			$this->removeOldUpdateSite();
		}
	}

	/**
	 * Remove the update site that earlier versions of this module registered.
	 * Joomla keeps it when the manifest no longer contains it.
	 *
	 * @return void
	 */
	private function removeOldUpdateSite()
	{
		$db = Factory::getContainer()->get('DatabaseDriver');
		$db->setQuery(
			$db->getQuery(true)
				->select($db->quoteName('update_site_id'))
				->from($db->quoteName('#__update_sites'))
				->where($db->quoteName('location') . ' LIKE ' . $db->quote('%/mod_uddeim_simple_notifier_update.xml'))
		);

		foreach ($db->loadColumn() as $id) {
			foreach (['#__updates', '#__update_sites_extensions', '#__update_sites'] as $table) {
				$db->setQuery(
					$db->getQuery(true)
						->delete($db->quoteName($table))
						->where($db->quoteName('update_site_id') . ' = ' . (int) $id)
				)->execute();
			}
		}
	}
}