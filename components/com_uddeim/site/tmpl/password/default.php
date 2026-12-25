<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Asks for the password of an encrypted message.
// Values and what they contain: components/com_uddeim/src/View/Password/HtmlView.php.
// All values are ready for output, do not escape them again.
// Keep the name of the password field.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/** @var \Uddeim\Component\Uddeim\Site\View\Password\HtmlView $this */
?>
<?php echo $this->menu; ?>
<div id="uddeim-m">
    <div id="uddeim-overview">
        <p><b><?php echo _UDDEIM_PASSWORD; ?></b></p>
        <form name="showform" method="post" action="<?php echo $this->formAction; ?>">
            <?php echo HTMLHelper::_('form.token'); ?>
            <?php echo _UDDEIM_PASSWORDBOX; ?>: <input type="password" autocomplete="new-password" name="cryptpass" value="" /><?php echo _UDDEIM_DECRYPTIONTEXT; ?><br /><br />
            <input type="submit" name="sendpass" class="button" value="<?php echo _UDDEIM_SUBMIT; ?>" />
        </form>
    </div>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
