<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The title and the menu above every page. A site template can override this layout
// (System > Site Templates > Create Overrides > Layouts > com_uddeim > navigation).
// All values are ready for output, do not escape them again.

defined('_JEXEC') or die;

/**
 * @var array    $displayData
 * @var string   $title    Title above the menu, can be empty
 * @var object[] $items    Pages: class, label, url (empty for the current page), icon (address, can be empty)
 *                         and count (numbers of messages, can be empty). Empty when the menu is switched off.
 * @var bool     $showText Show the labels, not only the icons
 */
extract($displayData);
?>
<?php if ($title) : ?>
    <div class="contentheading"><?php echo $title; ?></div>
<?php endif; ?>
<?php if ($items) : ?>
    <div id="uddeim-navbar2"><ul>
        <?php foreach ($items as $item) : ?>
            <li class="<?php echo $item->url ? '' : 'uddeim-activemenu '; ?><?php echo $item->class; ?>"><?php
                echo $item->url ? '<a href="' . $item->url . '">' : '<span>';
                echo $item->icon ? '<img src="' . $item->icon . '" alt="' . $item->label . '" />' : '';
                echo $showText ? $item->label : '';
                echo $item->count ? ' ' . $item->count : '';
                echo $item->url ? '</a>' : '</span>';
            ?>&ensp;</li>
        <?php endforeach; ?>
    </ul></div>
<?php endif; ?>
