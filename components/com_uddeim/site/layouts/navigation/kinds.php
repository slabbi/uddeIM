<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The choice above the inbox: all messages, private messages or notices of the forum.
// All values are ready for output, do not escape them again.

defined('_JEXEC') or die;

/**
 * @var array $displayData
 * @var array $kinds       url, label and active (is this the current choice) of each choice
 */
extract($displayData);
?>
<nav class="uddeim-kinds" aria-label="<?php echo rtrim(_UDDEIM_FILTER, ': '); ?>">
    <?php foreach ($kinds as $kind) : ?>
        <a class="uim-chip" href="<?php echo $kind['url']; ?>"<?php echo $kind['active'] ? ' aria-current="true"' : ''; ?>><?php echo $kind['label']; ?></a>
    <?php endforeach; ?>
</nav>
