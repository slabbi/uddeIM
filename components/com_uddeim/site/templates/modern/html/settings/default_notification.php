<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the settings of the user: e-mail notifications.
// Values and what they contain: src/View/Settings/HtmlView.php. They are ready for output, do not escape them again.
// Keep the names of the form and its fields.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/** @var \Uddeim\Component\Uddeim\Site\View\Settings\HtmlView $this */

$modes    = [1 => _UDDEIM_EMN_ALWAYS, 2 => _UDDEIM_EMN_WHENOFFLINE, 0 => _UDDEIM_EMN_NONE];
$onChoice = fn (int $mode): string => $mode
    ? 'this.form.emailreplycheck.disabled=false;'
    : 'this.form.emailreplycheck.disabled=true; this.form.emailreplycheck.checked=false;';
?>
<form name="emnform" method="post" action="<?php echo $this->link('saveemn'); ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
    <div class="uim-box" role="radiogroup" aria-label="<?php echo _UDDEIM_EMN; ?>">
        <?php foreach ($modes as $mode => $label) : ?>
            <label class="uim-option"><input type="radio" name="emailradio" value="<?php echo $mode; ?>"<?php echo $this->notification->mode === $mode ? ' checked' : ''; ?> onclick="<?php echo $onChoice($mode); ?>"><span><?php echo $label; ?></span></label>
        <?php endforeach; ?>
    </div>
    <div class="uim-box">
        <label class="uim-option"><span><?php echo _UDDEIM_EMN_NOTONREPLY; ?></span><input type="checkbox" class="uim-switch" name="emailreplycheck" value="1"<?php echo $this->notification->notOnReply ? ' checked' : ''; ?><?php echo $this->notification->mode ? '' : ' disabled'; ?>></label>
    </div>
    <div class="uim-save"><button type="submit" class="uim-btn uim-primary"><?php echo _UDDEIM_SAVE; ?></button></div>
</form>
