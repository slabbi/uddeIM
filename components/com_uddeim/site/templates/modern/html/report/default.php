<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": asks why the user reports a message.
// Values and what they contain: src/View/Report/HtmlView.php. They are ready for output, do not escape them again.
// Keep the name of the field "reason".

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Site\View\Report\HtmlView $this */
?>
<?php echo $this->menu; ?>
<div id="uddeim-m">
    <form class="uim-report" name="reportform" method="post" action="<?php echo $this->formAction; ?>">
        <?php echo HTMLHelper::_('form.token'); ?>
        <h3><?php echo _UDDEIM_SPAMCONTROL_REPORT; ?></h3>
        <p class="uim-lead"><?php echo $this->title; ?><br><?php echo $this->date; ?></p>
        <fieldset>
            <legend><?php echo Text::_('COM_UDDEIM_REPORT_WHY'); ?></legend>
            <div class="uim-box">
                <?php foreach ($this->reasons as $value => $label) : ?>
                    <label class="uim-option"><input type="radio" name="reason" value="<?php echo $value; ?>" required> <span><?php echo $label; ?></span></label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <p class="uim-note"><?php echo $this->notice; ?></p>
        <div class="uim-buttons">
            <input type="submit" class="uim-btn uim-primary" value="<?php echo _UDDEIM_SPAMCONTROL_REPORT; ?>">
            <a class="uim-btn" href="<?php echo $this->cancelUrl; ?>"><?php echo Text::_('JCANCEL'); ?></a>
        </div>
    </form>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
