<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// A short text for the visitor instead of a page, for example when a message does not exist. A site template
// can override this layout (System > Site Templates > Create Overrides > Layouts > com_uddeim > notice).

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * @var array  $displayData
 * @var string $text     HTML from the language files, do not escape it
 * @var string $type     Bootstrap colour of the text: info or warning
 * @var string $url      Address of the link below the text, ready for output, can be missing
 * @var string $link     Text of the link
 * @var string $message  Message the user was sending, can be missing
 * @var string $details  Technical details, only for administrators, can be missing
 */
$message = $displayData['message'] ?? '';
$details = $displayData['details'] ?? '';
?>
<div class="uddeim-notice">
    <div class="alert alert-<?php echo $displayData['type']; ?>" role="<?php echo $displayData['type'] === 'info' ? 'status' : 'alert'; ?>">
        <?php echo $displayData['text']; ?>
        <?php if ($details !== '') : ?>
            <p><small><?php echo Text::_('COM_UDDEIM_ERROR_DETAILS'); ?> <?php echo htmlspecialchars($details, ENT_QUOTES, 'UTF-8'); ?></small></p>
        <?php endif; ?>
    </div>
    <?php if ($message !== '') : ?>
        <p><label for="uddeim-notice-message"><?php echo Text::_('COM_UDDEIM_ERROR_MESSAGE'); ?></label></p>
        <textarea id="uddeim-notice-message" class="form-control" rows="8" readonly><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></textarea>
    <?php endif; ?>
    <?php if (!empty($displayData['url'])) : ?>
        <p><a class="btn btn-primary" href="<?php echo $displayData['url']; ?>"><?php echo $displayData['link']; ?></a></p>
    <?php endif; ?>
</div>
