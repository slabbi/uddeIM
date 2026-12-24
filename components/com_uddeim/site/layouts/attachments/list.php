<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Attachments below a message. A site template can override this layout
// (System > Site Templates > Create Overrides > Layouts > com_uddeim).

defined('_JEXEC') or die;

/**
 * @var array  $displayData
 * @var array  $files     One entry per attachment: name, size (text), link (address or ''), deleted (bool)
 * @var string $icon      Address of the download icon
 * @var string $download  Text of the download icon
 * @var string $deleted   Text for a file that no longer exists
 */
extract($displayData);

$e = static fn ($text): string => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
// Addresses from uddeIMsefRelToAbs() are escaped already.
$url = static fn ($link): string => htmlspecialchars((string) $link, ENT_QUOTES, 'UTF-8', false);
?>
<div class="uddeim-messageattachments">
    <ul class="uddeim-attachmentlist">
        <?php foreach ($files as $file) : ?>
            <li class="uddeim-attachmentitem<?php echo $file['deleted'] ? ' uddeim-attachmentdeleted' : ''; ?>">
                <?php if ($file['link'] !== '') : ?>
                    <a href="<?php echo $url($file['link']); ?>"><img src="<?php echo $url($icon); ?>" alt="<?php echo $e($download); ?>" title="<?php echo $e($download); ?>"></a>
                    <a href="<?php echo $url($file['link']); ?>"><?php echo $e($file['name']); ?></a>
                <?php else : ?>
                    <img src="<?php echo $url($icon); ?>" alt="<?php echo $e($download); ?>" title="<?php echo $e($download); ?>">
                    <span><?php echo $e($file['name']); ?></span>
                <?php endif; ?>
                <span class="uddeim-attachmentsize">(<?php echo $e($file['size']); ?>)</span>
                <?php if ($file['deleted']) : ?>
                    <span class="uddeim-attachmentnote"><?php echo $e($deleted); ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
