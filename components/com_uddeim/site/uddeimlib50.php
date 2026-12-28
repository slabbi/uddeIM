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

defined('_JEXEC') or die( 'Direct Access to this location is not allowed.' );

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Helper\UserGroupsHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Client\ClientHelper;
use Joomla\CMS\Client\FtpClient;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

DEFINE ('_UDDEIM_GID_GUEST',		 9);
DEFINE ('_UDDEIM_GID_SADMIN',		 8);
DEFINE ('_UDDEIM_GID_ADMIN',		 7);
DEFINE ('_UDDEIM_GID_MAMAGER',		 6);
DEFINE ('_UDDEIM_GID_PUBLISHER',	 5);
DEFINE ('_UDDEIM_GID_EDITOR',		 4);
DEFINE ('_UDDEIM_GID_AUTHOR',		 3);
DEFINE ('_UDDEIM_GID_REGISTERED',	 2);
DEFINE ('_UDDEIM_GID_PUBLIC',		 1);
// $groupsadmin
// $groupsspecial


//jimport('joomla.utilities.utility');

function uddeIMgetUserTZ() {
    //$user = Factory::getApplication()->getIdentity();
    $tz = (int)Factory::getApplication()->getIdentity()->getParam('timezone');
    return $tz;
}

function uddetime($timezone = 0) {
    //$Date = Factory::getDate();
    $ud = Factory::getDate()->toUnix();	// toUnix does not include timezone, it is GMT+0
    $rightnow=$ud+($timezone*3600);
    return $rightnow;
}

// What a user is depends on the groups of the user and on their parent groups, as in Joomla. The settings with a list
// of groups, such as the blocked groups, only look at the groups that are assigned to the user.

/** The groups of a user and all their parent groups, except Public: that is a parent of every group. */
function uddeIMwithParentGroups($my_gid): array {
    $groups = is_array($my_gid) ? $my_gid : array();
    foreach ($groups as $gid) {
        $group = UserGroupsHelper::getInstance()->get((int)$gid);
        if ($group)
            $groups = array_merge($groups, array_diff($group->path, array(1)));
    }
    return array_unique(array_map('intval', $groups));
}

/** For a query: a list of group IDs, such as "7,8", and the IDs of all groups below them. */
function uddeIMwithSubGroups(string $groups): string {
    $ids = array_filter(array_map('intval', explode(',', $groups)));
    $all = $ids;
    foreach (UserGroupsHelper::getInstance()->getAll() as $group) {
        if (array_intersect(array_diff($group->path, array(1)), $ids))
            $all[] = (int)$group->id;
    }
    return implode(',', array_unique($all));
}

function uddeIMisAdmin($my_gid) {
    return (bool)array_intersect(uddeIMwithParentGroups($my_gid), array(7,8));
}

function uddeIMisManager($my_gid) {
    return (bool)array_intersect(uddeIMwithParentGroups($my_gid), array(6,7,8));
}

function uddeIMisSpecial($my_gid) {
    return (bool)array_intersect(uddeIMwithParentGroups($my_gid), array(3,4,5,6,7,8));
}

function uddeIMisAllNotAdmin($my_gid) {
    // $new = array_intersect($my_gid, array(0,2,3,4,5,6));
    // return !empty($new);
    return !uddeIMisAdmin($my_gid);
}

/** A registered user who is not a special user or an administrator. Without $config, the additional groups do not count. */
function uddeIMisReggedOnly($my_gid, $config = null) {
    if (uddeIMisSpecial($my_gid) || ($config && (uddeIMisSpecial2($my_gid, $config) || uddeIMisAdmin2($my_gid, $config))))
        return false;
    return in_array(2, uddeIMwithParentGroups($my_gid), true);
}

function uddeIMaddScript($value) {
    if ($value) {
        $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
        $wa->registerAnduseScript('udd_'.basename($value,'.js'), $value );
    }
}

function uddeIMaddCSS($value) {
    if ($value) {
        $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
        $wa->registerAnduseStyle('udd_'.basename($value,'.css'), $value );
    }
}

/**
 * Address of the stylesheet for the frontend. The Joomla template can replace the stylesheet of the
 * uddeIM style with its own com_uddeim/uddeim.css (in media/templates/site/<template>/css).
 */
function uddeIMstylesheetUrl($config): string {
    $override = HTMLHelper::_('stylesheet', 'com_uddeim/uddeim.css', ['relative' => true, 'pathOnly' => true]);
    if (is_string($override) && $override !== '') {
        return Uri::root().ltrim(substr($override, strlen(Uri::root(true))), '/');
    }

    foreach ([$config->templatedir ?: 'default', 'default'] as $style) {
        $file = '/templates/'.$style.'/css/uddeim.css';
        if (file_exists(uddeIMgetPath('user').$file)) {
            return uddeIMgetPath('live_site').'/components/com_uddeim'.$file;
        }
    }

    return '';
}

/** Folder with the templates and layouts of the uddeIM style itself, empty when it has none. */
function uddeIMstyleHtmlPath($config): string {
    $folder = uddeIMgetPath('user').'/templates/'.($config->templatedir ?: 'default').'/html';
    return is_dir($folder) ? $folder : '';
}

