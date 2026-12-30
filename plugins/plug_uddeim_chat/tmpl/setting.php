<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The choice of the user, below the settings of uddeIM.
// A template can replace this file with html/plg_system_uddeim_chat/setting.php

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

/** @var bool $isOn does the user want the chat window? */
?>
<form class="uddeim-chat-setting mt-4" method="post" action="<?php echo htmlspecialchars(Uri::getInstance()->toString(), ENT_QUOTES, 'UTF-8'); ?>">
	<h3><?php echo Text::_('PLG_SYSTEM_UDDEIM_CHAT_SETTING'); ?></h3>
	<div class="form-check mb-3">
		<input type="checkbox" class="form-check-input" id="uddeim-chat-on" name="uddeim_chat_on" value="1"<?php echo $isOn ? ' checked' : ''; ?>>
		<label class="form-check-label" for="uddeim-chat-on"><?php echo Text::_('PLG_SYSTEM_UDDEIM_CHAT_SETTING_LABEL'); ?></label>
	</div>
	<input type="hidden" name="uddeim_chat_save" value="1">
	<?php echo HTMLHelper::_('form.token'); ?>
	<button type="submit" class="btn btn-primary"><?php echo Text::_('JSAVE'); ?></button>
</form>
