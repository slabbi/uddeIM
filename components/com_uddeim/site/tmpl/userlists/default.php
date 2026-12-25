<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The contact lists: everything around the table. The table itself is in default_list.php.
// Values and what they contain: components/com_uddeim/src/View/UserLists/HtmlView.php.
// All values are ready for output, do not escape them again.

defined('_JEXEC') or die;

/** @var \Uddeim\Component\Uddeim\Site\View\UserLists\HtmlView $this */
?>
<?php echo $this->menu; ?>
<div id="uddeim-m">
<?php if (!$this->enabled) : ?>
    <div id="uddeim-overview"><p><b><?php echo _UDDEIM_LISTSNOTENABLED; ?></b></p></div>
<?php else : ?>
    <?php echo $this->loadTemplate('list'); ?>
    <?php if ($this->pagination) : ?>
        <div id="uddeim-pagenav"><?php echo $this->pagination; ?><br /><a class="btn btn-sm btn-info" href="<?php echo $this->showAllUrl; ?>"><?php echo _UDDEIM_SHOWALL; ?></a></div>
    <?php endif; ?>
    <div id="uddeim-bottomlines">
        <?php if (!$this->config->bottomlineicons) : ?>
            <p><a href="#" onclick="listsDelete('<?php echo $this->deleteUrl; ?>'); return false;"><?php echo _UDDEIM_TRASHCHECKED; ?></a></p>
            <p><a href="<?php echo $this->newUrl; ?>"><?php echo _UDDEIM_LISTSNEW; ?></a></p>
        <?php endif; ?>
    </div>
<?php endif; ?>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
