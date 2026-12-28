<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the filter of a list, with a button for each choice. It can be on the page twice.
// The values are described in layouts/navigation/filter.php. They are ready for output, do not escape them again.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

extract($displayData);

$button = fn (string $label, bool $active, string $name = ''): string => '<button type="submit" class="uim-chip"'
    . ($name ? ' name="' . $name . '" value="1"' : '') . ' aria-pressed="' . ($active ? 'true' : 'false') . '">' . $label . '</button>';
?>
<form class="uim-filter" name="filterform" method="post" action="<?php echo $action; ?>" title="<?php echo $title; ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
    <input type="hidden" name="sort_mode" value="<?php echo $sort; ?>">
    <?php if ($kind || \uddeIMgetInboxKind()) : ?><input type="hidden" name="filter_kind" value="<?php echo $kind; ?>"><?php endif; ?>
    <?php echo $button(trim(_UDDEIM_FILTER_ALL, ' -'), !$unread && !$flagged); ?>
    <?php echo $button(_UDDEIM_FILTER_UNREAD, $unread, 'filter_unread'); ?>
    <?php echo $showFlagged ? $button(_UDDEIM_FILTER_FLAGGED, $flagged, 'filter_flagged') : ''; ?>
    <?php // Choosing a name keeps the button that is active. ?>
    <select name="filter_user" aria-label="<?php echo $title; ?>" onchange="this.form.requestSubmit(this.form.querySelector('[aria-pressed=true]'));">
        <?php foreach ($users as $id => $name) : ?>
            <option value="<?php echo $id; ?>"<?php echo $id === $user ? ' selected' : ''; ?>><?php echo $name; ?></option>
        <?php endforeach; ?>
    </select>
    <?php if ($result) : ?>
        <span class="uim-result" role="status"><?php echo $result; ?></span>
    <?php endif; ?>
</form>
