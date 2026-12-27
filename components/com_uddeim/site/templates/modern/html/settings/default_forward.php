<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the settings of the user: forwarding messages to another user.
// Values and what they contain: src/View/Settings/HtmlView.php. They are ready for output, do not escape them again.
// Keep the names of the form and its fields.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Site\View\Settings\HtmlView $this */
?>
<form name="emnfwdform" method="post" action="<?php echo $this->link('saveforwardemn'); ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
    <div class="uim-box">
        <label class="uim-option"><span><?php echo _UDDEIM_EMN_AUTOFORWARD; ?></span><input type="checkbox" class="uim-switch" name="autoforwardcheck" value="1"<?php echo $this->forward->active ? ' checked' : ''; ?> onclick="this.form.autoforwardid.disabled = !this.checked;"></label>
    </div>
    <label><span class="uim-caption"><?php echo Text::_('COM_UDDEIM_MODERN_FORWARD_TO'); ?></span>
    <?php echo $this->forward->users; ?></label>
    <div class="uim-save"><button type="submit" class="uim-btn uim-primary"><?php echo _UDDEIM_SAVE; ?></button></div>
</form>
