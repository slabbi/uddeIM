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

use Joomla\CMS\Component\ComponentHelper;

// Show nothing when uddeIM is not installed or is disabled
if (!ComponentHelper::isEnabled('com_uddeim')) {
	return;
}

require_once(JPATH_SITE.'/components/com_uddeim/uddeimlib50.php');

$uddpathtoadmin = uddeIMgetPath('admin');
$uddpathtouser  = uddeIMgetPath('user');
$uddpathtosite  = uddeIMgetPath('live_site');
$udddatabase 	= uddeIMgetDatabase();

require_once($uddpathtoadmin.'/config.class.php');
$uddconfig = new uddeimconfigclass();

require_once($uddpathtoadmin.'/admin.shared.php');
uddeIMloadLanguage($uddpathtoadmin, $uddconfig);

$uddshowall		= $params->get( 'uddshowall', 1 );
$uddshow7		= $params->get( 'uddshow7', 1 );
$uddshow30		= $params->get( 'uddshow30', 1 );
$uddshow365		= $params->get( 'uddshow365', 1 );

uddeIMaddModuleStyle($uddconfig);

$timezone = new \DateTimeZone(uddeIMgetOffset());
$uddrightnow = time() + $timezone->getOffset(new \DateTime) + (int)$uddconfig->timezone * 3600;

$max = (int)$udddatabase->setQuery("SELECT max(id) FROM `#__uddeim`")->loadResult();
$uddcounts = [];		// days (0 = all messages) => number of messages

if ($uddshowall) {
	$uddcounts[0] = $max;
}

foreach ([7 => $uddshow7, 30 => $uddshow30, 365 => $uddshow365] as $udddays => $uddshow) {
	if (!$uddshow) {
		continue;
	}

	$uddtimeframe = $uddrightnow - 86400 * $udddays;
	$uddfirst = (int)$udddatabase->setQuery("SELECT min(datum) FROM `#__uddeim` WHERE datum>=".(int)$uddtimeframe)->loadResult();

	if ($uddfirst) {
		$uddfirst = $max - (int)$udddatabase->setQuery("SELECT id FROM `#__uddeim` WHERE datum=".$uddfirst." LIMIT 1")->loadResult() + 1;
	}
	$uddcounts[$udddays] = $uddfirst;
}

// A uddeIM style can have its own HTML for this module, as "modern" does.
$uddhtml = uddeIMrenderModule('statistics', ['counts' => $uddcounts], $uddconfig);

if ($uddhtml !== null) {
	echo $uddhtml;
	return;
}

$uddtexts = [0 => _UDDEMODULE_ALLDAYS, 7 => _UDDEMODULE_7DAYS, 30 => _UDDEMODULE_30DAYS, 365 => _UDDEMODULE_365DAYS];
$uddout = "<div id='uddeim-module'>";

foreach ($uddcounts as $udddays => $uddresult) {
	$uddout .= "<p class='uddeim-module-body'>";
	$uddout .= $uddresult.$uddtexts[$udddays];
	$uddout .= "</p>";
}

$uddout .= "</div>";

echo $uddout;
