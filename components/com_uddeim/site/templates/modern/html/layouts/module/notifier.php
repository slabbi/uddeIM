<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the module uddeIM Notifier, a link to the inbox with the newest messages below it.

defined('_JEXEC') or die;

/**
 * @var array    $displayData
 * @var object   $state     notice (text for who cannot use the mailbox, otherwise null), count, inbox
 * @var int      $show      0 = number, 1 = names and text, 2 = names, 3 = only the link
 * @var object[] $messages  from, text, link
 * @var object   $config    Settings of uddeIM
 */
extract($displayData);

if ($state->notice !== null) {
    echo uddeIMrenderLayout('module.notice', ['text' => $state->notice], $config);

    return;
}

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
$link   = (object) [
    'icon'   => 'mail',
    'label'  => $state->count ? _UDDEMODULE_PRIVATEMESSAGES : '<span class="uim-none">' . _UDDEMODULE_NONEW . '</span>',
    'url'    => $state->inbox,
    'unread' => $show === 3 ? 0 : $state->count,
];
?>
<div class="uim-module">
    <?php echo uddeIMrenderLayout('module.items', ['items' => [$link]], $config); ?>
    <?php if ($messages) : ?>
        <ul class="uim-items">
            <?php foreach ($messages as $message) : ?>
                <li><a class="uim-message" href="<?php echo $message->link; ?>"><strong><?php echo $escape($message->from); ?></strong><?php if ($message->text !== '') : ?> <span><?php echo $escape($message->text); ?></span><?php endif; ?></a></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
