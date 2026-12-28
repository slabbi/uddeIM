<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

/**
 * Counter, or a list with the newest messages.
 *
 * @var object   $module
 * @var object   $state        notice, count, inbox
 * @var int      $show         0 = number, 1 = names and text, 2 = names, 3 = only the heading
 * @var object[] $messages     from, text, link
 * @var string   $containerId
 * @var string   $envelope     icon
 * @var object   $config       settings of uddeIM
 */

// A uddeIM style can have its own HTML for this module, as "modern" does.
$html = uddeIMrenderModule('notifier', ['state' => $state, 'show' => $show, 'messages' => $messages], $config);

if ($html !== null) {
    // The script refreshes the content of this element.
    echo '<div class="uddeim-notifier" data-uddeim-notifier="' . (int) $module->id . '">' . $html . '</div>';

    return;
}

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
?>
<div<?php echo $containerId ? ' id="' . $containerId . '"' : ''; ?> class="uddeim-notifier" data-uddeim-notifier="<?php echo (int) $module->id; ?>">
<?php if ($state->notice !== null) : ?>
	<p class="uddeim-module-head uddeim-notifier-notice"><?php echo $state->notice; ?></p>
<?php else : ?>
	<p class="uddeim-module-head">
		<a href="<?php echo $state->inbox; ?>">
			<?php echo $envelope; ?>
			<?php echo _UDDEMODULE_PRIVATEMESSAGES; ?>
		</a>
	</p>
	<?php if (!$state->count) : ?>
		<p class="uddeim-module-body"><?php echo _UDDEMODULE_NONEW; ?></p>
	<?php elseif ($show === 0) : ?>
		<p class="uddeim-module-body"><a href="<?php echo $state->inbox; ?>"><?php echo _UDDEMODULE_NEWMESSAGES; ?> <span class="badge bg-success"><?php echo $state->count; ?></span></a></p>
	<?php endif; ?>
	<?php foreach ($messages as $message) : ?>
		<p class="uddeim-module-row">
			<?php if ($message->text === '') : ?>
				<a href="<?php echo $message->link; ?>"><?php echo $escape($message->from); ?></a>
			<?php else : ?>
				<?php echo $escape($message->from); ?> <a href="<?php echo $message->link; ?>"><?php echo $escape($message->text); ?></a>
			<?php endif; ?>
		</p>
	<?php endforeach; ?>
<?php endif; ?>
</div>
