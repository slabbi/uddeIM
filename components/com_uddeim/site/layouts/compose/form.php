<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The form to write a message, an answer or a system message. A site template can override this
// layout (System > Site Templates > Create Overrides > Layouts > com_uddeim > compose).
// All values are ready for output, do not escape them again.
// Keep the name of the form ("sendeform") and the names and ids of its fields: the server and the scripts use them.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

/**
 * @var array      $displayData
 * @var string     $wait       Text that tells a new member how long to wait, shown instead of the form
 * @var string     $action     Address the form is sent to
 * @var bool       $isSystem   System message
 * @var bool       $isReply    Answer to message $messageId
 * @var bool       $moderated  An administrator reads the messages of this user before they are delivered
 * @var string     $dayNote    Text that tells how many messages the user can still send today, empty without a maximum
 * @var string     $returnUrl  Page to show after sending
 * @var string     $error      Text of an error, except when the message is empty ($textError)
 * @var int        $messageId  Message this one answers
 * @var array      $groups     Groups for a system message (value => name)
 * @var bool       $groupList  Show the groups as a list
 * @var array      $system     Choices for a system message: group, asSystem and hours
 * @var bool       $codeHelp   Explain the BB code of a system message
 * @var array|null $recipient  Field for the recipient, only for a new message, see form/recipient.php
 * @var string     $replyTo    User id of the recipient of an answer
 * @var string     $replyName  Name of the recipient of an answer, only after an error
 * @var array|null $about      Item that a new message is about: value and label of the checkbox
 * @var array|null $quote      Words from that item: value (also the text to show) and label of the checkbox
 * @var string     $toolbar    HTML of the buttons for BB code, smileys and emoji
 * @var string     $text
 * @var string     $textError  Error about an empty message
 * @var bool       $textMarked Mark the text field because of an error
 * @var int        $rows
 * @var int        $cols
 * @var int        $width      Width of the text field in pixels, 0 for no fixed width
 * @var int        $maxLength  Maximum length for the text counter, 0 for no counter
 * @var string     $upload     HTML of the field for attachments
 * @var bool       $password   The user can encrypt the message with a password
 * @var string     $passwordNote Warning that the password has to be entered again, can be empty
 * @var string     $captcha    HTML of the CAPTCHA
 * @var array      $options    Options below the text (name => checked)
 */
extract($displayData);

if ($wait) : ?>
<div id="uddeim-bottomlines"><div class="alert alert-info"><?php echo $wait; ?></div></div>
<?php return; endif;