/**
 * The HTML of a layout. The first one that exists is used: the override in the Joomla template, the layout of the
 * uddeIM style (templates/<style>/html/layouts) or the normal one (layouts).
 */
function uddeIMrenderLayout(string $name, array $data, $config): string {
    // no base path: that would come before the template override
    $layout = new FileLayout($name, null, ['component' => 'com_uddeim', 'client' => 0]);
    $folder = uddeIMstyleHtmlPath($config);

    if ($folder !== '') {
        $paths = $layout->getIncludePaths();
        $position = array_search(JPATH_SITE.'/components/com_uddeim/layouts', $paths, true);
        array_splice($paths, $position === false ? count($paths) : $position, 0, [$folder.'/layouts']);
        $layout->setIncludePaths($paths);
    }

    return $layout->render($data);
}

/** The stylesheet for the modules: of the uddeIM style, or else the one of "default". */
function uddeIMaddModuleStyle($config): void {
    foreach ([$config->templatedir, 'default'] as $style) {
        $file = '/templates/'.$style.'/css/uddemodule.css';
        if ($style && is_file(uddeIMgetPath('user').$file)) {
            uddeIMaddCSS(uddeIMgetPath('live_site').'/components/com_uddeim'.$file);
            return;
        }
    }
}

/**
 * The HTML of a module in a uddeIM style with its own layout for it (templates/<style>/html/layouts/module), with the
 * stylesheet. null when the style has none: the module then shows its normal HTML. Empty when there is nothing to show.
 */
function uddeIMrenderModule(string $name, array $data, $config): ?string {
    $folder = uddeIMstyleHtmlPath($config);

    if ($folder === '' || !is_file($folder.'/layouts/module/'.$name.'.php')) {
        return null;
    }

    uddeIMaddModuleStyle($config);

    return trim(uddeIMrenderLayout('module.'.$name, $data + ['config' => $config], $config));
}

/** The part of uddeIM that this page shows, for example "inbox". Empty on other pages. The menu sets it. */
function uddeIMcurrentSection(?string $section = null): string {
    static $current = '';

    return $current = $section ?? $current;
}

function uddeIMaddFrontendStyles($config): void {
    uddeIMaddCSS(uddeIMstylesheetUrl($config));
    // Layout rules that every style and site template needs
    uddeIMaddCSS(uddeIMgetPath('live_site').'/components/com_uddeim/templates/layout.css');
}

/**
 * Address of an icon in the Joomla template (media/templates/site/<template>/images/com_uddeim), empty without one.
 * Scripts exchange the icons of a pair, so the template must have both or neither of them.
 */
function uddeIMimageOverride(string $file): string {
    static $urls = [];
    $pairs = ['staron.gif' => 'staroff.gif', 'staroff.gif' => 'staron.gif', 'new_im.gif' => 'nonew_im.gif', 'nonew_im.gif' => 'new_im.gif'];

    if (!isset($urls[$file])) {
        $find = static fn (string $name): string => (string) HTMLHelper::_('image', 'com_uddeim/'.$name, '', null, true, 1);
        $url = $find($file);
        $urls[$file] = $url !== '' && isset($pairs[$file]) && $find($pairs[$file]) === '' ? '' : $url;
    }

    return $urls[$file];
}

/** Address of an icon, from the Joomla template or else from the uddeIM style. */
function uddeIMimageUrl(string $file, $config): string {
    return uddeIMimageOverride($file) ?: uddeIMgetPath('live_site').'/components/com_uddeim/templates/'.$config->templatedir.'/images/'.$file;
}

function uddeIMstartFrontendOutput(\Joomla\Input\Input $input, $config, $versionstring): bool {
    if ($input->get('no_html', false, 'BOOL') || 'raw' == $input->get('format', 'html', 'STRING')) {
        return false;
    }

    echo "\n<!-- ".$versionstring." output below -->\n";

    echo "<script type=text/javascript>  //language defines for JS toggle
        var _read ='"._UDDEIM_STATUS_READ."'
        var _unread ='"._UDDEIM_STATUS_UNREAD."'
        var _flagged ='"._UDDEIM_STATUS_FLAGGED."'
        var _unflagged ='"._UDDEIM_STATUS_UNFLAGGED."'
        var _notsaved =".json_encode(_UDDEIM_CHANGE_NOTSAVED, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE)."
        </script>\n";

    uddeIMaddFrontendStyles($config);

    // Kunena wraps thumbnails in a span. Keep the message headers responsive.
    if ($config->showcbpic == 16) {
        Factory::getApplication()->getDocument()->getWebAssetManager()->addInlineStyle(
            '#uddeim #uddeim-m .uddeim-messageheader table.innermost td span.uddeim-tn { display: inline-block; }'
            . '#uddeim-m .uddeim-messageheader table.innermost td span.uddeim-tn img { max-width: none; }'
            . '#uddeim-m .uddeim-messageheader table.innermost td img.uddeim-tn { max-width: none; }'
        );
    }

    echo "<div id='uddeim'><div id='uddeim-topborder'></div>\n";

    return true;
}

function uddeIMendFrontendOutput($versionstring): void {
    echo "</div>\n";
    echo "<!-- ".$versionstring." output above -->\n";
}

