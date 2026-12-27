<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the contact lists. The list itself is in layouts/mailbox/contactlists.php of this style.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Site\View\UserLists\HtmlView $this */
?>
<?php echo $this->menu; ?>
<div id="uddeim-m" class="uim-panes">
    <div class="uim-list"><?php echo uddeIMrenderLayout('mailbox.contactlists', ['view' => $this, 'current' => 0], $this->config); ?></div>
    <div class="uim-main">
        <?php if ($this->enabled) : ?>
            <div class="uim-empty"><span class="uim-i uim-i-people"></span><p><?php echo Text::_('COM_UDDEIM_MODERN_SELECT_LIST'); ?></p></div>
        <?php endif; ?>
    </div>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
