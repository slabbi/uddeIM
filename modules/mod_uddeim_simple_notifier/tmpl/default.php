<?php
/**
mod_uddeim_simple_notifier template file default.php
update 2014-12-28
mod version 3.5
copyrights 2010 - 2014 Michal Prochaczek
licence GNU/GPL2
http://michal.prochaczek.pl
michal (at ) prochaczek ( dot) pl
*/

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

//set title - cases adjusted - see language files
	$LabelMessages = Text::plural('MOD_UDDEIM_SIMPLE_NUMBER_OF_MESSAGES', $nomessages);

// A uddeIM style can have its own HTML for this module, as "modern" does.
$html = uddeIMrenderModule('counter', [
	'url'        => $link,
	'count'      => (int) $nomessages,
	'label'      => $LabelMessages,
	'showNumber' => (bool) $DisplayNo,
	'showText'   => false,
	'zero'       => (int) $DisplayZero,
	'image'      => $IconImg === 'default.png' ? '' : URI::root() . 'media/mod_uddeim_simple_notifier/icons/' . $IconImg,
], $config);

if ($html !== null) {
	echo $html === '' ? '' : '<div class="uddeim-notifier' . $moduleclass_sfx . '">' . $html . '</div>';
	return;
}

$ClassText = '<div class="uddeim-notifier' . $moduleclass_sfx . '">';
echo $ClassText;

//displays notification image
if (($id) AND ($nomessages>0)) {
	echo '<a href="' . $link . '">' .
	'<img src="' . URI::root() . 'media/mod_uddeim_simple_notifier/icons/' .
	$IconImg . '" title="' . $LabelMessages . '" alt="' . $nomessages . '"/></a>';
}

//displays number of messages
if (($DisplayNo) AND ($id) AND ($nomessages)) {
		echo '<a href="' . $link . '" title="' . $LabelMessages . '"> &nbsp;' . $nomessages . ' </a>'; 
	} 
// displays no messages information
if (($DisplayZero==1) AND !($nomessages)) { 
		echo '<a href="' . $link . '" title="' . $LabelMessages . '"> &nbsp;' . $LabelMessages . ' </a>'; 
	} 
	elseif (($DisplayZero==2) AND !($nomessages)) {
		echo '<a href="' . $link . '" title="' . $LabelMessages . '"> &nbsp;' . $nomessages . ' </a>';
	}

echo '</div>';

?>