/**
 * Frontend tasks that change data. They are only carried out with Joomla's
 * form token, either as hidden form field or in the link.
 */
function uddeIMtokenTasks() {
    return array(
        'save', 'savesysgm', 'publicsave',
        'delete', 'muldelete', 'deletefromoutbox', 'outboxmuldelete', 'recall', 'restore',
        'archivemessage', 'unarchive', 'archivetrash', 'archivedownload',
        'markread', 'markunread', 'flag', 'unflag',
        'blockuser', 'unblockuser', 'reportspam', 'unreportspam',
        'mulpostboxdelete', 'postboxdeleteinbox', 'postboxdeleteoutbox', 'deletealluser', 'muldeletealluser',
        'savelists', 'deletelists', 'deletelistsmultiple',
        'saveemn', 'saveresponderemn', 'saveforwardemn', 'saveuseremn', 'saveforumnoticesemn',
    );
}

/**
 * A short text instead of a page, for example when a message does not exist.
 *
 * @param string $url      internal address for the link below the text, empty for no link
 * @param string $message  message the user was sending, so that the text is not lost
 */
function uddeIMshowNotice(string $text, string $type = 'warning', string $url = '', string $link = '', string $message = ''): void {
    echo LayoutHelper::render('notice', [
        'text' => $text, 'type' => $type, 'url' => $url !== '' ? Route::_($url) : '', 'link' => $link, 'message' => $message,
    ], null, ['component' => 'com_uddeim', 'client' => 0]);
}

/** The notice for a message that does not exist, or belongs to another user. */
function uddeIMshowNoMessageAccess(int $itemId): void {
    uddeIMshowNotice(_UDDEIM_MESSAGENOACCESS, 'warning', 'index.php?option=com_uddeim&task=inbox&Itemid='.$itemId, _UDDEIM_INBOX);
}

function uddeIMhasFormToken(): bool {
    return Session::checkToken('post') || Session::checkToken('get');
}

function uddeIMrequireFormToken(int $itemId): void {
    if (!uddeIMhasFormToken()) {
        $app = Factory::getApplication();
        $app->enqueueMessage(_UDDEIM_EXPIRED, 'warning');
        $app->redirect(Route::_('index.php?option=com_uddeim&task=inbox&Itemid=' . $itemId, false));
    }
}

function uddeIMresolveMailboxItemid(\Joomla\Input\Input $input, $config): int {
    if ($config->overwriteitemid && (int) $config->useitemid) {
        return (int) $config->useitemid;
    }

    return (int) (uddeIMinputString($input, 'Itemid') ?: uddeIMgetItemid($config));
}

function uddeIMgetMailboxPageLimits(\Joomla\Input\Input $input, $config): array {
    // A negative number in the address is not a page.
    $limit = max(0, $input->getInt('limit')) ?: $config->perpage ?: 10;
    $limitStart = max(0, $input->getInt('limitstart', 0) ?: $input->getInt('start', 0));

    return [$limit, $limitStart];
}

function uddeIMgetMailboxListState(\Joomla\Input\Input $input, $config): array {
    return [
        'filter_user' => $config->enablefilter ? (int) $input->getInt('filter_user') : 0,
        'filter_unread' => (int) ($config->enablefilter && uddeIMinputString($input, 'filter_unread')),
        'filter_flagged' => (int) ($config->enablefilter && uddeIMinputString($input, 'filter_flagged')),
        'filter_kind' => max(0, min(2, (int) $input->getInt('filter_kind'))),
        'sort_mode' => $config->enablesort ? (int) $input->getInt('sort_mode', 0) : 0,
    ];
}

function uddeIMmailboxListQuery(array $listState): string {
    $query = http_build_query(array_filter($listState), '', '&');

    return $query !== '' ? '&' . $query : '';
}

function uddeIMsefRelToAbs($value) {
    // Replace all &amp; with & as the router doesn't understand &amp;
    $url = str_replace('&amp;', '&', $value);
    if(substr(strtolower($url),0,9) != "index.php") return $url;
    // Links to a task that changes data carry the form token
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
    if (isset($query['task']) && in_array($query['task'], uddeIMtokenTasks(), true)) {
        $url .= '&' . Session::getFormToken() . '=1';
    }
    $uri    = Uri::getInstance();
    $prefix = $uri->toString(array('scheme', 'host', 'port'));
    return $prefix.Route::_($url);
}

if (!defined('_MOS_NOTRIM'))
    define( "_MOS_NOTRIM", 0x0001 );
if (!defined('_MOS_ALLOWHTML'))
    define( "_MOS_ALLOWHTML", 0x0002 );
if (!defined('_MOS_ALLOWRAW'))
    define( "_MOS_ALLOWRAW", 0x0004 );

