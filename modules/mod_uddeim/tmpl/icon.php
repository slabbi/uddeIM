<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * Only an envelope with the number of new messages, for example for the menu bar. Guests see nothing.
 *
 * @var object $module
 * @var object $state      notice, count, inbox
 * @var string $envelope   icon
 */

if ($state->notice !== null) {
    return;
}

$label = _UDDEMODULE_PRIVATEMESSAGES . ': ' . Text::plural('MOD_UDDEIM_NOTICE_TITLE', $state->count);
?>
<div class="uddeim-notifier uddeim-notifier-icon" data-uddeim-notifier="<?php echo (int) $module->id; ?>">
	<a href="<?php echo $state->inbox; ?>" title="<?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>" aria-label="<?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>">
		<?php echo $envelope; ?>
		<?php if ($state->count) : ?>
			<span class="uddeim-notifier-number" aria-hidden="true"><?php echo $state->count > 99 ? '99+' : $state->count; ?></span>
		<?php endif; ?>
	</a>
</div>
