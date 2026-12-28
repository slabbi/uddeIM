<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the module uddeIM Mailbox. The button for a new message comes first, then the mailboxes, then the rest.

defined('_JEXEC') or die;

/**
 * @var array    $displayData
 * @var object[] $links     task, label, url (ready for output) and count (null without a number)
 * @var int      $unread    Number of new messages, 0 when the module does not show it
 * @var string   $inboxUrl
 * @var int      $received  Number of messages in the inbox, for the conversations
 * @var int      $sent      Number of messages in the outbox, for the conversations
 * @var string   $section   The part of uddeIM on this page, empty on other pages
 * @var bool     $showIcons
 * @var object   $config    Settings of uddeIM
 */
extract($displayData);

$icons   = ['inbox' => 'inbox', 'outbox' => 'send', 'postbox' => 'talk', 'trashcan' => 'trash', 'archive' => 'archive', 'showlists' => 'people', 'settings' => 'settings'];
$section = $section === 'lists' ? 'showlists' : $section;
$compose = null;
$boxes   = [];
$others  = [];

foreach ($links as $link) {
    if ($link->task === 'new') {
        $compose = $link;
        continue;
    }

    $item = (object) [
        'icon'   => $showIcons ? $icons[$link->task] : '',
        'label'  => $link->label,
        'url'    => $link->url,
        'count'  => (string) $link->count,
        'active' => $link->task === $section,
    ];

    if ($link->task === 'postbox') {
        $item->count = '<span title="' . _UDDEIM_INBOX . '">&darr;&thinsp;' . $received . '</span> <span title="' . _UDDEIM_OUTBOX . '">&uarr;&thinsp;' . $sent . '</span>';
    }

    if (in_array($link->task, ['inbox', 'postbox'])) {
        $item->unread = $unread;
        $unread       = 0;
    }

    if (in_array($link->task, ['showlists', 'settings'])) {
        $others[] = $item;
    } else {
        $boxes[] = $item;
    }
}

// Without a link to the inbox, the new messages have their own line.
if ($unread) {
    array_unshift($boxes, (object) [
        'icon' => $showIcons ? 'mail' : '', 'label' => rtrim(strip_tags(_UDDEMODULE_NEWMESSAGES), ': '), 'url' => $inboxUrl, 'unread' => $unread,
    ]);
}

if (!$links && !$boxes) {
    return;
}
?>
<div class="uim-module">
    <?php if ($compose) : ?>
        <a class="uim-compose" href="<?php echo $compose->url; ?>"<?php echo $section === 'new' ? ' aria-current="page"' : ''; ?>><?php if ($showIcons) : ?><span class="uim-i uim-i-pen"></span><?php endif; ?><?php echo $compose->label; ?></a>
    <?php endif; ?>
    <?php foreach (array_filter([$boxes, $others]) as $items) : ?>
        <?php echo uddeIMrenderLayout('module.items', ['items' => $items], $config); ?>
    <?php endforeach; ?>
</div>
