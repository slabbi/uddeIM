<?php
// ********************************************************************************************
// @title         udde Instant Messages (uddeIM)
// @description   Instant Messages System for Joomla 5 and 6, texts for older extensions
// @license       GNU/GPLv3 http://www.gnu.org/licenses/gpl-3.0.html
// ********************************************************************************************
// Modules and plugins of uddeIM 5.6.3 and older include this file for the texts, in every language.
// The texts themselves are in the .ini files. New code calls uddeIMloadLanguage().

defined('_JEXEC') or die( 'Direct Access to this location is not allowed.' );

require_once JPATH_SITE . '/components/com_uddeim/uddeimlib50.php';
require_once JPATH_ADMINISTRATOR . '/components/com_uddeim/admin.shared.php';

uddeIMloadLanguage(JPATH_ADMINISTRATOR . '/components/com_uddeim');

// The old language files also set these variables where they were included.
$udde_smon = $GLOBALS['udde_smon'];
$udde_lmon = $GLOBALS['udde_lmon'];
$udde_sweekday = $GLOBALS['udde_sweekday'];
$udde_lweekday = $GLOBALS['udde_lweekday'];
