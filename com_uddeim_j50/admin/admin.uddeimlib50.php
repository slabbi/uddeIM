<?php
// ********************************************************************************************
// @title         udde Instant Messages (uddeIM)
// @description   Instant Messages System for Joomla 5, admin library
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

use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\HTML\Helpers;
use Joomla\CMS\Language\Text;
//use Joomla\CMS\HTML\Helpers\Bootstrap;

global $uddeim_isadmin;

function uddeIMcompTitle($title) {
    ToolBarHelper::title($title);
}

// Admin stylesheet: template override first, then the shared admin copy.
function uddeIMadminCSS($config, $pathtouser, $pathtoadmin, $pathtosite) {
	if (uddeIMcheckJversion()>=5) {
		// load the admin css file for Joomla 3.0+
		$css = "";
	    //first check if template comes with its own admin.uddeim5.css
	    if(file_exists($pathtouser.'/templates/'.$config->templatedir.'/css/admin.uddeim5.css')) {
			$css = $pathtosite.'/components/com_uddeim/templates/'.$config->templatedir.'/css/admin.uddeim5.css';
		}
	    //then check the admin folder in templates
	    elseif(file_exists($pathtouser.'/templates/admin/admin.uddeim5.css')) {
			$css = $pathtosite.'/components/com_uddeim/templates/admin/admin.uddeim5.css';
		}
	    //if nothing found load css from the admin directory
	    elseif(file_exists($pathtoadmin.'/admin.uddeim5.css')){
		    $css = $pathtosite.'/administrator/components/com_uddeim/admin.uddeim5.css';
		}
		if ($css)
			uddeIMaddCSS($css);
	}
}

// Settings page helpers (moved from admin.uddeim.php for the native settings view).
function uddeIMnoPremium($value) {
	if ($value)
		return "<br /><a href='http://www.slabihoud.de/uddeim_premium.htm' target='_new'><span style='color:#800000'>"._UDDEADM_NOPREMIUM."</span></a>";
	return "";
}

function uddeIMprintCond($cond, $text, $color, $strong=false) {
	if ($cond)	 echo "<span style='color: ".$color.";'>";
	if ($strong) echo "<strong>";
	echo $text;
	if ($strong) echo "</strong>";
	if ($cond)	 echo "</span>";
}

function uddeIMadmCryptkey($value) {
    $escape = static fn($text) => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<tr align="center" valign="middle"><td align="left" valign="top"><label for="uddeim-cryptkey">'._UDDEADM_OBFUSCATING_HEAD.'</label></td><td align="left" valign="top">';
    echo '<div class="input-group"><input id="uddeim-cryptkey" type="password" name="config_cryptkey" class="form-control" size="30" autocomplete="off" disabled value="'.$escape($value).'">';
    echo '<button id="uddeim-cryptkey-edit" type="button" class="btn btn-outline-secondary" aria-controls="uddeim-cryptkey-warning" aria-expanded="false" title="'.$escape(Text::_('COM_UDDEIM_CONFIG_KEY_EDIT')).'" aria-label="'.$escape(Text::_('COM_UDDEIM_CONFIG_KEY_EDIT')).'"><span class="icon-edit" aria-hidden="true"></span></button></div>';
    echo '<div id="uddeim-cryptkey-warning" class="alert alert-warning mt-2" style="contain:inline-size;overflow-wrap:anywhere;" hidden><p>'.$escape(Text::_('COM_UDDEIM_CONFIG_KEY_WARNING')).'</p><label><input id="uddeim-cryptkey-confirm" type="checkbox" name="cryptkey_confirm" value="1" disabled> '.$escape(Text::_('COM_UDDEIM_CONFIG_KEY_CONFIRM')).'</label></div>';
    echo '</td><td align="left" valign="top" width="40%">'._UDDEADM_OBFUSCATING_EXP.'</td></tr>';
    echo <<<'HTML'
<script>
(function () {
    const field = document.getElementById('uddeim-cryptkey');
    const button = document.getElementById('uddeim-cryptkey-edit');
    const warning = document.getElementById('uddeim-cryptkey-warning');
    const confirm = document.getElementById('uddeim-cryptkey-confirm');
    function lock() { field.value = field.defaultValue; field.disabled = true; field.type = 'password'; confirm.checked = false; }
    button.addEventListener('click', function () {
        warning.hidden = !warning.hidden;
        button.setAttribute('aria-expanded', String(!warning.hidden));
        confirm.disabled = warning.hidden;
        if (warning.hidden) lock();
        else confirm.focus();
    });
    confirm.addEventListener('change', function () {
        if (!confirm.checked) { lock(); return; }
        field.disabled = false; field.type = 'text'; field.focus();
    });
})();
</script>
HTML;
}

