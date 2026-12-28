<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var string $inboxUrl */
/** @var int $unread */
/** @var object $config */

// A uddeIM style can have its own HTML for this module, as "modern" does.
$html = uddeIMrenderModule('inbox', [
    'url'    => htmlspecialchars($inboxUrl, ENT_QUOTES, 'UTF-8', false),
    'label'  => Text::_('MOD_UDDEIMMODERN_INBOX'),
    'unread' => $unread,
], $config);

if ($html !== null) {
    echo $html;

    return;
}
?>
<a class="mod-uddeimmodern" href="<?php echo htmlspecialchars($inboxUrl, ENT_QUOTES, 'UTF-8', false); ?>">
    <?php echo Text::_('MOD_UDDEIMMODERN_INBOX'); ?>
    <span class="badge bg-secondary" aria-hidden="true"><?php echo $unread; ?></span>
    <span class="visually-hidden"><?php echo Text::sprintf('MOD_UDDEIMMODERN_UNREAD', $unread); ?></span>
</a>
