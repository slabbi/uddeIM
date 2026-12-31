<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the form to write a message, an answer or a system message.
// The values are described in layouts/compose/form.php. They are ready for output, do not escape them again.
// Keep the name of the form ("sendeform") and the names and ids of its fields: the server and the scripts use them.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

extract($displayData);

if ($wait) : ?>
<div class="alert alert-info"><?php echo $wait; ?></div>
<?php return; endif;

$count  = 'if (!event.isComposing) { textCount(document.sendeform.pmessage,document.sendeform.characterstyped,' . $maxLength . '); }';
$labels = [
    'tobedeleted'     => [_UDDEIM_TRASHORIGINAL, ''],
    'tobedeletedsent' => [_UDDEIM_TRASHORIGINALSENT, ''],
    'copytome'        => [_UDDEIM_SENDCOPYTOME, ''],
    'addccinfo'       => [_UDDEIM_ADDCCINFO, _UDDEIM_ADDCCINFO_TITLE],
    'forceembedded'   => [_UDDEIM_ADDEMAIL_SELECT, _UDDEIM_ADDEMAIL_TITLE],
    'sysgm_nonotify'  => [_UDDEIM_SEND_NONOTIFY, ''],
];
?>
<div id="uddeim-writeform">
    <form enctype="multipart/form-data" name="sendeform" method="post" <?php echo $isSystem ? '' : 'autocomplete="off" '; ?>action="<?php echo $action; ?>">
        <?php echo HTMLHelper::_('form.token'); ?>
        <?php if (!$isSystem) : ?>
            <input type="hidden" name="sendeform_showallusers" value="">
        <?php endif; ?>
        <?php if ($returnUrl) : ?>
            <input type="hidden" name="return" value="<?php echo $returnUrl; ?>">
        <?php endif; ?>
        <?php if ($moderated) : ?>
            <p class="uim-note"><?php echo _UDDEIM_MCP_MODERATED; ?></p>
        <?php endif; ?>

        <?php if ($dayNote) : ?>
            <p class="uim-note"><?php echo $dayNote; ?></p>
        <?php endif; ?>

        <?php if ($isSystem) : ?>
            <?php echo $this->sublayout('system', $displayData); ?>
        <?php elseif ($isReply) : ?>
            <?php if ($replyName) : ?>
                <p><?php echo _UDDEIM_TODP; ?> <?php echo $replyName; ?></p>
            <?php endif; ?>
            <?php if ($error) : ?>
                <div class="alert alert-warning" role="alert"><?php echo $error; ?></div>
            <?php endif; ?>
            <input type="hidden" name="to_id" value="<?php echo $replyTo; ?>">
            <input type="hidden" name="messageid" value="<?php echo $messageId; ?>">
            <input type="hidden" name="to_name" value="">
        <?php else : ?>
            <?php echo $this->sublayout('recipient', $recipient + ['error' => $error, 'messageId' => $messageId]); ?>
        <?php endif; ?>

        <label for="uim-message" class="uim-caption"><?php echo $isReply ? _UDDEIM_REPLY : _UDDEIM_MESSAGE; ?></label>
        <?php if ($textError) : ?>
            <div id="uddeim-empty-message-error" class="alert alert-warning" role="alert"><?php echo $textError; ?></div>
        <?php endif; ?>
        <div class="uim-editor<?php echo $textMarked ? ' uim-marked' : ''; ?>">
            <textarea name="pmessage" id="uim-message" rows="<?php echo $rows; ?>" cols="<?php echo $cols; ?>"
                <?php echo $textError ? 'aria-invalid="true" aria-describedby="uddeim-empty-message-error"' : ''; ?>
                <?php echo $maxLength ? 'oninput="' . $count . '" onkeyup="' . $count . '"' : ''; ?>><?php echo $text; ?></textarea>
            <div class="uim-tools">
                <?php echo $toolbar; ?>
                <input type="submit" name="reply" class="uim-btn uim-primary" value="<?php echo _UDDEIM_SUBMIT; ?>">
            </div>
        </div>

        <div class="uim-options">
            <?php if (!empty($about)) : ?>
                <label><input type="checkbox" name="about" value="<?php echo $about['value']; ?>" checked> <span class="uim-label"><?php echo $about['label']; ?></span></label>
            <?php endif; ?>
            <?php if (!empty($quote)) : ?>
                <div class="uddeim-compose-quote">
                    <label><input type="checkbox" name="quote" value="<?php echo $quote['value']; ?>" checked> <span class="uim-label"><?php echo $quote['label']; ?></span></label>
                    <blockquote class="uddeim-quote"><?php echo nl2br($quote['value']); ?></blockquote>
                </div>
            <?php endif; ?>
            <?php foreach (array_intersect_key($labels, $options) as $name => [$label, $title]) : ?>
                <label<?php echo $title ? ' title="' . $title . '"' : ''; ?>><input type="checkbox" value="1" name="<?php echo $name; ?>"<?php echo $options[$name] ? ' checked' : ''; ?>> <span class="uim-label"><?php echo $label; ?></span></label>
            <?php endforeach; ?>
            <?php if ($maxLength) : ?>
                <label class="uddeim-textcounter"><input readonly type="text" name="characterstyped" size="4" maxlength="4" tabindex="-1" value="<?php echo $maxLength; ?>"> <?php echo _UDDEIM_CHARSLEFT; ?></label>
            <?php endif; ?>
        </div>
        <?php echo $upload; ?>
        <?php if ($password) : ?>
            <?php if (!empty($passwordNote)) : ?>
                <div class="alert alert-warning" role="alert"><?php echo $passwordNote; ?></div>
            <?php endif; ?>
            <details class="uim-password"<?php echo empty($passwordNote) ? '' : ' open'; ?>>
                <summary><span class="uim-i uim-i-lock"></span><?php echo _UDDEIM_PASSWORDBOX; ?></summary>
                <label><input type="password" autocomplete="new-password" name="cryptpass" value=""> <?php echo _UDDEIM_ENCRYPTIONTEXT; ?></label>
            </details>
        <?php endif; ?>
        <?php echo $captcha; ?>
    </form>
</div>
