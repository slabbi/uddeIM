<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The settings of the user: forwarding messages to another user.
// Values and what they contain: components/com_uddeim/src/View/Settings/HtmlView.php.
// All values are ready for output, do not escape them again.
// Keep the names of the form and its fields.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/** @var \Uddeim\Component\Uddeim\Site\View\Settings\HtmlView $this */
?>
<h4><?php echo _UDDEIM_AUTOFORWARD; ?></h4>
<p><?php echo _UDDEIM_AUTOFORWARD_EXP; ?></p>
<form name="emnfwdform" method="post" action="<?php echo $this->link('saveforwardemn'); ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
    <label><input type="checkbox"<?php echo $this->forward->active ? ' checked="checked"' : ''; ?> value="1" name="autoforwardcheck" onclick="document.emnfwdform.autoforwardid.disabled = !this.checked;" /><?php echo _UDDEIM_EMN_AUTOFORWARD; ?></label><br />
    <?php echo $this->forward->users; ?><br />
    <input type="submit" name="reply" class="button" value="<?php echo _UDDEIM_SAVECHANGE; ?>" />
</form>
