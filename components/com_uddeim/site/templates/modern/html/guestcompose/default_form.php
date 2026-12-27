<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the form where a guest (a visitor who is not logged in) writes a message.
// The values are described in tmpl/guestcompose/default_form.php. They are ready for output, do not escape them again.
// Keep the name of the form ("sendeform") and the names and ids of its fields: the server and the scripts use them.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

/** @var \Uddeim\Component\Uddeim\Site\View\GuestCompose\HtmlView $this */

$form  = $this->form;
$count = 'if (!event.isComposing) { textCount(document.sendeform.pmessage,document.sendeform.characterstyped,' . $form->maxLength . '); }';
$caption = static fn (string $label): string => rtrim($label, ': ');

// The server puts an unknown name in brackets. The error is below the field here, so the name stays as the guest wrote it.
$recipient = $form->marked ? preg_replace('~^\((.*)\)$~us', '$1', $form->recipient) : $form->recipient;

// A field with an error gets the focus. The text of the error is below it.
$mark = static fn (bool $marked): string => $marked
    ? ' class="uim-marked" aria-invalid="true" aria-describedby="uim-error" autofocus' : '';
$showError = static function (bool $marked) use ($form): void {
    if ($marked && $form->error) {
        echo '<p class="uim-error" id="uim-error" role="alert"><span class="uim-i uim-i-info"></span><span>' . $form->error . '</span></p>';
    }
};
$hasField = $form->nameMarked || $form->emailMarked || $form->marked || $form->textMarked || $form->captchaMarked;

