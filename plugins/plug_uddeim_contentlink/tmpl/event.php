<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The buttons at an event of JEM. A template can replace this file with html/plg_content_uddeim_contentlink/event.php

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * @var array[] $buttons for each recipient: name (not escaped), and link and attributes, as in author.php
 */
?>
<div class="uddeim-contentlink-event">
<?php foreach ($buttons as $button) : ?>
	<p>
		<a class="btn btn-secondary btn-sm" href="<?php echo $button['link']; ?>" rel="nofollow"<?php echo $button['attributes']; ?>><span class="icon-envelope" aria-hidden="true"></span> <?php echo Text::sprintf('PLG_CONTENT_UDDEIM_CONTENTLINK_EVENT', htmlspecialchars($button['name'], ENT_QUOTES, 'UTF-8')); ?></a>
	</p>
<?php endforeach; ?>
</div>
