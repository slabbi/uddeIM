<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the title, the button for a new message and the tabs above every page.
// The values are described in layouts/navigation/menu.php. They are ready for output, do not escape them again.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/**
 * @var array    $displayData
 * @var string   $title
 * @var object[] $items       Also has "active": the page belongs to this item
 * @var string   $settingsUrl Address of the settings, empty when the menu has this link or without settings
 * @var string   $helpUrl     Address of the help page, can be empty
 * @var string   $page        Name of the current page
 * @var ?object  $listView    The view of the list: isWide, url that saves it and page. Null for a page without a list
 */
extract($displayData);

// Shows the tab of the current page on a phone, and has the small helpers of the settings and the contact lists.
uddeIMaddScript(uddeIMgetPath('live_site') . '/components/com_uddeim/templates/modern/js/uddeimmodern.js');

$tabs    = array_filter($items, fn (object $item): bool => !in_array($item->class, ['menu-new', 'menu-settings']));
$buttons = array_column($items, null, 'class');
$compose = $buttons['menu-new'] ?? null;

if (isset($buttons['menu-settings'])) {
    $settingsUrl = $buttons['menu-settings']->url;
}

$icons = ['menu-overview' => 'overview', 'menu-postbox' => 'mail', 'menu-inbox' => 'inbox', 'menu-outbox' => 'send',
    'menu-trashcan' => 'trash', 'menu-archive' => 'archive', 'menu-book' => 'people', 'menu-forum' => 'next'];

// Only the number of unread messages. "(2/14)" is unread/all, one number is the number of all messages.
$unread = fn (object $item): int => preg_match('~^\((\d+)/~', $item->count, $match) ? (int) $match[1] : 0;
?>
<div class="uim-head">
    <h2 class="uim-title"><?php echo $title ?: _UDDEIM_MESSAGES; ?></h2>
    <?php if ($listView) : ?>
        <form class="uim-views" method="post" action="<?php echo $listView->url; ?>" role="group" aria-label="<?php echo Text::_('COM_UDDEIM_LISTVIEW'); ?>">
            <?php echo HTMLHelper::_('form.token'); ?>
            <input type="hidden" name="page" value="<?php echo $listView->page; ?>">
            <?php foreach ([['beside', 'COM_UDDEIM_LISTVIEW_BESIDE'], ['lines', 'COM_UDDEIM_LISTVIEW_WIDE']] as $value => [$icon, $label]) : ?>
                <button type="submit" name="listview" value="<?php echo $value; ?>" aria-pressed="<?php echo (int) $listView->isWide === $value ? 'true' : 'false'; ?>" title="<?php echo Text::_($label); ?>" aria-label="<?php echo Text::_($label); ?>"><span class="uim-i uim-i-<?php echo $icon; ?>"></span></button>
            <?php endforeach; ?>
        </form>
    <?php endif; ?>
    <?php foreach (['help' => [$helpUrl, _UDDEIM_HELP], 'settings' => [$settingsUrl, _UDDEIM_SETTINGS]] as $name => [$url, $label]) : ?>
        <?php if ($page === $name) : ?>
            <span class="uim-iconbtn uim-active" role="img" title="<?php echo $label; ?>" aria-label="<?php echo $label; ?>"><span class="uim-i uim-i-<?php echo $name; ?>"></span></span>
        <?php elseif ($url) : ?>
            <a class="uim-iconbtn" href="<?php echo $url; ?>" title="<?php echo $label; ?>" aria-label="<?php echo $label; ?>"><span class="uim-i uim-i-<?php echo $name; ?>"></span></a>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php if ($compose && $compose->url) : ?>
        <a class="uim-btn uim-primary" href="<?php echo $compose->url; ?>"><span class="uim-i uim-i-pen"></span><?php echo $compose->label; ?></a>
    <?php endif; ?>
</div>
<?php if ($tabs) : ?>
    <nav class="uim-tabs" aria-label="<?php echo _UDDEIM_MESSAGES; ?>"><ul>
        <?php foreach ($tabs as $item) : ?>
            <li class="<?php echo $item->class; ?>">
                <a <?php echo $item->url ? 'href="' . $item->url . '"' : 'aria-current="page"'; ?><?php echo $item->active ? ' class="uim-active"' : ''; ?>><span class="uim-i uim-i-<?php echo $icons[$item->class] ?? 'mail'; ?>"></span><?php echo $item->label; ?><?php if ($unread($item)) : ?> <span class="uim-count" title="<?php echo _UDDEIM_STATUS_UNREAD; ?>"><?php echo $unread($item); ?></span><?php endif; ?></a>
            </li>
        <?php endforeach; ?>
    </ul></nav>
<?php endif; ?>
