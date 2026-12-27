<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the list on the left of the settings and the help page. All values are ready for output.

defined('_JEXEC') or die;

/**
 * @var array    $displayData
 * @var string   $title  Title of the page
 * @var object[] $topics Rows: name, title, url, icon (name of the class), state (text on the right, can be empty) and isOn
 * @var string   $current Name of the row that is open
 */
extract($displayData);
?>
<h3 class="uim-listtitle"><?php echo $title; ?></h3>
<ul class="uim-rows uim-topics">
    <?php foreach ($topics as $topic) : ?>
        <li class="uim-row<?php echo $topic->name === $current ? ' uim-open' : ''; ?>">
            <a class="uim-link" href="<?php echo $topic->url; ?>"<?php echo $topic->name === $current ? ' aria-current="true"' : ''; ?>>
                <span class="uim-i uim-i-<?php echo $topic->icon; ?>"></span>
                <span class="uim-words"><?php echo $topic->title; ?></span>
                <?php if ($topic->state !== '') : ?>
                    <span class="uim-state<?php echo $topic->isOn ? ' uim-on' : ''; ?>"><?php echo $topic->state; ?></span>
                <?php endif; ?>
                <span class="uim-i uim-i-next"></span>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
