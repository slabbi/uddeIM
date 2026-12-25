<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The title and the menu above the pages for guests, visitors who are not logged in.
// All values are ready for output, do not escape them again.

defined('_JEXEC') or die;

/**
 * @var array  $displayData
 * @var string $title Title above the menu, can be empty
 * @var string $url   Address of the page to write a message
 * @var string $label
 * @var string $icon  Address of the icon, can be empty
 */
extract($displayData);
?>
<?php if ($title) : ?>
    <div class="contentheading"><?php echo $title; ?></div>
<?php endif; ?>
<div id="uddeim-navbar2"><ul>
    <li><?php if ($icon) : ?><a href="<?php echo $url; ?>"><img src="<?php echo $icon; ?>" alt="<?php echo $label; ?>" /></a><?php endif; ?><a href="<?php echo $url; ?>"><?php echo $label; ?></a></li>
</ul></div>
