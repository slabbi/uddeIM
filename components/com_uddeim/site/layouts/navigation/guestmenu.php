<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The title above the pages for guests, visitors who are not logged in.
// All values are ready for output, do not escape them again.

defined('_JEXEC') or die;

/**
 * @var array  $displayData
 * @var string $title Can be empty
 */
extract($displayData);
?>
<?php if ($title) : ?>
    <div class="contentheading"><?php echo $title; ?></div>
<?php endif; ?>
