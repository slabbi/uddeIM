<?php
/**
@title mod_uddeim_simple_notifier
@description file mod_uddeim_simple_notifier.php
update 2024-03-28
@version mod version 5.0
@copyright 2010 - 2014 Michal Prochaczek
@license GNU/GPL2
@link http://michal.prochaczek.pl
@author michal (at ) prochaczek ( dot) pl
*/

// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Router\Route;

// Show nothing when uddeIM is not installed or is disabled
if (!ComponentHelper::isEnabled('com_uddeim')) {
	return;
}

// Include the syndicate functions only once
require_once( dirname(__FILE__) . '/helper.php' );

// get a parameter from the module's configuration
$DisplayNo = $params->get('displaynumber', '1');
$DisplayZero = $params->get('displayzero', '0');
$IconImg = $params->get('icon', 'default.png');
$moduleclass_sfx = htmlspecialchars($params->get('moduleclass_sfx',''));

// the settings of uddeIM, for the access check and the layouts that follow the uddeIM style
$config = Factory::getApplication()->bootComponent('com_uddeim')->getApi()->getConfiguration();

// get the no of messages to display from the helper but only for users who can open their mailbox
$user = Factory::getApplication()->getIdentity();
$id = $user->id;
if (uddeIMcheckMailboxAccess((int)$id, $config) !== null) $id = 0;		// banned or locked: as a guest
if ($id) $nomessages = ModUddeimSimpleNotifierHelper::getNoMessages($id);
	else $nomessages = -1;

// link to the messages, using the menu item of uddeIM when there is one
$menuItem = null;
foreach (Factory::getApplication()->getMenu()->getItems('component', 'com_uddeim') as $item) {
	// a contact form for visitors is not a mailbox
	if (($item->query['view'] ?? '') !== 'contact') {
		$menuItem = $item;
		break;
	}
}
$link = Route::_('index.php?option=com_uddeim&task=inbox' . ($menuItem ? '&Itemid=' . $menuItem->id : ''));

// include the template for display
require ModuleHelper::getLayoutPath('mod_uddeim_simple_notifier', $params->get('layout', 'default'));

