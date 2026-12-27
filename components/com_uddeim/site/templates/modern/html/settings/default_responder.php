<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the settings of the user: automatic answer.
// Values and what they contain: src/View/Settings/HtmlView.php. They are ready for output, do not escape them again.
// Keep the names of the form and its fields.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/** @var \Uddeim\Component\Uddeim\Site\View\Settings\HtmlView $this */
?>
<form name="emnrespform" method="post" action="<?php echo $this->link('saveresponderemn'); ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
    <div class="uim-box">
        <label class="uim-option"><span><?php echo _UDDEIM_EMN_AUTORESPONDER; ?></span><input type="checkbox" class="uim-switch" name="autorespondercheck" value="1"<?php echo $this->responder->active ? ' checked' : ''; ?> onclick="this.form.autorespondertext.disabled = !this.checked;"></label>
    </div>
    <label class="uim-caption" for="uim-answer"><?php echo _UDDEIM_MESSAGE; ?></label>
    <textarea name="autorespondertext" id="uim-answer" class="inputbox" rows="5"<?php echo $this->responder->active ? '' : ' disabled'; ?>><?php echo $this->responder->text; ?></textarea>
    <div class="uim-save"><button type="submit" class="uim-btn uim-primary"><?php echo _UDDEIM_SAVE; ?></button></div>
</form>
