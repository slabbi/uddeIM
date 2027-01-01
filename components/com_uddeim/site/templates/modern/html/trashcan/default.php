<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the page trashcan. The list itself is in layouts/mailbox/list.php of this style.

defined('_JEXEC') or die;

/** @var \Uddeim\Component\Uddeim\Site\View\Trashcan\HtmlView $this */
?>
<?php echo $this->menu; ?>
<div id="uddeim-m" class="uim-single uim-trash<?php echo $this->isWideList() ? ' uim-wide' : ''; ?>">
    <?php echo uddeIMrenderLayout('mailbox.list', ['view' => $this, 'current' => 0], $this->config); ?>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
