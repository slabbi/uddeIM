<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The button at a contact. A template can replace this file with html/plg_content_uddeim_contentlink/contact.php

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * @var string $link       address of the form, ready for HTML
 * @var string $attributes attributes that open the short form, or an empty string
 */
?>
<p class="uddeim-contentlink-contact">
	<a class="btn btn-secondary btn-sm" href="<?php echo $link; ?>" rel="nofollow"<?php echo $attributes; ?>><span class="icon-envelope" aria-hidden="true"></span> <?php echo Text::_('PLG_CONTENT_UDDEIM_CONTENTLINK_CONTACT'); ?></a>
</p>
