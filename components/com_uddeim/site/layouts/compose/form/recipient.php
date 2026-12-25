<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Field for the recipient of a new message, part of the form in compose/form.php.
// Keep the id of the field: the scripts for names use it. $contacts contains table rows.

defined('_JEXEC') or die;

/**
 * @var array  $displayData
 * @var string $title        Explanation of the field
 * @var string $value        Name or names of the recipient
 * @var bool   $marked       Mark the field because of an error
 * @var bool   $readonly     The user cannot change the recipient
 * @var string $rejected     Name that caused the error
 * @var string $error        Text of the error
 * @var string $errorStyle   Style of the text of the error, can be empty
 * @var int    $messageId
 * @var string $autocomplete HTML of the suggestions while typing
 * @var bool   $userLink     Show a link to the list of all users
 * @var string $users        HTML of the list of all users
 * @var string $contacts     HTML of the rows with connections and contact lists
 */
extract($displayData);

$style = $marked ? ' style="background-color: #ff0000;"' : '';
$retry = $rejected !== ''
    ? ' data-uddeim-rejected-recipient="' . $rejected . '" data-uddeim-original-recipients="' . $value . '"' : '';
?>
<table width="100%" cellspacing="0" cellpadding="0">
    <tr>
        <td valign="top">
            <span title="<?php echo $title; ?>"><?php echo _UDDEIM_TODP; ?><br />
            <input type="hidden" name="to_id" value="" /><input type="hidden" name="messageid" value="<?php echo $messageId; ?>" />
            <?php if ($readonly) : ?><span data-uddeim-recipient-display<?php echo $style; ?>><?php echo $value; ?></span><?php endif; ?><input type="<?php echo $readonly ? 'hidden' : 'text'; ?>" name="to_name" id="input_to_name" value="<?php echo $value; ?>"<?php echo $readonly ? '' : $style; ?><?php echo $retry; ?> />&nbsp;<?php if ($retry) : ?><span data-uddeim-rejected-name>(<?php echo $rejected; ?>)</span><?php endif; ?></span>
            <?php echo $autocomplete; ?>
        </td>
        <td valign="top" align="right">
            <?php if ($userLink) : ?>
                <br /><a href="#" onclick="document.sendeform.sendeform_showallusers.value='2'; document.sendeform.submit(); return false;"><?php echo _UDDEIM_SHOWUSERS; ?></a>
            <?php endif; ?>
            <?php echo $users; ?>
        </td>
    </tr>
    <?php if ($error) : ?>
        <tr><td colspan="2"><?php echo $errorStyle ? '<span style="' . $errorStyle . '">' . $error . '</span>' : $error; ?></td></tr>
    <?php endif; ?>
    <?php echo $contacts; ?>
</table>
