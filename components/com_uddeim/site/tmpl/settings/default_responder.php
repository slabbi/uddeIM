<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The settings of the user: automatic answer.
// Values and what they contain: components/com_uddeim/src/View/Settings/HtmlView.php.
// All values are ready for output, do not escape them again.
// Keep the names of the form and its fields.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/** @var \Uddeim\Component\Uddeim\Site\View\Settings\HtmlView $this */
?>
<h4><?php echo _UDDEIM_AUTORESPONDER; ?></h4>
<p><?php echo _UDDEIM_AUTORESPONDER_EXP; ?></p>
<form name="emnrespform" method="post" action="<?php echo $this->link('saveresponderemn'); ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
    <label><input type="checkbox"<?php echo $this->responder->active ? ' checked="checked"' : ''; ?> value="1" name="autorespondercheck" onclick="document.emnrespform.autorespondertext.disabled = !this.checked;" /><?php echo _UDDEIM_EMN_AUTORESPONDER; ?></label><br />
    <textarea name="autorespondertext" class="inputbox" aria-label="<?php echo _UDDEIM_AUTORESPONDER; ?>" rows="4" cols="60"<?php echo $this->responder->active ? '' : ' disabled="disabled"'; ?>><?php echo $this->responder->text; ?></textarea><br />
    <input type="submit" name="reply" class="button" value="<?php echo _UDDEIM_SAVECHANGE; ?>" />
</form>
