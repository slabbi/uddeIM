<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the module uddeIM Statistics.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * @var array $displayData
 * @var int[] $counts      Number of days (0 for all messages) => number of messages
 */
extract($displayData);

if (!$counts) {
    return;
}

// All messages come last
if (isset($counts[0])) {
    $all = $counts[0];
    unset($counts[0]);
    $counts[0] = $all;
}
?>
<div class="uim-module"><dl class="uim-numbers">
    <?php foreach ($counts as $days => $count) : ?>
        <div>
            <dt><?php echo $days ? Text::sprintf('COM_UDDEIM_MODERN_LAST_DAYS', $days) : Text::_('COM_UDDEIM_MODERN_ALL_MESSAGES'); ?></dt>
            <dd><?php echo number_format($count, 0, Text::_('DECIMALS_SEPARATOR'), Text::_('THOUSANDS_SEPARATOR')); ?></dd>
        </div>
    <?php endforeach; ?>
</dl></div>
