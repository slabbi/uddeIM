<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern", modules: a list of links with an icon and the numbers of messages.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * @var array    $displayData
 * @var object[] $items icon ('' for none), label, url (ready for output), count (text behind the label), unread, active
 */
extract($displayData);
?>
<ul class="uim-items">
    <?php foreach ($items as $item) : ?>
        <li><a class="uim-item<?php echo ($item->active ?? false) ? ' uim-active' : '', ($item->unread ?? 0) ? ' uim-unread' : ''; ?>" href="<?php echo $item->url; ?>"<?php echo ($item->active ?? false) ? ' aria-current="true"' : ''; ?>>
            <?php if ($item->icon) : ?><span class="uim-i uim-i-<?php echo $item->icon; ?>"></span><?php endif; ?>
            <span class="uim-label"><?php echo $item->label; ?></span>
            <?php if ($item->unread ?? 0) : ?>
                <span class="uim-new"><span class="uim-short" aria-hidden="true"><?php echo $item->unread; ?></span><span class="uim-long"><?php echo Text::plural('COM_UDDEIM_MODERN_COUNT_NEW', $item->unread); ?></span></span>
            <?php endif; ?>
            <?php if (($item->count ?? '') !== '') : ?><span class="uim-total"><?php echo $item->count; ?></span><?php endif; ?>
        </a></li>
    <?php endforeach; ?>
</ul>
