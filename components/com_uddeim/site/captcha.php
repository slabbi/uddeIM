<?php
// ********************************************************************************************
// @title         udde Instant Messages (uddeIM)
// @description   Instant Messages System for Joomla 5
// @author        Stephan Slabihoud, Benjamin Zweifel
// @copyright     © 2007-2024 Stephan Slabihoud, © 2024 v5 joomod.de, © 2006 Benjamin Zweifel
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

define("_JEXEC", 1 );
define( 'JPATH_BASE', realpath(dirname(__FILE__).'/../..' ));

if (!(defined('_JEXEC'))) { die( 'Direct Access to this location is not allowed.' ); }

require_once ( JPATH_BASE .'/includes/defines.php' );
require_once ( JPATH_BASE .'/includes/framework.php' );

$container = \Joomla\CMS\Factory::getContainer();
$container->alias(\Joomla\Session\SessionInterface::class, 'session.web.site');

$app = $container->get(\Joomla\CMS\Application\SiteApplication::class);

\Joomla\CMS\Factory::$application = $app;
$app->createExtensionNamespaceMap();

require(dirname(__FILE__)."/../../administrator/components/com_uddeim/config.class.php");
$config = new uddeimconfigclass();

$captcha = new \Uddeim\Component\Uddeim\Site\Service\CaptchaImage(
    $app->getSession(),
    dirname(__FILE__) . '/fonts/ShareTechMono-Regular.ttf'
);
echo $captcha->generate((int) $config->captchalen);

