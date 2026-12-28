<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The button at an image. A template can replace this file with html/plg_system_uddeim_joomgallery/default.php

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * @var string                  $link       address of the form, ready for HTML
 * @var string                  $attributes attributes that open the short form, or an empty string
 * @var \Joomla\CMS\User\User   $owner
 */
?>
<p class="uddeim-joomgallery-owner">
	<a class="btn btn-primary" href="<?php echo $link; ?>" rel="nofollow"<?php echo $attributes; ?>><span class="icon-envelope" aria-hidden="true"></span> <?php echo Text::_('PLG_SYSTEM_UDDEIM_JOOMGALLERY_WRITE'); ?></a>
</p>
