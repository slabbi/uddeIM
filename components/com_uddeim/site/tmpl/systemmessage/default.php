<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Shows a system message before it is sent, and asks to confirm it.
// Values and what they contain: components/com_uddeim/src/View/SystemMessage/HtmlView.php.
// All values are ready for output, do not escape them again.
// Keep all hidden fields and the hidden text field.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/** @var \Uddeim\Component\Uddeim\Site\View\SystemMessage\HtmlView $this */
?>
<?php echo $this->menu; ?>
<div id="uddeim-m">
    <div id="uddeim-toplines"><p><?php echo _UDDEIM_SYSGM_PLEASECONFIRM; ?></p></div>
    <div id="uddeim-message">
        <table cellpadding="7" cellspacing="1" width="100%">
            <tr class="sectiontableentry1">
                <td><?php echo implode('<br />', $this->details); ?><br /></td>
            </tr>
            <tr class="sectiontableentry2">
                <td><?php echo $this->body; ?></td>
            </tr>
        </table>
    </div>
    <div id="uddeim-writeform">
        <form method="post" action="<?php echo $this->formAction; ?>">
            <?php echo HTMLHelper::_('form.token'); ?>
            <span style="display: none">
                <?php foreach ($this->fields as $name => $value) : ?>
                    <input type="hidden" name="<?php echo $name; ?>" value="<?php echo $value; ?>" />
                <?php endforeach; ?>
                <textarea style="visibility: hidden;" name="pmessage" class="inputbox" rows="1" cols="60"><?php echo $this->text; ?></textarea>
            </span>
            <input type="submit" name="reply" class="button" value="<?php echo _UDDEIM_SUBMIT; ?>" />
            <input type="button" class="button" value="<?php echo htmlspecialchars(_UDDEIM_DONTSEND, ENT_QUOTES, 'UTF-8'); ?>" onclick="history.go(-1); return false;" />
        </form>
    </div>
    <?php if ($this->hasLink) : ?>
        <div id="uddeim-bottomlines"><p><?php echo _UDDEIM_SYSGM_CHECKLINK; ?></p></div>
    <?php endif; ?>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