function uddeIMcheckForValidDB($option, $task, $uddeimversion, $config) {
	$database = uddeIMgetDatabase();

	$sql = "SHOW FIELDS FROM `#__uddeim_userlists` LIKE 'global';";
	$database->setQuery($sql);
	$rows = $database->loadObjectList();
	if (!$rows)
		$rows = Array();
	$fields = Array();
	foreach ($rows as $row)
		$fields[]=$row->Field;
	if ( !in_array("global" , $fields) )
		return 0;	// it is 1.5 or below, since 1.6 has "global"

	$sql = "SHOW FIELDS FROM `#__uddeim_spam` LIKE 'mid';";
	$database->setQuery($sql);
	$rows = $database->loadObjectList();
	if (!$rows)
		$rows = Array();
	$fields = Array();
	foreach ($rows as $row)
		$fields[]=$row->Field;
	if ( !in_array("mid" , $fields) )
		return 0;	// it is 1.6 or below, since 1.7 has "mid"

	$sql = "SHOW FIELDS FROM `#__uddeim_emn` LIKE 'locked';";
	$database->setQuery($sql);
	$rows = $database->loadObjectList();
	if (!$rows)
		$rows = Array();
	$fields = Array();
	foreach ($rows as $row)
		$fields[]=$row->Field;
	if ( !in_array("locked" , $fields) )
		return 0;	// it is 1.6 or below, since 1.7 has "locked"

	$sql = "SHOW FIELDS FROM `#__uddeim_attachments` LIKE 'filename';";
	$database->setQuery($sql);
	$rows = $database->loadObjectList();
	if (!$rows)
		$rows = Array();
	$fields = Array();
	foreach ($rows as $row)
		$fields[]=$row->Field;
	if ( !in_array("filename" , $fields) )
		return 0;	// it is 1.7 or 1.8, since 1.9 has "attachments"

	$sql = "SHOW FIELDS FROM `#__uddeim` LIKE 'systemflag';";
	$database->setQuery($sql);
	$rows = $database->loadObjectList();
	if (!$rows)
		$rows = Array();
	$fields = Array();
	foreach ($rows as $row)
		$fields[]=$row->Field;
	if ( !in_array("systemflag" , $fields) )
		return 0;	// it is 1.9 or 2.0, since 2.1 has "systemflag"

	$sql = "SHOW FIELDS FROM `#__uddeim` LIKE 'delayed';";
	$database->setQuery($sql);
	$rows = $database->loadObjectList();
	if (!$rows)
		$rows = Array();
	$fields = Array();
	foreach ($rows as $row)
		$fields[]=$row->Field;
	if ( !in_array("delayed" , $fields) )
		return 0;	// it is 2.2, since 2.3 has "delayed"

	return 1;
}

function uddeIMredirectIndex() {
    $index = "index.php";
    return $index;
}

// Class checks to ensure that wrapper classes are only defined when legacy mode is not enabled

if (!class_exists('mosMenuBar')) {
    //JLoader::register('ToolbarHelper' , JPATH_ADMINISTRATOR.'/includes/toolbar.php');
class mosMenuBar extends ToolbarHelper {
        static function startTable() {
            return;
        }
        static function endTable() {
            return;
        }
        static function addNew($task = 'new', $alt = 'New', $check = false) {
            parent::addNew($task, $alt, $check);
        }
        static function addNewX($task = 'new', $alt = 'New') {
            parent::addNew($task, $alt);
        }
        static function customX($task = 'new', $icon = '', $iconOver = '', $alt = 'New', $listSelect = false) {
            parent::custom($task, $icon, $iconOver, $alt, $listSelect);
        }
        static function saveedit() {
            parent::save('saveedit');
        }
    }
}

