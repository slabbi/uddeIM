<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The form where a guest (a visitor who is not logged in) writes a message.
// All values are ready for output, do not escape them again.
// Keep the name of the form ("sendeform") and the names and ids of its fields: the server and the scripts use them.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/**
 * @var \Uddeim\Component\Uddeim\Site\View\GuestCompose\HtmlView $this
 *
 * $form contains:
 * string   action        Address the form is sent to
 * string   startCode     Time when the guest opened the form, signed
 * string   returnUrl     Page the guest came from, can be empty
 * string   name, email   Name and e-mail address of the guest
 * bool     nameMarked, emailMarked, textMarked, recipientMarked
 *                        Mark the field for the name, e-mail address, text or recipient because of an error
 * bool     captchaMarked The answer to the CAPTCHA was wrong
 * bool     emailRequired The guest must fill in an e-mail address
 * bool     canReceiveReply  Users can answer guests by e-mail
 * string   recipient     Who gets the message: the user name if the address of the page has it, otherwise a text without a name. The guest cannot change it, the address of the form contains the user. Empty for a contact form without a name
 * string[] recipients    Contact form where the guest chooses the recipient: code => name. Otherwise empty
 * string   recipientCode Code of the chosen recipient, can be empty
 * string   error         Text of the error, can be empty
 * string   toolbar       HTML of the buttons for BB code, smileys and emoji
 * string   text
 * int      rows, cols
 * int      width         Width of the text field in pixels, 0 for no fixed width
 * int      maxLength     Maximum length for the text counter, 0 for no counter
 * string   captcha       HTML of the CAPTCHA
 */
$form  = $this->form;
$mark  = static fn (bool $marked): string => $marked ? ' style="border: 2px solid #c52827;" aria-invalid="true"' : '';
$style = ($form->width ? 'width: ' . $form->width . 'px; ' : '') . ($form->textMarked ? 'border: 2px solid #c52827; ' : '');
$count = 'if (!event.isComposing) { textCount(document.sendeform.pmessage,document.sendeform.characterstyped,' . $form->maxLength . '); }';
?>
<div id="uddeim-writeform">
    <form name="sendeform" method="post" action="<?php echo $form->action; ?>">
        <?php echo HTMLHelper::_('form.token'); ?>
        <input type="hidden" name="started" value="<?php echo $form->startCode; ?>" />
        <?php if ($form->returnUrl) : ?>
            <input type="hidden" name="return" value="<?php echo $form->returnUrl; ?>" />
        <?php endif; ?>

        <table width="100%" cellspacing="0" cellpadding="0">
            <tr>
                <td colspan="2" valign="top"><?php echo _UDDEIM_YOURNAME; ?><br /><input type="text"<?php echo $mark($form->nameMarked); ?> name="from_name" aria-label="<?php echo _UDDEIM_YOURNAME; ?>" value="<?php echo $form->name; ?>" /></td>
            </tr>
            <tr>
                <td colspan="2" valign="top"><?php echo _UDDEIM_YOUREMAIL; ?><br /><input type="text"<?php echo $mark($form->emailMarked); ?> name="from_email" aria-label="<?php echo _UDDEIM_YOUREMAIL; ?>" value="<?php echo $form->email; ?>" /></td>
            </tr>
            <?php if ($form->recipients) : ?>
                <tr>
                    <td colspan="2" valign="top" style="width: 100%;"><?php echo _UDDEIM_TODP; ?><br />
                        <select name="contact_to" class="form-select"<?php echo $mark($form->recipientMarked); ?> aria-label="<?php echo rtrim(_UDDEIM_TODP, ': '); ?>">
                            <option value=""><?php echo Text::_('COM_UDDEIM_CONTACT_SELECT'); ?></option>
                            <?php foreach ($form->recipients as $code => $name) : ?>
                                <option value="<?php echo $code; ?>"<?php echo (string) $code === $form->recipientCode ? ' selected' : ''; ?>><?php echo $name; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
            <?php elseif ($form->recipient) : ?>
                <tr>
                    <td colspan="2" valign="top"><?php echo _UDDEIM_TODP; ?><br /><span data-uddeim-recipient-display><?php echo $form->recipient; ?></span></td>
                </tr>
            <?php endif; ?>
            <?php if ($form->error) : ?>
                <tr><td colspan="2"><div class="alert alert-warning" role="alert"><?php echo $form->error; ?></div></td></tr>
            <?php endif; ?>
        </table>
        <br />

        <?php echo $form->toolbar; ?>
        <span><?php echo _UDDEIM_MESSAGE; ?></span><br />
        <textarea name="pmessage" class="inputbox" aria-label="<?php echo _UDDEIM_MESSAGE; ?>" rows="<?php echo $form->rows; ?>" cols="<?php echo $form->cols; ?>"
            <?php echo $style ? 'style="' . $style . '"' : ''; ?>
            <?php echo $form->maxLength ? 'oninput="' . $count . '" onkeyup="' . $count . '"' : ''; ?>><?php echo $form->text; ?></textarea>
        <?php if ($form->maxLength) : ?>
            <div class="uddeim-textcounter">
                <input style="background-color: lightgray;" readonly="readonly" type="text" name="characterstyped" size="4" maxlength="4" value="<?php echo $form->maxLength; ?>" aria-label="<?php echo _UDDEIM_CHARSLEFT; ?>" /> <?php echo _UDDEIM_CHARSLEFT; ?>
            </div>
        <?php endif; ?>

        <?php echo $form->captcha; ?>
        <div class="uddeim-sendbutton"><input type="submit" name="reply" class="button" value="<?php echo _UDDEIM_SUBMIT; ?>" />&nbsp;</div>
        <?php // Only spam robots fill this hidden field. Its name is not one that browsers fill in, such as "city". ?>
        <span style="visibility:hidden;" aria-hidden="true"><input type="text" name="subject" value="" tabindex="-1" autocomplete="off" /></span>
    </form>
</div>
