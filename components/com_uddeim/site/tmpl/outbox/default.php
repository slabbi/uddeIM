<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The outbox: everything around the list. The list itself is in default_list.php.
// Values and what they contain: components/com_uddeim/src/View/MessageListHtmlView.php
// and, for one message, prepareItem() in components/com_uddeim/src/View/Outbox/HtmlView.php.
// All values are ready for output, do not escape them again.

defined('_JEXEC') or die;

/** @var \Uddeim\Component\Uddeim\Site\View\Outbox\HtmlView $this */
?>
<?php echo $this->menu; ?>
<div id="uddeim-m">
<?php echo $this->filterTop; ?>
<?php echo $this->searchBar; ?>
<?php if (!$this->items) : ?>
    <?php echo $this->emptyMessage; ?>
<?php else : ?>
    <?php echo $this->loadTemplate('list'); ?>
    <?php if ($this->pagination) : ?>
        <div id="uddeim-pagenav"><?php echo $this->pagination; ?><a class="btn" href="<?php echo $this->showAllUrl; ?>"><?php echo _UDDEIM_SHOWALL; ?></a></div>
    <?php endif; ?>
    <div id="uddeim-bottomlines">
        <?php if (!$this->config->bottomlineicons) : ?>
            <p><a href="#" onclick="outboxDelete('<?php echo $this->deleteUrl; ?>'); return false;"><?php echo _UDDEIM_TRASHCHECKED; ?></a></p>
        <?php endif; ?>
        <?php foreach ($this->notes as $note) : ?>
            <p><?php echo $note; ?></p>
        <?php endforeach; ?>
    </div>
    <?php echo $this->filterBottom; ?>
<?php endif; ?>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
