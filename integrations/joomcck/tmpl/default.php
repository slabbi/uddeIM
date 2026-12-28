<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The button at a record. A template can replace this file with html/plg_system_uddeim_joomcck/default.php

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * @var string                  $link       address of the form, ready for HTML
 * @var string                  $attributes attributes that open the short form, or an empty string
 * @var \Joomla\CMS\User\User   $author
 */
?>
<p class="uddeim-joomcck-author mt-3">
	<a class="btn btn-primary" href="<?php echo $link; ?>" rel="nofollow"<?php echo $attributes; ?>><span class="icon-envelope" aria-hidden="true"></span> <?php echo Text::_('PLG_SYSTEM_UDDEIM_JOOMCCK_WRITE'); ?></a>
</p>
