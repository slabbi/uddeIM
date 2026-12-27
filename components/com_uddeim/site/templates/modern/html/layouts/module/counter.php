<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the module uddeIM Simple Notifier, a small button with the number of new messages.

defined('_JEXEC') or die;

/**
 * @var array  $displayData
 * @var string $url        Ready for output
 * @var int    $count      Number of new messages, -1 for guests
 * @var string $label      The number as a text
 * @var bool   $showNumber
 * @var bool   $showText   Show the text instead of the number
 * @var int    $zero       Without new messages: 0 = show nothing, 1 = show the text, 2 = show the number
 * @var string $image      Address of the chosen image, empty for the envelope of this style
 */
extract($displayData);

if ($count < 0 || (!$count && !$zero)) {
    return;
}

$asText   = $count ? $showNumber && $showText : $zero === 1;
$asNumber = !$asText && ($count ? $showNumber : true);
?>
<div class="uim-module"><a class="uim-counter<?php echo $count ? '' : ' uim-none'; ?>" href="<?php echo $url; ?>" title="<?php echo $label; ?>"<?php echo $asText ? '' : ' aria-label="' . $label . '"'; ?>>
    <?php if ($image && $count) : ?><img src="<?php echo htmlspecialchars($image, ENT_QUOTES, 'UTF-8'); ?>" alt=""><?php else : ?><span class="uim-i uim-i-mail"></span><?php endif; ?>
    <?php if ($asText) : ?><span><?php echo $label; ?></span><?php endif; ?>
    <?php if ($asNumber) : ?><span<?php echo $count ? ' class="uim-new"' : ''; ?>><?php echo $count; ?></span><?php endif; ?>
</a></div>
