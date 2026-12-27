<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": field for the recipient of a new message, part of the form in compose/form.php.
// The values are described in layouts/compose/form/recipient.php. Keep the id of the field: the scripts for names use it.

defined('_JEXEC') or die;

extract($displayData);

$retry = $rejected !== ''
    ? ' data-uddeim-rejected-recipient="' . $rejected . '" data-uddeim-original-recipients="' . $value . '"' : '';
?>
<div class="uim-recipient">
    <input type="hidden" name="to_id" value=""><input type="hidden" name="messageid" value="<?php echo $messageId; ?>">
    <div class="uim-caption">
        <label for="input_to_name" title="<?php echo $title; ?>"><?php echo rtrim(_UDDEIM_TODP, ': '); ?></label>
        <?php if ($userLink) : ?>
            <a href="#" onclick="document.sendeform.sendeform_showallusers.value='2'; document.sendeform.submit(); return false;"><?php echo _UDDEIM_SHOWUSERS; ?></a>
        <?php endif; ?>
    </div>
    <div class="uim-field">
        <?php if ($readonly) : ?><span data-uddeim-recipient-display class="uim-readonly<?php echo $marked ? ' uim-marked' : ''; ?>"<?php echo $marked ? ' aria-invalid="true"' : ''; ?>><?php echo $value; ?></span><?php endif; ?>
        <input type="<?php echo $readonly ? 'hidden' : 'text'; ?>" name="to_name" id="input_to_name" value="<?php echo $value; ?>"<?php echo $marked && !$readonly ? ' class="uim-marked" aria-invalid="true"' : ''; ?><?php echo $retry; ?>>
        <?php if ($retry && $rejected !== $value) : ?><span data-uddeim-rejected-name>(<?php echo $rejected; ?>)</span><?php endif; ?>
        <?php echo $autocomplete; ?>
    </div>
    <?php if ($error) : ?>
        <div class="alert alert-warning" role="alert"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php echo $users; ?>
    <?php if ($contacts) : ?>
        <table class="uim-contacts"><?php echo $contacts; ?></table>
    <?php endif; ?>
</div>