function uddeIMmosGetParam( &$arr, $name, $def=null, $mask=0 ) {
    static $noHtmlFilter	= null;
    static $safeHtmlFilter	= null;
    $var = Joomla\Utilities\ArrayHelper::getValue( $arr, $name, $def, '' );
    if (!($mask & 1) && is_string($var)) {
        $var = trim($var);
    }
    if ($mask & 2) {
        if (is_null($safeHtmlFilter)) {
            //passing null as first argument to ::getInstance raises an exception
//            $safeHtmlFilter = JFilterInput::getInstance(null, null, 1, 1);
            $safeHtmlFilter = new InputFilter();
        }
        $var = $safeHtmlFilter->clean($var, 'none');
    } elseif ($mask & 4) {
        $var = $var;
    } else {
        if (is_null($noHtmlFilter)) {
            $noHtmlFilter = InputFilter::getInstance(/* $tags, $attr, $tag_method, $attr_method, $xss_auto */);
        }
        $var = $noHtmlFilter->clean($var, 'none');
    }
    return $var;
}

/**
 * Read a text value from a Joomla input object.
 *
 * Same result as the legacy uddeIMmosGetParam() for request data: HTML tags are
 * removed by Joomla's STRING filter and a string value is trimmed. Arrays are
 * filtered per item; a missing value returns $default unchanged.
 */
function uddeIMinputString(\Joomla\Input\Input $input, string $name, $default = null) {
    $value = $input->getString($name, $default);
    // only the selected messages or lists are an array; an address such as &runame[]=x is not a text
    if (is_array($value) && $name !== 'arcmes')
        return $default;
    return is_string($value) ? trim($value) : $value;
}

/**
 * Run a text filter, but keep every "<" that cannot start an HTML tag.
 *
 * Joomla's filter and strip_tags() also remove text after a plain "<", as in "<6 years".
 * A "<" is only kept before white space, a digit, "=", "-" or the end of the text. A tag
 * never starts that way, so later steps that remove BB codes or slashes cannot create one.
 */
function uddeIMkeepLessThan(string $text, callable $filter): string {
    $marker = 'lt' . bin2hex(random_bytes(8));
    $text   = preg_replace('/<(?=[\s0-9=\-]|\z)/', $marker, $text) ?? $text;
    return str_replace($marker, '<', $filter($text));
}

/** strip_tags() for message texts. */
function uddeIMstripTags($text): string {
    return uddeIMkeepLessThan((string) $text, 'strip_tags');
}

/** Read a message text from a Joomla input object, without HTML tags. */
function uddeIMinputMessage(\Joomla\Input\Input $input, string $name, string $default = ''): string {
    $value = $input->get($name, $default, 'raw');
    if (!is_string($value)) {
        return $default;
    }
    // A browser sends a line break as two characters. The text counter counts one.
    $value  = str_replace(["\r\n", "\r"], "\n", $value);
    $filter = InputFilter::getInstance();
    $value  = uddeIMkeepLessThan($value, static fn(string $text): string => (string) $filter->clean($text, 'STRING'));
    return trim(uddeIMstripTags($value));
}

/**
 * Prepare a message text for storage: no HTML tags, at most $maxlength characters (0 = no limit).
 *
 * Backslashes are doubled because every view removes one level of slashes. Messages that are
 * stored as plain text also get slashes for the SQL statement, after shortening the text.
 */
function uddeIMprepareMessage($text, $config, bool $stripBbcode = false, int $maxlength = 0): string {
    $text = uddeIMstripTags($text);
    if ($stripBbcode) {
        $text = (string) uddeIMbbcode_strip($text);
    }
    if ($maxlength > 0) {
        $text = uddeIM_utf8_substr($config->languagecharset, $text, 0, $maxlength);
    }
    $text = str_replace('\\', '\\\\', $text);
    return $config->cryptmode >= 1 ? $text : addslashes($text);
}

/** Can this column store emoji? Not on an older site, until the administrator updates the database in Maintenance. */
function uddeIMstoresEmoji(string $table, string $column): bool {
    static $columns = [];
    $columns[$table] ??= uddeIMgetDatabase()->getTableColumns($table, false);
    $collation = (string) ($columns[$table][$column]->Collation ?? '');
    return !preg_match('/^utf8(mb3)?_/', $collation);
}

/** Does the text contain emoji or other characters that need four bytes? */
function uddeIMhasEmoji(string $text): bool {
    return (bool) preg_match('/[\x{10000}-\x{10FFFF}]/u', $text);
}

/**
 * Settings for storing a message with these texts. If the database cannot store emoji yet, a message
 * with emoji is stored as base64 (mode 3), which every view can read. Other messages stay as they are.
 */
function uddeIMstorageConfig($config, string ...$texts) {
    if ((int) $config->cryptmode === 0 && uddeIMhasEmoji(implode(' ', $texts)) && !uddeIMstoresEmoji('#__uddeim', 'message')) {
        $config = clone $config;
        $config->cryptmode = 3;
    }
    return $config;
}

/** Text for a column other than the message: without emoji if the database cannot store them yet. */
function uddeIMcolumnText($text, string $table, string $column): string {
    $text = (string) $text;
    return uddeIMhasEmoji($text) && !uddeIMstoresEmoji($table, $column) ? (string) preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $text) : $text;
}

/** The name in the column systemmessage: not longer than the column, a name of a user can have 150 characters or more. */
function uddeIMsystemName($text): string {
    return mb_substr(uddeIMcolumnText($text, '#__uddeim', 'systemmessage'), 0, 60);
}

