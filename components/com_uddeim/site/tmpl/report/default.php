<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Asks why the user reports a message.
// Values and what they contain: components/com_uddeim/src/View/Report/HtmlView.php.
// All values are ready for output, do not escape them again.
// Keep the name of the field "reason".

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Site\View\Report\HtmlView $this */
?>
<?php echo $this->menu; ?>
<div id="uddeim-m">
    <div id="uddeim-overview">
        <p><b><?php echo _UDDEIM_SPAMCONTROL_REPORT; ?></b></p>
        <p><?php echo $this->title; ?><br /><?php echo $this->date; ?></p>
        <form name="reportform" method="post" action="<?php echo $this->formAction; ?>">
            <?php echo HTMLHelper::_('form.token'); ?>
            <fieldset class="uddeim-report-reasons">
                <legend class="fs-6"><?php echo Text::_('COM_UDDEIM_REPORT_WHY'); ?></legend>
                <?php $number = 0; ?>
                <?php foreach ($this->reasons as $value => $label) : ?>
                    <?php $id = 'uddeim-reason-' . ++$number; ?>
                    <div class="form-check">
                        <input type="radio" class="form-check-input" name="reason" id="<?php echo $id; ?>" value="<?php echo $value; ?>" required="required" />
                        <label class="form-check-label" for="<?php echo $id; ?>"><?php echo $label; ?></label>
                    </div>
                <?php endforeach; ?>
            </fieldset>
            <p><?php echo $this->notice; ?></p>
            <input type="submit" class="button btn btn-primary" value="<?php echo _UDDEIM_SPAMCONTROL_REPORT; ?>" />
            <a class="btn btn-secondary" href="<?php echo $this->cancelUrl; ?>"><?php echo Text::_('JCANCEL'); ?></a>
        </form>
    </div>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
