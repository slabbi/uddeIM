<?php
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var string $inboxUrl */
/** @var int $unread */
?>
<a class="mod-uddeimmodern" href="<?php echo htmlspecialchars($inboxUrl, ENT_QUOTES, 'UTF-8', false); ?>">
    <?php echo Text::_('MOD_UDDEIMMODERN_INBOX'); ?>
    <span class="badge bg-secondary" aria-hidden="true"><?php echo $unread; ?></span>
    <span class="visually-hidden"><?php echo Text::sprintf('MOD_UDDEIMMODERN_UNREAD', $unread); ?></span>
</a>
