<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The form where a guest (a visitor who is not logged in) writes a message.
// All values are ready for output, do not escape them again.
// Keep the name of the form ("sendeform") and the names and ids of its fields: the server and the scripts use them.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/**
 * @var \Uddeim\Component\Uddeim\Site\View\GuestCompose\HtmlView $this
 *
 * $form contains:
 * string   action        Address the form is sent to
 * string   startCode     Time when the guest opened the form, signed
 * string   returnUrl     Page the guest came from, can be empty
 * string   name, email   Name and e-mail address of the guest
 * bool     nameMarked, emailMarked, marked, textMarked
 *                        Mark the field for the name, e-mail address, recipient or text because of an error
 * bool     captchaMarked The answer to the CAPTCHA was wrong
 * bool     emailRequired The guest must fill in an e-mail address
 * bool     canReceiveReply  Users can answer guests by e-mail
 * string   recipient     Name of the recipient
 * bool     readonly      The guest cannot change the recipient
 * string   autocomplete  HTML of the suggestions while typing
 * bool     userLink      Show a link to the list of users
 * string[] users         Names for the list of users
 * bool     usersOpen     The guest asked for the list of users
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
        <input type="hidden" name="sendeform_showallusers" value="" />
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
            <tr>
                <td valign="top">
                    <?php echo _UDDEIM_TODP; ?><br />
                    <?php if ($form->readonly) : ?><span data-uddeim-recipient-display<?php echo $mark($form->marked); ?>><?php echo $form->recipient; ?></span><?php endif; ?><input type="<?php echo $form->readonly ? 'hidden' : 'text'; ?>"<?php echo $mark($form->marked); ?> name="to_name" id="input_to_name" aria-label="<?php echo _UDDEIM_TODP_TITLE; ?>" value="<?php echo $form->recipient; ?>" />&nbsp;<?php echo $form->autocomplete; ?></td>
                <td valign="top" align="right"><?php // no white space beside the list, it changes the width of the columns on a phone ?>
                    <?php if ($form->userLink) : ?>
                        <br /><a href="#" onclick="document.sendeform.sendeform_showallusers.value='2'; document.sendeform.submit(); return false;"><?php echo _UDDEIM_SHOWUSERS; ?></a>
                    <?php endif; ?>
                    <?php if ($form->users) : ?>
                        <?php echo _UDDEIM_USERLIST; ?><br /><select size="1" class="inputbox" name="userlist" aria-label="<?php echo _UDDEIM_USERLIST; ?>" onchange="document.sendeform.to_name.value=document.sendeform.userlist.value; const display = document.querySelector('[data-uddeim-recipient-display]'); if (display) display.textContent = this.value; return false;">
                            <option value="">&nbsp;</option>
                            <?php foreach ($form->users as $name) : ?>
                                <option value="<?php echo $name; ?>"><?php echo $name; ?></option>
                            <?php endforeach; ?>
                        </select><?php endif; ?></td>
            </tr>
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
