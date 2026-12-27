<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the module uddeIM Modern Inbox, a link to the inbox.

defined('_JEXEC') or die;

/**
 * @var array  $displayData
 * @var string $url    Ready for output
 * @var string $label
 * @var int    $unread
 * @var object $config Settings of uddeIM
 */
extract($displayData);
?>
<div class="uim-module"><?php
    echo uddeIMrenderLayout('module.items', ['items' => [(object) ['icon' => 'inbox', 'label' => $label, 'url' => $url, 'unread' => $unread]]], $config);
?></div>
