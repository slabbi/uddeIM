<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The button at an article. A template can replace this file with html/plg_content_uddeim_contentlink/author.php

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * @var string $link       address of the form, ready for HTML
 * @var string $attributes attributes that open the short form, or an empty string
 */
?>
<p class="uddeim-contentlink-author">
	<a class="btn btn-secondary btn-sm" href="<?php echo $link; ?>" rel="nofollow"<?php echo $attributes; ?>><span class="icon-envelope" aria-hidden="true"></span> <?php echo Text::_('PLG_CONTENT_UDDEIM_CONTENTLINK_AUTHOR'); ?></a>
</p>
