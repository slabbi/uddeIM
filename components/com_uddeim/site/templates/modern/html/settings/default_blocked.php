<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the settings of the user: blocked users.
// Values and what they contain: src/View/Settings/HtmlView.php. They are ready for output, do not escape them again.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Site\View\Settings\HtmlView $this */

$label = Text::_('COM_UDDEIM_MODERN_UNBLOCK');
?>
<?php if ($this->blocked->users) : ?>
    <ul class="uim-box">
        <?php foreach ($this->blocked->users as $user) : ?>
            <li class="uim-person">
                <?php echo uddeIMrenderLayout('mailbox.avatar', ['item' => (object) ['userId' => $user->id, 'name' => $user->displayName], 'config' => $this->config], $this->config); ?>
                <span class="uim-words"><?php echo $user->name; ?></span>
                <a class="uim-btn" href="<?php echo $user->url; ?>" aria-label="<?php echo $label . ': ' . $user->displayName; ?>"><?php echo $label; ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
    <p class="uim-note"><?php echo $this->blocked->alert ? _UDDEIM_BLOCKALERT_EXP_ON : _UDDEIM_BLOCKALERT_EXP_OFF; ?></p>
<?php endif; ?>
<p class="uim-hint"><span class="uim-i uim-i-info"></span><span><?php echo _UDDEIM_BLOCKSYSTEM_EXP; ?></span></p>
