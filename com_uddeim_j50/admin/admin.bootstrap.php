<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Shared administrator bootstrap: libraries, premium plugins, configuration and
// legacy language constants. Included with plain require so that the variables
// it defines ($config, $storedContext, $pathtoadmin, ...) exist in the caller's
// scope. Used by admin.uddeim.php and by the MVC controllers.

defined('_JEXEC') or die( 'Direct Access to this location is not allowed.' );

use Joomla\CMS\Factory;

$uddeim_isadmin = 1;
if ( defined( 'JPATH_ADMINISTRATOR' ) ) {
	require_once(JPATH_SITE.'/components/com_uddeim/uddeimlib50.php');
	require_once(JPATH_SITE.'/administrator/components/com_uddeim/admin.uddeimlib50.php');
} else {
	global $mainframe;
	require_once($mainframe->getCfg('absolute_path').'/components/com_uddeim/uddeimlib50.php');
	require_once($mainframe->getCfg('absolute_path').'/administrator/components/com_uddeim/admin.uddeimlib50.php');
}

$pathtoadmin = uddeIMgetPath('admin');
$pathtouser  = uddeIMgetPath('user');
$pathtosite  = uddeIMgetPath('live_site');


require_once($pathtoadmin."/admin.shared.php");
require_once($pathtouser.'/includes.php');
require_once($pathtouser.'/includes.db.php');
require_once($pathtoadmin."/admin.includes.php");
require_once($pathtoadmin."/admin.usersettings.php");
require_once($pathtouser."/crypt.class.php");

global $configversion,$versionstring;

if ($plugin=uddeIMcheckPlugin('mcp'))
	require_once($plugin);
if ($plugin=uddeIMcheckPlugin('spamcontrol'))
	require_once($plugin);
if ($plugin=uddeIMcheckPlugin('postbox'))
	require_once($plugin);
if ($plugin=uddeIMcheckPlugin('attachment'))
	require_once($plugin);
if ($plugin=uddeIMcheckPlugin('rss'))
	require_once($plugin);
if ($plugin=uddeIMcheckPlugin('pfrontend'))
	include_once($plugin);


clearstatcache(TRUE,$pathtoadmin."/config.class.php");

require($pathtoadmin."/config.class.php");			// configuration file
$config = new uddeimconfigclass();
// The shared configuration class already loaded the database.
$storedContext = clone $config;
uddeIMcheckConfig($pathtouser, $pathtoadmin, $config);
require_once $pathtoadmin.'/ConfigContextPolicy.php';
$usedlanguage = uddeIMloadLanguage($pathtoadmin, $config);
$language = Factory::getApplication()->getLanguage();
$language->load('com_uddeim', JPATH_ADMINISTRATOR, 'en-GB', false, true);
$language->load('com_uddeim', JPATH_ADMINISTRATOR, $language->getTag(), true, false);
