<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// A contact form with several recipients: a user who is logged in first chooses one. Guests choose in the form.

defined('_JEXEC') or die;

/**
 * @var array    $displayData
 * @var string   $title
 * @var string   $intro   HTML from an administrator, can be empty. Ready for output, do not escape it again
 * @var string   $text    Asks for a choice
 * @var string[] $choices address => label
 */
extract($displayData);
?>
<div class="uddeim-contactchoice">
    <h2><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></h2>
    <?php if ($intro) : ?>
        <div style="margin-bottom: 1em;"><?php echo $intro; ?></div>
    <?php endif; ?>
    <p><?php echo $text; ?></p>
    <ul>
        <?php foreach ($choices as $url => $label) : ?>
            <li><a href="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8', false); ?>"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></a></li>
        <?php endforeach; ?>
    </ul>
</div>
