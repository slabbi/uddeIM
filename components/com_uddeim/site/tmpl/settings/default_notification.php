<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The settings of the user: e-mail notifications.
// Values and what they contain: components/com_uddeim/src/View/Settings/HtmlView.php.
// All values are ready for output, do not escape them again.
// Keep the names of the form and its fields.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/** @var \Uddeim\Component\Uddeim\Site\View\Settings\HtmlView $this */
?>
<?php
$modes    = [1 => _UDDEIM_EMN_ALWAYS, 2 => _UDDEIM_EMN_WHENOFFLINE, 0 => _UDDEIM_EMN_NONE];
$onChoice = fn (int $mode): string => $mode
    ? 'document.emnform.emailreplycheck.disabled=false;'
    : 'document.emnform.emailreplycheck.disabled=true; document.emnform.emailreplycheck.checked=false;';
?>
<h4><?php echo _UDDEIM_EMN; ?></h4>
<p><?php echo _UDDEIM_EMN_EXP; ?></p>
<form name="emnform" method="post" action="<?php echo $this->link('saveemn'); ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
    <?php foreach ($modes as $mode => $label) : ?>
        <label><input type="radio"<?php echo $this->notification->mode === $mode ? ' checked="checked"' : ''; ?> name="emailradio" value="<?php echo $mode; ?>" onclick="<?php echo $onChoice($mode); ?>" /><?php echo $label; ?></label><br />
    <?php endforeach; ?>
    <label><input type="checkbox"<?php echo $this->notification->notOnReply ? ' checked="checked"' : ''; ?> value="1" name="emailreplycheck"<?php echo $this->notification->mode ? '' : ' disabled="disabled"'; ?> /><?php echo _UDDEIM_EMN_NOTONREPLY; ?></label><br />
    <input type="submit" name="reply" class="button" value="<?php echo _UDDEIM_SAVECHANGE; ?>" />
</form>