$style = ($width ? 'width: ' . $width . 'px; ' : '') . ($textMarked ? 'border: 2px solid #c52827; ' : '');
$count = 'if (!event.isComposing) { textCount(document.sendeform.pmessage,document.sendeform.characterstyped,' . $maxLength . '); }';
$check = static fn(string $name): string => '<input type="checkbox" value="1" ' . ($options[$name] ? 'checked="checked" ' : '') . 'name="' . $name . '" />';
?>
<div id="uddeim-writeform">
    <br />
    <form enctype="multipart/form-data" name="sendeform" method="post" <?php echo $isSystem ? '' : 'autocomplete="off" '; ?>action="<?php echo $action; ?>">
        <?php echo HTMLHelper::_('form.token'); ?>
        <?php if (!$isSystem) : ?>
            <input type="hidden" name="sendeform_showallusers" value="" />
        <?php endif; ?>
        <?php if ($moderated) : ?>
            <p><?php echo _UDDEIM_MCP_MODERATED; ?></p>
        <?php endif; ?>
        <?php if ($dayNote) : ?>
            <p><?php echo $dayNote; ?></p>
        <?php endif; ?>
        <?php if ($returnUrl) : ?>
            <input type="hidden" name="return" value="<?php echo $returnUrl; ?>" />
        <?php endif; ?>

        <?php if ($isSystem) : ?>
            <?php echo $this->sublayout('system', $displayData); ?>
        <?php elseif ($isReply) : ?>
            <?php if ($replyName || $error) : ?>
                <table width="100%" cellspacing="0" cellpadding="0">
                    <?php if ($replyName) : ?>
                        <tr><td colspan="2"><?php echo _UDDEIM_TODP; ?> <?php echo $replyName; ?></td></tr>
                    <?php endif; ?>
                    <?php if ($error) : ?>
                        <tr><td colspan="2"><div class="alert alert-warning" role="alert"><?php echo $error; ?></div></td></tr>
                    <?php endif; ?>
                </table>
                <br />
            <?php endif; ?>
            <input type="hidden" name="to_id" value="<?php echo $replyTo; ?>" />&nbsp;<input type="hidden" name="messageid" value="<?php echo $messageId; ?>" />
            <input type="hidden" name="to_name" value="" />
        <?php else : ?>
            <?php echo $this->sublayout('recipient', $recipient + ['error' => $error, 'messageId' => $messageId]); ?>
            <br />
        <?php endif; ?>

        <?php if (!empty($about)) : ?>
            <p><label><input type="checkbox" name="about" value="<?php echo $about['value']; ?>" checked="checked" /> <?php echo $about['label']; ?></label></p>
        <?php endif; ?>
        <?php if (!empty($quote)) : ?>
            <div class="uddeim-compose-quote">
                <label><input type="checkbox" name="quote" value="<?php echo $quote['value']; ?>" checked="checked" /> <?php echo $quote['label']; ?></label>
                <blockquote class="uddeim-quote"><?php echo nl2br($quote['value']); ?></blockquote>
            </div>
        <?php endif; ?>
        <?php echo $toolbar; ?>
        <span><?php echo $isReply ? _UDDEIM_REPLY : _UDDEIM_MESSAGE; ?></span><br />
        <?php if ($textError) : ?>
            <div id="uddeim-empty-message-error" class="alert alert-warning" role="alert"><?php echo $textError; ?></div>
        <?php endif; ?>
        <textarea name="pmessage" class="inputbox" aria-label="<?php echo $isReply ? _UDDEIM_REPLY : _UDDEIM_MESSAGE; ?>" rows="<?php echo $rows; ?>" cols="<?php echo $cols; ?>"
            <?php echo $textError ? 'aria-invalid="true" aria-describedby="uddeim-empty-message-error"' : ''; ?>
            <?php echo $style ? 'style="' . $style . '"' : ''; ?>
            <?php echo $maxLength ? 'oninput="' . $count . '" onkeyup="' . $count . '"' : ''; ?>><?php echo $text; ?></textarea>
        <?php if ($maxLength) : ?>
            <div class="uddeim-textcounter">
                <input style="background-color: lightgray;" readonly="readonly" type="text" name="characterstyped" size="4" maxlength="4" value="<?php echo $maxLength; ?>" aria-label="<?php echo _UDDEIM_CHARSLEFT; ?>" /> <?php echo _UDDEIM_CHARSLEFT; ?>
            </div>
        <?php endif; ?>

        <?php echo $upload; ?>
        <?php if ($password) : ?>
            <?php if (!empty($passwordNote)) : ?>
                <div class="alert alert-warning" role="alert"><?php echo $passwordNote; ?></div>
            <?php endif; ?>
            <div class="alert bg-light uddeim-password"><a href="javascript:uddeidswap('divpass');"><?php echo _UDDEIM_PASSWORDBOX; ?></a><span id="divpass" style="visibility:<?php echo empty($passwordNote) ? 'hidden' : 'visible'; ?>;">: <input type="password" autocomplete="new-password" name="cryptpass" value="" /><?php echo _UDDEIM_ENCRYPTIONTEXT; ?></span></div>
        <?php endif; ?>
        <?php echo $captcha; ?>

        <?php if ($options) : ?>
            <?php // no white space between the options, it would show ?>
            <div class="uddeim-sendoption"><?php
                if (isset($options['tobedeleted'])) :
                    ?><label><?php echo $check('tobedeleted') . _UDDEIM_TRASHORIGINAL; ?></label>&nbsp;<?php
                endif;
                if (isset($options['tobedeletedsent'])) :
                    ?><label><?php echo $check('tobedeletedsent') . _UDDEIM_TRASHORIGINALSENT; ?></label>&nbsp;<?php
                endif;
                if (isset($options['copytome'])) :
                    ?><label><?php echo $check('copytome'); ?>&nbsp;<?php echo _UDDEIM_SENDCOPYTOME; ?></label>&nbsp;<?php
                endif;
                if (isset($options['addccinfo'])) :
                    ?><label title="<?php echo _UDDEIM_ADDCCINFO_TITLE; ?>"><?php echo $check('addccinfo') . _UDDEIM_ADDCCINFO; ?></label><?php
                endif;
                if (isset($options['forceembedded'])) :
                    ?><span title="<?php echo _UDDEIM_ADDEMAIL_TITLE; ?>"><?php echo $check('forceembedded') . _UDDEIM_ADDEMAIL_SELECT; ?></span><?php
                endif;
                if (isset($options['sysgm_nonotify'])) :
                    ?><span><?php echo $check('sysgm_nonotify') . _UDDEIM_SEND_NONOTIFY; ?></span><?php
                endif;
            ?></div>
        <?php endif; ?>

        <div class="uddeim-sendbutton">
            <input type="submit" name="reply" class="button btn-primary" style="margin:1em;" value="<?php echo _UDDEIM_SUBMIT; ?>" />
        </div>
    </form>
</div>