/**
 * Page to go back to after sending a message, as in Joomla core: a base64
 * "return" value, otherwise the referring page. Only addresses on this site
 * are used; an address that contains $skip is ignored.
 */
function uddeIMgetReturnUrl($skip = '') {
    $input = Factory::getApplication()->getInput();
    $url   = (string) base64_decode($input->getBase64('return', ''), true);
    if ($url === '') {
        $url = (string) $input->server->getString('HTTP_REFERER', '');
    }
    if ($url === '' || !Uri::isInternal($url) || ($skip !== '' && stristr($url, $skip))) {
        return '';
    }
    return $url;
}

/** The "return" value posted by a write form, only when it points to this site. */
function uddeIMgetPostedReturnUrl() {
    $url = (string) base64_decode(Factory::getApplication()->getInput()->post->getBase64('return', ''), true);
    return ($url !== '' && Uri::isInternal($url)) ? $url : '';
}

function uddeIMmosRedirect( $url, $msg='', $type='message' ) {
    $app = Factory::getApplication();
    if ($msg)
    $app->enqueueMessage($msg, $type);
    $app->redirect(Route::_($url, false));
}

function uddeJSEFredirect($url, $msg='', $avoid='', $type='message') {			// REMOVE FROM includes.php
    $redirecturl = $url;
    if ($redirecturl=="HTTP_REFERER") {
        $redirecturl = uddeIMgetReturnUrl($avoid);
        if ($redirecturl === '')
            $redirecturl="index.php?option=com_uddeim&task=inbox&Itemid=".Factory::getApplication()->getInput()->getInt('Itemid');
    }
    $redirecturl = Route::_($redirecturl, false);
    $app = Factory::getApplication();
    if ($msg)
    $app->enqueueMessage($msg, $type);
    $app->redirect( $redirecturl );

}

function uddeIMmosMail($from, $fromname, $recipient, $subject, $body, $mode=0, $cc=NULL, $bcc=NULL, $attachment=NULL, $replyto=NULL, $replytoname=NULL ) {
    $mailer = Factory::getContainer()->get(MailerFactoryInterface::class)->createMailer();

    if (!empty($replyto) && !empty($replytoname))
        $mailer-> addReplyTo($replyto, $replytoname);
    else if (!empty($replyto))
        $mailer-> addReplyTo($replyto);

    $sender = array( $from, $fromname );
    $mailer->setSender($sender);
    $mailer->addRecipient($recipient);
    $mailer->setSubject($subject);
    $mailer->setBody($body);
    //$mailer->addAttachment(JPATH_COMPONENT.DS.'assets'.DS.'document.pdf');
    if ($mode==1) {
        $mailer->isHTML(true);
        $mailer->Encoding = 'base64';
    }
    if (!empty($bcc))
        $mailer->addBCC($bcc);

    if (!empty($cc))
        $mailer->addCC($cc);

    $send = $mailer->Send();
    return $send;
    // return JMail::sendMail($from, $fromname, $recipient, $subject, $body, $mode, $cc, $bcc, $attachment, $replyto, $replytoname );
}

// The timezone support is completely messed up in Joomla because of several API changes.
// The code below does not longer work (returns e.g. CET instead of an number).
function uddeIMgetOffset() {
    $config = Factory::getApplication()->getConfig();
    return $config->get('offset');  //returns string
}

function uddeIMgetLocale() {
    $lang = Factory::getApplication()->getLanguage();
    return $lang->getTag();
}

function uddeIMgetSitename() {
    $config = Factory::getApplication()->getConfig();
    return $config->get('sitename');
}

function uddeIMgetMailFrom() {
    $config = Factory::getApplication()->getConfig();
    return $config->get('mailfrom');
}

function uddeIMgetMetaDesc() {
    $config = Factory::getApplication()->getConfig();
    return $config->get('MetaDesc');
}

function uddeIMgetMetaKeys() {
    $config = Factory::getApplication()->getConfig();
    return $config->get('MetaKeys');
}

