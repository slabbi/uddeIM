<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": one message beside the list it is in. The message itself is in default_message.php.
// Values and what they contain: src/View/Message/HtmlView.php. They are ready for output, do not escape them again.

defined('_JEXEC') or die;

/** @var \Uddeim\Component\Uddeim\Site\View\Message\HtmlView $this */

$page = $this->config->enablepostbox && $this->box !== 'archive' ? 'postbox' : $this->box;
$back = ['postbox' => _UDDEIM_POSTBOX, 'inbox' => _UDDEIM_INBOX, 'outbox' => _UDDEIM_OUTBOX, 'archive' => _UDDEIM_ARCHIVE][$page];
$list = $this->getList($page);
// The list of conversations marks the other user.
$open = $this->item ? ($page === 'postbox' ? $this->item->userId : $this->item->id) : 0;
?>
<?php echo $this->menu; ?>
<div id="uddeim-m" class="uim-panes uim-reading<?php echo $this->isWideList() ? ' uim-wide' : ''; ?>">
    <div class="uim-list"><?php echo $list ? uddeIMrenderLayout('mailbox.list', ['view' => $list, 'current' => $open], $this->config) : ''; ?></div>
    <div class="uim-main">
        <a class="uim-back" href="<?php echo $this->linkList($page); ?>"><span class="uim-i uim-i-back"></span><?php echo $back; ?></a>
        <?php if ($this->item) : ?>
            <?php echo $this->loadTemplate('message'); ?>
        <?php endif; ?>
        <?php if ($this->limitWarning) : ?>
            <p class="uddeim-warning"><?php echo $this->limitWarning; ?></p>
        <?php endif; ?>
        <?php echo $this->form; ?>
        <?php if ($this->noReply) : ?>
            <p class="uim-note"><?php echo $this->noReply; ?></p>
        <?php endif; ?>
    </div>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
