<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The content of the bar below every page.
// All values are ready for output, do not escape them again.

defined('_JEXEC') or die;

/**
 * @var array  $displayData
 * @var string $settingsUrl Address of the settings, can be empty
 * @var string $helpUrl     Address of the help page, can be empty
 * @var string $status      Text about the number of messages, can be empty
 */
extract($displayData);
?>
<?php if ($settingsUrl) : ?>
    <a class="btn" href="<?php echo $settingsUrl; ?>"><?php echo _UDDEIM_SETTINGS; ?></a>
<?php endif; ?>
<?php if ($helpUrl) : ?>
    <a class="btn" href="<?php echo $helpUrl; ?>"><?php echo _UDDEIM_HELP; ?></a>
<?php endif; ?>
<?php if ($status) : ?>
    <span class="uddeim-limit-bb"><?php echo $status; ?></span>
<?php endif; ?>
