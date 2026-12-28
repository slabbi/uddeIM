<?php
/**
mod_uddeim_simple_notifier helper.php
update 2024-04-28
mod version 5.3.0
copyrights 2010 - 2014 Michal Prochaczek
licence GNU/GPL2
http://michal.prochaczek.pl
michal (at ) prochaczek ( dot) pl
*/

// No direct access
defined('_JEXEC') or die; 

use Joomla\CMS\Factory;
// class definition
class ModUddeimSimpleNotifierHelper {

/**
 * Returns a number of unreaded messages per user
 */

 public static function getNoMessages($userid) {
		// The API loads the functions of uddeIM
		Factory::getApplication()->bootComponent('com_uddeim')->getApi();
		return uddeIMgetUnreadMessageCount((int)$userid);
    } //end getNoMessages
} //end ModUddeimSimpleNotifierHelper