function uddeIMgetLang() {
    $lang = Factory::getApplication()->getLanguage();
    $tag = $lang->getTag();
    $tag1 = strtolower(substr($tag,0,2));
    $tag2 = strtolower(substr($tag,3,2));
    switch($tag1) {
        case "af":		$temp = "afrikaansi";		break;
        case "sq":		$temp = "albanian";			break;
        case "ar":		$temp = "arabic";			break;
        case "az":		$temp = "azeri";			break;
        case "bg":		$temp = "bulgarian";		break;
        case "bn":		$temp = "bengali";			break;
        case "bs":		$temp = "bosanski";			break;
        case "ca":		$temp = "catalan";			break;
        case "cs":		$temp = "czech";			break;
        case "da":		$temp = "danish";			break;
        case "de":		$temp = "german";			break;
        case "el":		$temp = "greek";			break;
        case "en":		$temp = "english";			break;
        case "eo":		$temp = "esperanto";		break;
        case "es":		$temp = "spanish";			break;
        case "eu":		$temp = "basque";			break;
        case "fa":		$temp = "farsi";			break;
        case "fi":		$temp = "finnish";			break;
        case "fr":		$temp = "french";			break;
        case "gl":		$temp = "galician";			break;
        case "he":		$temp = "hebrew";			break;
        case "hi":		$temp = "hindi";			break;
        case "hr":		$temp = "hrvatski";			break;
        case "hu":		$temp = "hungarian";		break;
        case "hy":		$temp = "armenian";			break;
        case "id":		$temp = "indonesian";		break;
        case "it":		$temp = "italian";			break;
        case "ja":		$temp = "japanese";			break;
        case "ko":		$temp = "korean";			break;
        case "lo":		$temp = "lao";				break;
        case "lt":		$temp = "lithuanian";		break;
        case "lv":		$temp = "latvian";			break;
        case "nb":		$temp = "norwegian";		break;
        case "nl":		$temp = "dutch";			break;
        case "pl":		$temp = "polish";			break;
        case "pt":		if ($tag2=="br")
            $temp = "brazilian_portuguese";
        else
            $temp = "portuguese";
            break;
        case "ro":		$temp = "romanian";			break;
        case "ru":		$temp = "russian";			break;
        case "sk":		$temp = "slovak";			break;
        case "sr":		if ($tag2=="me")
            $temp = "montenegrin";
        else
            $temp = "serbian";
            break;
        case "sv":		$temp = "swedish";			break;
        case "th":		$temp = "thai";				break;
        case "tr":		$temp = "turkish";			break;
        case "uk":		$temp = "ukrainian";		break;
        case "vi":		$temp = "vietnamese";		break;
        case "zh":		if ($tag2=="cn")
            $temp = "simplified_chinese";
        else
            $temp = "traditional_chinese";
            break;
        case "en":		$temp = "english";			break;
        default: 		$temp = "english";			break;
    }
    return $temp;
}


function uddeIMgetVersion() {
    $ver = new Joomla\CMS\Version;
    return $ver;
}

function uddeIMgetDatabase() {
    $db = Factory::getContainer()->get('DatabaseDriver');
    return $db;
}

function uddeIMgetDBprefix() {
    $config = Factory::getApplication()->getConfig();
    return $config->get('dbprefix');
}

function uddeIMgetUserID() {
    $user = Factory::getApplication()->getIdentity();
    return (int) ($user->id ?? 0);
}