// function jimport( $path ) {
//  return require_once(JPATH_LIBRARIES.'/libraries/'. str_replace('.','/',$path) . '.php');
//}
if (!class_exists('mosTabs')) {
    // jimport('joomla.html.pane');
    //jimport( 'joomla.html.html.tabs' );
    // JLoader::register('JPaneTabs', JPATH_LIBRARIES.'/joomla/html/pane.php');
    class mosTabs {
        var $tuseCookies = false;
        var $tpane = false;
        function __construct( $useCookies, $xhtml = null) {
            $this->tuseCookies = $useCookies;
        }
        function startTab( $tabText, $paneid ) {
            echo HTMLHelper::_('bootstrap.addTab', $this->tpane, $paneid, $tabText);
        }
        function endTab() {
            echo HTMLHelper::_('bootstrap.endTab');
        }
        function startPane( $tabText ){
            $options = array(
                'active' => 'home',
                'useCookie' => $this->tuseCookies
            );
            $this->tpane = $tabText;
            echo HTMLHelper::_('bootstrap.startTabSet', $tabText, $options);
        }
        function endPane(){
            echo HTMLHelper::_('bootstrap.endTabSet', $this->tpane);
        }
    }
}

if (!class_exists('mosHTML')) {
    class mosHTML {
        static function makeOption( $value, $text='', $value_name='value', $text_name='text' ) {
            $temp = HTMLHelper::_('select.option', $value, $text, $value_name, $text_name);
            return $temp;
        }
        static function selectList( &$arr, $tag_name, $tag_attribs, $key, $text, $selected=NULL, $idtag=false, $flag=false ) {
            return HTMLHelper::_('select.genericlist', $arr, $tag_name, $tag_attribs, $key, $text, $selected, $idtag, $flag );
        }
        static function radioList( &$arr, $tag_name, $tag_attribs, $selected=null, $key='value', $text='text', $idtag=false ) {
            $temp  = '<fieldset id="jform_'.$tag_name.'" class="radio">';
            $temp .= HTMLHelper::_('select.radiolist', $arr, $tag_name, $tag_attribs, $key, $text,  $selected, $idtag) ;
            $temp .= '</fieldset>';
            return $temp;
        }
        static function yesnoButton($tag_name, $selected=null, $condition=false, $key='value'){
            $temp = '<fieldset id="jform_'.$tag_name.'" class="radio btn-group"' .($condition ? 'disabled="disabled"' : ''). '>';
            $temp .= '<input type="radio" id="'.$tag_name.'0" value="0" name="'.$tag_name.'" '.(!$selected ? 'checked="checked"' : '').' />';
            $temp .= '<label class="btn btn-outline-danger" for="'.$tag_name.'0" >'._UDDEADM_NO.'</label>';
            $temp .= '<input type="radio" id="'.$tag_name.'1" value="1" name="'.$tag_name.'" '.($selected ? 'checked="checked"' : '').' />';
            $temp .= '<label class="btn btn-outline-success" for="'.$tag_name.'1">'._UDDEADM_YES.'</label>';
            $temp .= '</fieldset>';
            return $temp;
        }
        static function yesnoRadioList( $tag_name, $tag_attribs, $selected, $yes='yes', $no='no', $id=false ) {
            $temp  = '<fieldset id="jform_'.$tag_name.'" class="radio">';
            $temp .= HTMLHelper::_('select.booleanlist',  $tag_name, $tag_attribs, $selected, $yes, $no, $id );
            $temp .= '</fieldset>';
            return $temp;
        }
        static function yesnoSelectList( $tag_name, $tag_attribs, $selected, $yes='yes', $no='no' ) {
            $arr = array(
                mosHTML::makeOption( 0, Text::_( $no ) ),
                mosHTML::makeOption( 1, Text::_( $yes ) ),
            );
            return mosHTML::selectList( $arr, $tag_name, $tag_attribs, 'value', 'text', (int) $selected );
        }
    }
}
