<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The buttons for BB code above the message. A site template can override this layout
// (System > Site Templates > Create Overrides > Layouts > com_uddeim > compose).
// The script media/com_uddeim/js/formatting.js uses the class "uddeim-format" and the attributes data-tag and data-value.

defined('_JEXEC') or die;

/**
 * @var array $displayData
 * @var bool  $links     Buttons for links and images
 * @var string $theme    Name of the uddeIM style
 * @var int   $maxLength Maximum length of the message, 0 for no limit
 */
extract($displayData);

$escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
$icon   = static fn(string $path): string => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $path . '</svg>';
$button = static fn(string $tag, string $label, string $path, string $key = ''): string => '<button type="button" class="uddeim-format-button" data-tag="' . $tag . '"'
    . ($key ? ' aria-pressed="false" aria-keyshortcuts="Control+' . $key . '"' : '')
    . ' aria-label="' . $escape($label) . '" title="' . $escape($label . ($key ? ' (Ctrl+' . $key . ')' : '')) . '">' . $icon($path) . '</button>';

// readable on a light and on a dark background
$colours = [
    '#d93025' => _UDDEIM_TOOLTIP_COLORRED,
    '#c26401' => _UDDEIM_TOOLTIP_COLORORANGE,
    '#1e8e3e' => _UDDEIM_TOOLTIP_COLORGREEN,
    '#1a73e8' => _UDDEIM_TOOLTIP_COLORBLUE,
    '#9b51e0' => _UDDEIM_TOOLTIP_COLORPURPLE,
    '#757575' => _UDDEIM_TOOLTIP_COLORGREY,
];
$sizes = [
    1 => _UDDEIM_TOOLTIP_FONTSIZE1,
    2 => _UDDEIM_TOOLTIP_FONTSIZE2,
    4 => _UDDEIM_TOOLTIP_FONTSIZE4,
    5 => _UDDEIM_TOOLTIP_FONTSIZE5,
];
?>
<div class="uddeim-format" data-theme="<?php echo $escape($theme); ?>" role="group" aria-label="<?php echo $escape(_UDDEIM_FORMAT_TOOLBAR); ?>" data-max="<?php echo $maxLength; ?>" data-limit="<?php echo $escape(_UDDEIM_FORMAT_LIMIT); ?>">
    <div class="uddeim-format-buttons">
        <?php echo $button('b', _UDDEIM_TOOLTIP_BOLD, '<path stroke-width="2.6" d="M7 5h5.5a3.4 3.4 0 0 1 0 6.8H7zM7 11.8h6.3a3.6 3.6 0 0 1 0 7.2H7z"/>', 'B'); ?>
        <?php echo $button('i', _UDDEIM_TOOLTIP_ITALIC, '<path d="M10 5h7M7 19h7M13.8 5l-3.6 14"/>', 'I'); ?>
        <?php echo $button('u', _UDDEIM_TOOLTIP_UNDERLINE, '<path d="M7 4v7a5 5 0 0 0 10 0V4M6 20h12"/>', 'U'); ?>
        <span class="uddeim-format-line"></span>
        <details class="uddeim-format-menu" name="uddeim-format">
            <summary class="uddeim-format-button" aria-label="<?php echo $escape(_UDDEIM_FORMAT_COLOR); ?>" title="<?php echo $escape(_UDDEIM_FORMAT_COLOR); ?>">
                <?php echo $icon('<path d="M6.5 15.5 12 3.5l5.5 12M8.5 11.5h7"/><path class="uddeim-format-bar" d="M5 20.5h14"/>'); ?>
            </summary>
            <div class="uddeim-format-panel uddeim-format-colours">
                <?php foreach ($colours as $colour => $label) : ?>
                    <button type="button" class="uddeim-format-button" data-tag="color" data-value="<?php echo $colour; ?>" aria-label="<?php echo $escape($label); ?>" title="<?php echo $escape($label); ?>"><span style="background-color: <?php echo $colour; ?>"></span></button>
                <?php endforeach; ?>
            </div>
        </details>
        <details class="uddeim-format-menu" name="uddeim-format">
            <summary class="uddeim-format-button" aria-label="<?php echo $escape(_UDDEIM_FORMAT_SIZE); ?>" title="<?php echo $escape(_UDDEIM_FORMAT_SIZE); ?>">
                <?php echo $icon('<path d="M2.5 19 6 10.5 9.5 19M3.7 16.2h4.6M10.5 19l5.5-14 5.5 14M12.3 14.5h7.4"/>'); ?>
            </summary>
            <div class="uddeim-format-panel uddeim-format-sizes">
                <?php foreach ($sizes as $size => $label) : ?>
                    <button type="button" class="uddeim-format-button uddeim-format-size<?php echo $size; ?>" data-tag="size" data-value="<?php echo $size; ?>"><?php echo $escape($label); ?></button>
                <?php endforeach; ?>
            </div>
        </details>
        <?php if ($links) : ?>
            <span class="uddeim-format-line"></span>
            <?php echo $button('url', _UDDEIM_TOOLTIP_URL, '<path d="M10 14a4 4 0 0 0 5.7 0l3.6-3.6a4 4 0 0 0-5.7-5.7L12 6.3M14 10a4 4 0 0 0-5.7 0l-3.6 3.6a4 4 0 0 0 5.7 5.7l1.6-1.6"/>'); ?>
            <?php echo $button('img', _UDDEIM_TOOLTIP_IMAGE, '<rect x="3.5" y="4.5" width="17" height="15" rx="2"/><circle cx="8.7" cy="9.5" r="1.4"/><path d="m4 17.5 5-4.5 3.5 3 4-4 4 4"/>'); ?>
        <?php endif; ?>
    </div>
    <span class="uddeim-format-status" role="status"></span>
</div>