function uddeIMgetGroupID() {	// 1=public, 2=registered, 3=special
    $database = uddeIMgetDatabase();
    $userid = uddeIMgetUserID();

    $sql="SELECT g.id AS gid
		FROM (#__users AS u INNER JOIN `#__user_usergroup_map` AS um ON u.id=um.user_id)
		INNER JOIN `#__usergroups` AS g ON um.group_id=g.id WHERE u.id=".(int)$userid;
    $database->setQuery($sql);
    $rows = $database->loadObjectList();
    $my_gid = Array();
    foreach($rows as $key => $value) {
        if ($value->gid==1 || $value->gid==9)  //1=public   9=guest
            $my_gid[] = 1;
        else
            $my_gid[] = (int)$value->gid;   // 2= registered ...
    }
    if (uddeIMisSpecial($my_gid))   // numbers have to be increased by 1 to catch the new joomla viewlevels
        return 3;
    if (uddeIMisReggedOnly($my_gid))
        return 2;
    return 1;
}

function uddeIMgetGroupID2($config) {	// 1=public, 2=registered, 3=special
    $database = uddeIMgetDatabase();
    $userid = uddeIMgetUserID();

    $sql="SELECT g.id AS gid
		FROM (#__users AS u INNER JOIN `#__user_usergroup_map` AS um ON u.id=um.user_id)
		INNER JOIN `#__usergroups` AS g ON um.group_id=g.id WHERE u.id=".(int)$userid;
    $database->setQuery($sql);
    $rows = $database->loadObjectList();
    $my_gid = Array();
    foreach($rows as $key => $value) {
        if ($value->gid==1 || $value->gid==9)  // 1=public,  9=guest
            $my_gid[] = 1;
        else
            $my_gid[] = (int)$value->gid;  // 2 = Registered, ...
    }
    if (uddeIMisSpecial($my_gid) || uddeIMisSpecial2($my_gid, $config))
        return 3;  // 2    // numbers have to be increased by 1 catch the new joomla viewlevels
    if (uddeIMisReggedOnly($my_gid))
        return 2;  // 1
    return 1;      // 0
}

function uddeIMgetMy() {
    $user = Factory::getApplication()->getIdentity();
    $my = (object) get_object_vars($user);
    $my->gid = uddeIMgetGroupID();
    return $my;
}

function uddeIMgetPath($path, $component="com_uddeim") {
    switch($path) {
        case "absolute_path":	return JPATH_SITE;
        case "live_site":		return substr_replace(URI::root(), '', -1, 1);
        case "admin":			return JPATH_ADMINISTRATOR .'/components/'.$component;
        case "user":			return JPATH_SITE .'/components/'.$component;
    }
    return NULL;
}

if (!class_exists('uddeIMmosPageNav')) {
    class uddeIMmosPageNav extends Pagination {
        function mosPageNav( $total, $limitstart, $limit ) {
            parent::__construct($total, $limitstart, $limit);
        }
        function writeLimitBox($link = null) {
            echo $this->getLimitBox();
        }
        function writePagesCounter() {
            return $this->getPagesCounter();
        }
        function writePagesLinks($link = null) {
            if ($link !== null) {
                $query = (new Uri($link))->getQuery(true);
                // A list can stand beside another page, for example beside an open message.
                if (isset($query['task'])) {
                    $this->setAdditionalUrlParam('task', $query['task']);
                }
                foreach (['filter_user', 'filter_unread', 'filter_flagged', 'filter_kind', 'sort_mode'] as $key) {
                    if (isset($query[$key])) {
                        $this->setAdditionalUrlParam($key, (int) $query[$key]);
                    }
                }
            }
            return $this->getPagesLinks();
        }
        function writeLeafsCounter() {
            return $this->getPagesCounter();
        }
        function rowNumber($index) {
            return $index +1 + $this->limitstart;
        }
    }
}

function uddeIMmosMakePassword($length=8) {
    return Joomla\CMS\User\UserHelper::genRandomPassword($length);
}

// Access key in the RSS feed URL: sha1 of the stored password hash, without the
// salt of the old "md5:salt" format. Modern hashes (bcrypt, argon2) have no salt
// part and are used whole, which gives the same key as before for every user.
function uddeIMrssToken($storedhash) {
    $parts = explode(':', (string) $storedhash, 2);
    return sha1($parts[0]);
}

function uddeIMmosFormatDate($date='now', $format=null, $offset=null) {
    if (!$format)
        $format = Text::_('DATE_FORMAT_LC1');
    return HTMLHelper::_('date', $date, $format, $offset);
}

function uddeIMisWritable($file, $forcenoftp=false) {
    //$options = array();
    $ret = false;
    $options = ClientHelper::getCredentials('ftp');
    /*if (class_exists('Factory')) {		// Joomla 1.5?
        $config = Factory::getConfig();
        $options = array(
            'enabled'	=> $config->get('ftp_enable'),
            'host'		=> $config->get('ftp_host'),
            'port'		=> $config->get('ftp_port'),
            'user'		=> $config->get('ftp_user'),
            'pass'		=> $config->get('ftp_pass'),
            'root'		=> $config->get('ftp_root'),
        );
    }*/
    if ($forcenoftp)
        $options['enabled'] = false;

    if ($options['enabled']) {
        //jimport('joomla.client.ftp');
        //$configdatei = $options['root'].$file;
        //$ftp = FtpClient::getInstance($options['host'], $options['port']);
        //if ($ftp->isConnected()) {
        //	if ($ftp->login($options['user'], $options['pass'])) {
        // there is no check available, so assume it is writeable
        $ret = true;
        //	}
        //	$ftp->quit();
        //}
    } else {
        $configdatei = uddeIMgetPath('absolute_path').$file;
        $ret = is_writable($configdatei);
    }
    return $ret;
}

function uddeIMwriteFile($file, $string, $forcenoftp=false) {
    //$options = array();
    $ret = false;
    //J5
    $options = ClientHelper::getCredentials('ftp');
    /*if (class_exists('Factory')) {		// Joomla 1.5?
        $config = Factory::getConfig();
        $options = array(
            'enabled'	=> $config->get('ftp_enable'),
            'host'		=> $config->get('ftp_host'),
            'port'		=> $config->get('ftp_port'),
            'user'		=> $config->get('ftp_user'),
            'pass'		=> $config->get('ftp_pass'),
            'root'		=> $config->get('ftp_root'),
        );
    }*/
    if ($forcenoftp)
        $options['enabled'] = false;

    if ($options['enabled']) {
        $configdatei = $options['root'].$file;
        //$configdatei = JPath::clean(str_replace( JPATH_ROOT, $options['root'], $configdatei), '/' );
        $ftp = FtpClient::getInstance($options['host'], $options['port'], array(), $options['user'], $options['pass']);
        //if ($ftp->isConnected()) {
        //	if ($ftp->login($options['user'], $options['pass'])) {
        $ret = $ftp->write($configdatei, $string);
        //	}
        //	$ftp->quit();
        //}
    } else {
        $configdatei = uddeIMgetPath('absolute_path').$file;
        if ($fout = fopen($configdatei, "w")) {
            fputs($fout, $string, strlen($string));
            fclose ($fout);
            $ret = true;
        }
    }
    return $ret;
}

function uddeIMchmod($file, $mode, $forcenoftp=false) {
    //$options = array();
    $ret = false;
    $options = ClientHelper::getCredentials('ftp');
    /*if (class_exists('Factory')) {		// Joomla 1.5?
        $config = Factory::getConfig();
        $options = array(
            'enabled'	=> $config->get('ftp_enable'),
            'host'		=> $config->get('ftp_host'),
            'port'		=> $config->get('ftp_port'),
            'user'		=> $config->get('ftp_user'),
            'pass'		=> $config->get('ftp_pass'),
            'root'		=> $config->get('ftp_root'),
        );
    }*/
    if ($forcenoftp)
        $options['enabled'] = false;

    if ($options['enabled']) {
        $configdatei = $options['root'].$file;
        //$ftp = JClientFtp::getInstance($options['host'], $options['port']);
        $ftp = FtpClient::getInstance($options['host'], $options['port'], array(), $options['user'], $options['pass']);
        //if ($ftp->isConnected()) {
        //	if ($ftp->login($options['user'], $options['pass'])) {
        $ret = $ftp->chmod($configdatei, $mode);
        //	}
        //	$ftp->quit();
        //}
    } else {
        $configdatei = uddeIMgetPath('absolute_path').$file;
        $mode = intval($mode, 8);		// chmod requires octal number
        $ret = @chmod($configdatei, $mode);
    }
    return $ret;
}

function uddeIMisFtpLayer() {
    if (class_exists('Factory')) {
        $config = Factory::getApplication()->getConfig();
        if ($config->get('ftp_enable'))
            return true;
    }
    return false;
}

function uddeIMmkdir($folder, $forcenoftp=false) {
    //$options = array();
    $ret = false;
    $options = ClientHelper::getCredentials('ftp');
    /*if (class_exists('Factory')) {		// Joomla 1.5?
        $config = Factory::getConfig();
        $options = array(
            'enabled'	=> $config->get('ftp_enable'),
            'host'		=> $config->get('ftp_host'),
            'port'		=> $config->get('ftp_port'),
            'user'		=> $config->get('ftp_user'),
            'pass'		=> $config->get('ftp_pass'),
            'root'		=> $config->get('ftp_root'),
        );
    }*/
    if ($forcenoftp)
        $options['enabled'] = false;

    if ($options['enabled']) {
        $configdatei = $options['root'].$folder;
        $ftp = FtpClient::getInstance($options['host'], $options['port'], array(), $options['user'], $options['pass']);
        //if ($ftp->isConnected()) {
        //	if ($ftp->login($options['user'], $options['pass'])) {
        $ret = $ftp->mkdir($configdatei);
        //	}
        //	$ftp->quit();
        //}
    } else {
        $configdatei = uddeIMgetPath('absolute_path').$folder;
        $ret = @mkdir($configdatei);
    }
    return $ret;
}

function uddeIMfileExists($file) {
    return (file_exists(uddeIMgetPath('absolute_path').$file) && is_file(uddeIMgetPath('absolute_path').$file));
}

function uddeIMfolderExists($file) {
    return (file_exists(uddeIMgetPath('absolute_path').$file) && is_dir(uddeIMgetPath('absolute_path').$file));
}

function uddeIM_utf8_check($Str) {
    for ($i=0; $i<strlen($Str); $i++) {
        if (ord($Str[$i]) < 0x80) continue; # 0bbbbbbb
        elseif ((ord($Str[$i]) & 0xE0) == 0xC0) $n=1; # 110bbbbb
        elseif ((ord($Str[$i]) & 0xF0) == 0xE0) $n=2; # 1110bbbb
        elseif ((ord($Str[$i]) & 0xF8) == 0xF0) $n=3; # 11110bbb
        elseif ((ord($Str[$i]) & 0xFC) == 0xF8) $n=4; # 111110bb
        elseif ((ord($Str[$i]) & 0xFE) == 0xFC) $n=5; # 1111110b
        else return false; # Does not match any model
        for ($j=0; $j<$n; $j++) { # n bytes matching 10bbbbbb follow ?
            if ((++$i == strlen($Str)) || ((ord($Str[$i]) & 0xC0) != 0x80))
                return false;
        }
    }
    return true;
}

function uddeIM_utf8_substr($utf8, $str, $start) {
    if ($utf8) {
        preg_match_all("/./su", $str, $ar);
        if(func_num_args() >= 4) {
            $end = func_get_arg(3);
            return join("",array_slice($ar[0],$start,$end));
        } else {
            return join("",array_slice($ar[0],$start));
        }
    }
    if(func_num_args() >= 4) {
        $end = func_get_arg(3);
        return substr($str,$start,$end);
    } else {
        return substr($str,$start);
    }
}
// ----------
//	if(func_num_args() >= 3) {
//		$end = func_get_arg(2);
//		return preg_replace('#^(?:[\x00-\x7F]|[\xC0-\xFF][\x80-\xBF]+){0,'. $start .'}'.'((?:[\x00-\x7F]|[\xC0-\xFF][\x80-\xBF]+){0,'. $end .'}).*#s','$1', $str);
//	} else {
//		return preg_replace('#^(?:[\x00-\x7F]|[\xC0-\xFF][\x80-\xBF]+){0,'. $start .'}'.'((?:[\x00-\x7F]|[\xC0-\xFF][\x80-\xBF]+)).*#s','$1', $str);
//	}
// ----------

function uddeIM_utf8_strlen($utf8, $str) {
//	return mb_strlen($str, "UTF-8");
    if ($utf8) {
        $i = 0;
        $count = 0;
        $len = strlen ($str);
        while ($i < $len) {
            $chr = ord ($str[$i]);
            $count++;
            $i++;
            if ($i >= $len)
                break;
            if ($chr & 0x80) {
                $chr <<= 1;
                while ($chr & 0x80) {
                    $i++;
                    $chr <<= 1;
                }
            }
        }
        return $count;
    }
    return strlen($str);
}

function uddeIMquoteSmart($source) {
    return uddeIMgetDatabase()->escape($source);
}
