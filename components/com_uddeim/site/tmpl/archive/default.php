<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The archive: everything around the list. The list itself is in default_list.php.
// Values and what they contain: components/com_uddeim/src/View/MessageListHtmlView.php
// and, for one message, prepareItem() in components/com_uddeim/src/View/Archive/HtmlView.php.
// All values are ready for output, do not escape them again.

defined('_JEXEC') or die;

/** @var \Uddeim\Component\Uddeim\Site\View\Archive\HtmlView $this */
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
            <p><?php if ($this->downloadUrl) : ?><a href="#" onclick="archiveDownload('<?php echo $this->downloadUrl; ?>'); return false;"><?php echo \Joomla\CMS\Language\Text::_('COM_UDDEIM_DOWNLOAD_CHECKED'); ?></a> | <?php endif; ?><?php if ($this->exportUrl) : ?><a href="#" onclick="archiveDownload('<?php echo $this->exportUrl; ?>'); return false;"><?php echo _UDDEIM_EXPORT_NOW; ?></a> | <?php endif; ?><a href="#" onclick="archiveTrash('<?php echo $this->deleteUrl; ?>'); return false;"><?php echo _UDDEIM_TRASHCHECKED; ?></a></p>
        <?php endif; ?>
        <?php foreach ($this->notes as $note) : ?>
            <p><?php echo $note; ?></p>
        <?php endforeach; ?>
        <?php if ($this->limitWarning) : ?>
            <p><span class="uddeim-warning"><?php echo $this->limitWarning; ?></span></p>
        <?php endif; ?>
    </div>
    <?php echo $this->filterBottom; ?>
<?php endif; ?>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