// The names are escaped for HTML, the script puts them on the page as plain text.
$users = array_map(static fn (string $name): string => html_entity_decode($name, ENT_QUOTES, 'UTF-8'), $form->users);
?>
<div id="uddeim-writeform">
    <form name="sendeform" method="post" action="<?php echo $form->action; ?>" novalidate>
        <?php echo HTMLHelper::_('form.token'); ?>
        <input type="hidden" name="sendeform_showallusers" value="">
        <input type="hidden" name="started" value="<?php echo $form->startCode; ?>">
        <?php if ($form->returnUrl) : ?>
            <input type="hidden" name="return" value="<?php echo $form->returnUrl; ?>">
        <?php endif; ?>

        <h3><?php echo _UDDEIM_COMPOSE; ?></h3>
        <?php if ($form->error && !$hasField) : ?>
            <div class="alert alert-warning" role="alert"><?php echo $form->error; ?></div>
        <?php endif; ?>

        <div class="uim-two">
            <div>
                <label class="uim-caption" for="uim-guestname"><?php echo $caption(_UDDEIM_YOURNAME); ?></label>
                <input type="text" name="from_name" id="uim-guestname" autocomplete="name" value="<?php echo $form->name; ?>"<?php echo $mark($form->nameMarked); ?>>
                <?php $showError($form->nameMarked); ?>
            </div>
            <div>
                <div class="uim-caption">
                    <label for="uim-guestemail"><?php echo $caption(_UDDEIM_YOUREMAIL); ?></label>
                    <?php if (!$form->emailRequired) : ?>
                        <span class="uim-note"><?php echo Text::_('COM_UDDEIM_MODERN_OPTIONAL'); ?></span>
                    <?php endif; ?>
                </div>
                <input type="email" name="from_email" id="uim-guestemail" autocomplete="email" value="<?php echo $form->email; ?>"<?php echo $mark($form->emailMarked); ?>>
                <?php $showError($form->emailMarked); ?>
                <?php if ($form->canReceiveReply && !$form->emailMarked) : ?>
                    <p class="uim-note"><?php echo Text::_('COM_UDDEIM_MODERN_REPLY_BY_EMAIL'); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="uim-caption">
            <?php if ($form->readonly) : ?>
                <span><?php echo $caption(_UDDEIM_TODP); ?></span>
            <?php else : ?>
                <label for="input_to_name"><?php echo $caption(_UDDEIM_TODP); ?></label>
            <?php endif; ?>
            <?php if ($form->userLink && !$form->readonly) : ?>
                <a href="#" onclick="document.sendeform.sendeform_showallusers.value='2'; document.sendeform.submit(); return false;"><?php echo _UDDEIM_SHOWUSERS; ?></a>
            <?php elseif ($users && !$form->readonly) : ?>
                <button type="button" id="uim-guestusers" aria-controls="uim-users" aria-expanded="<?php echo $form->usersOpen ? 'true' : 'false'; ?>" data-uim-hide="<?php echo Text::_('COM_UDDEIM_MODERN_HIDE_USERS'); ?>"><?php echo _UDDEIM_SHOWUSERS; ?></button>
            <?php endif; ?>
        </div>
        <?php if ($form->readonly) : ?>
            <div class="uim-fixed"><?php echo uddeIMrenderLayout('mailbox.avatar', ['item' => (object) ['userId' => 0, 'name' => $recipient]], $this->config); ?><span><?php echo $recipient; ?></span></div>
        <?php endif; ?>
        <div class="uim-field">
            <input type="<?php echo $form->readonly ? 'hidden' : 'text'; ?>" name="to_name" id="input_to_name" autocomplete="off" value="<?php echo $recipient; ?>"<?php echo $form->readonly ? '' : $mark($form->marked); ?>>
            <?php echo $form->autocomplete; ?>
        </div>
        <?php $showError($form->marked); ?>
        <?php if ($users && !$form->readonly) : ?>
            <ul class="uim-users" id="uim-users" aria-label="<?php echo _UDDEIM_USERLIST; ?>" hidden></ul>
            <p class="uim-note" id="uim-nousers" role="status" hidden><?php echo Text::_('COM_UDDEIM_MODERN_NO_USERS'); ?></p>
            <script type="application/json" id="uim-guestnames"><?php echo json_encode($users, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE); ?></script>
        <?php endif; ?>

        <label class="uim-caption" for="uim-message"><?php echo _UDDEIM_MESSAGE; ?></label>
        <div class="uim-editor<?php echo $form->textMarked ? ' uim-marked' : ''; ?>">
            <textarea name="pmessage" id="uim-message" rows="<?php echo $form->rows; ?>" cols="<?php echo $form->cols; ?>"
                <?php echo $form->textMarked ? 'aria-invalid="true" aria-describedby="uim-error" autofocus' : ''; ?>
                <?php echo $form->maxLength ? 'oninput="' . $count . '" onkeyup="' . $count . '"' : ''; ?>><?php echo $form->text; ?></textarea>
            <?php if ($form->toolbar) : ?>
                <div class="uim-tools"><?php echo $form->toolbar; ?></div>
            <?php endif; ?>
        </div>
        <?php $showError($form->textMarked); ?>
        <?php if ($form->maxLength) : ?>
            <label class="uddeim-textcounter"><input readonly type="text" name="characterstyped" size="4" maxlength="4" tabindex="-1" value="<?php echo $form->maxLength; ?>"> <?php echo _UDDEIM_CHARSLEFT; ?></label>
        <?php endif; ?>

        <?php if ($form->captcha && (int) $this->config->captchatype === 0) : ?>
            <label class="uim-caption" for="security_code"><?php echo Text::_('COM_UDDEIM_MODERN_CAPTCHA'); ?></label>
            <div class="uim-captcha">
                <img id="capimg" alt="" width="120" height="40" data-uim-captcha="<?php echo Uri::root(true); ?>/index.php?option=com_uddeim&amp;task=captcha.image&amp;format=raw">
                <button type="button" class="uim-iconbtn" id="uim-newcaptcha" title="<?php echo Text::_('COM_UDDEIM_MODERN_NEW_CAPTCHA'); ?>" aria-label="<?php echo Text::_('COM_UDDEIM_MODERN_NEW_CAPTCHA'); ?>"><span class="uim-i uim-i-refresh"></span></button>
                <input type="text" name="security_code" id="security_code" autocomplete="off" autocapitalize="none" spellcheck="false"<?php echo $mark($form->captchaMarked); ?>>
            </div>
            <?php $showError($form->captchaMarked); ?>
        <?php elseif ($form->captcha && (int) $this->config->captchatype === 1) : ?>
            <?php // The sum is in the placeholder. Its label is above the field here, like the other labels. ?>
            <label class="uim-caption" for="eccl"><?php echo Text::_('COM_UDDEIM_MODERN_CAPTCHA'); ?></label>
            <?php echo str_replace(
                [_UDDEIM_SECURITYCODE . '*&nbsp;&nbsp;', ' id="eccl"'],
                ['', ' id="eccl"' . ($form->captchaMarked ? ' aria-invalid="true" aria-describedby="uim-error" autofocus' : '')],
                $form->captcha
            ); ?>
            <?php $showError($form->captchaMarked); ?>
        <?php elseif ($form->captcha) : ?>
            <?php echo $form->captcha; ?>
            <?php $showError($form->captchaMarked); ?>
        <?php endif; ?>

        <div class="uim-send"><input type="submit" name="reply" class="uim-btn uim-primary" value="<?php echo _UDDEIM_SUBMIT; ?>"></div>
        <?php // Only spam robots fill this hidden field. Its name is not one that browsers fill in, such as "city". ?>
        <span class="uim-trap" aria-hidden="true"><input type="text" name="subject" value="" tabindex="-1" autocomplete="off"></span>
    </form>
</div>
