<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the page postbox. The list itself is in layouts/mailbox/list.php of this style.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Site\View\Postbox\HtmlView $this */
?>
<?php echo $this->menu; ?>
<div id="uddeim-m" class="uim-panes<?php echo $this->isWideList() ? ' uim-wide' : ''; ?>">
    <div class="uim-list"><?php echo uddeIMrenderLayout('mailbox.list', ['view' => $this, 'current' => 0], $this->config); ?></div>
    <div class="uim-main">
        <?php if ($this->items) : ?>
            <div class="uim-empty"><span class="uim-i uim-i-inbox"></span><p><?php echo Text::_('COM_UDDEIM_MODERN_SELECT_MESSAGE'); ?></p></div>
        <?php endif; ?>
    </div>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
