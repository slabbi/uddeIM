<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern", modules: a text for who cannot use the mailbox.

defined('_JEXEC') or die;

/**
 * @var array  $displayData
 * @var string $text  HTML
 */
extract($displayData);
?>
<div class="uim-module"><p class="uim-quiet"><span class="uim-i uim-i-lock"></span><span><?php echo $text; ?></span></p></div>
