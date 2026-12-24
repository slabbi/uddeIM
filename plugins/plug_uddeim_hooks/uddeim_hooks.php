<?php
// ********************************************************************************************
// @title         udde Instant Messages (uddeIM)
// @description   Instant Messages System for Joomla 5
// @author        Stephan Slabihoud
// @copyright     © 2007-2024 Stephan Slabihoud, © 2024 v5 joomod.de
// @license       GNU/GPLv3 http://www.gnu.org/licenses/gpl-3.0.html
//                This program is free software: you may redistribute it and/or modify under the
//                terms of the GNU General Public License as published by the Free Software Foundation,
//                either version 3 of the License, or (at your option) any later version.
//
//                uddeIM is distributed in the hope to be useful but comes with absolutely NO WARRENTY.
//                You should have received a copy of the GNU General Public License along with this program.
//                Use at your own risk. For details, see the license at http://www.gnu.org/licenses/gpl.txt
//                Other licenses may be found in LICENSES folder.
//                Redistributing this file is only allowed when keeping the header unchanged.
// ********************************************************************************************

defined('_JEXEC') or die( 'Direct Access to this location is not allowed.' );

use Joomla\CMS\Plugin\CMSPlugin;

// Joomla loads this file at the start of every page. Only older extensions that use registerHook()
// need it. New extensions use the Joomla events of uddeIM, see DEVELOPER/README.txt.
class PlgSystemUddeim_hooks extends CMSPlugin {
}

class uddeIMhookclass {
	private $callbacks = Array();
	public function registerCallback($event, $callback) {
		$this->callbacks["$event"][] = $callback;
	}
	public function emit($event, $params) {
		if (array_key_exists("$event", $this->callbacks)) {
			foreach ($this->callbacks["$event"] as $callback) {
				if (is_callable($callback))
					call_user_func($callback, $params);
			}
		}
	}
}
global $uddeIMhook;
$uddeIMhook = new uddeIMhookclass();
