<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Field to add attachments to a message. A site template can override this
// layout (System > Site Templates > Create Overrides > Layouts > com_uddeim).
// Keep the name "uddeimfile[]": the server reads the files from it.

defined('_JEXEC') or die;

/**
 * @var array  $displayData
 * @var string $label    Text above the field, with the maximum size
 * @var int    $max      Number of files allowed
 * @var int    $maxSize  Maximum size of one file in bytes
 * @var string $accept   Allowed file types for the browser (".jpg,.pdf"), '' for any
 * @var string $uploader 'filepond' for the drop area with previews, '' for the normal field.
 *                       Without JavaScript the normal field is used anyway.
 */
$uploader = '';
extract($displayData);
?>
<div class="uddeim-attachmentbox">
    <label for="uddeim-attachments"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></label>
    <input class="uddeim-attachment form-control" type="file" id="uddeim-attachments" name="uddeimfile[]"
        <?php echo $max > 1 ? 'multiple' : ''; ?>
        <?php echo $accept !== '' ? 'accept="' . htmlspecialchars($accept, ENT_QUOTES, 'UTF-8') . '"' : ''; ?>
        data-max-files="<?php echo (int) $max; ?>" data-max-size="<?php echo (int) $maxSize; ?>"
        <?php echo $uploader === 'filepond' ? 'data-uploader="filepond"' : ''; ?>>
</div>
