<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the messages of one conversation beside the list of conversations. The messages are in default_list.php.
// Values and what they contain: src/View/MessageListHtmlView.php. They are ready for output, do not escape them again.

defined('_JEXEC') or die;

/** @var \Uddeim\Component\Uddeim\Site\View\Conversation\HtmlView $this */

$list = $this->getList('postbox');
?>
<?php echo $this->menu; ?>
<div id="uddeim-m" class="uim-panes uim-reading<?php echo $this->isWideList() ? ' uim-wide' : ''; ?>">
    <div class="uim-list"><?php echo $list ? uddeIMrenderLayout('mailbox.list', ['view' => $list, 'current' => (int) $this->partnerId], $this->config) : ''; ?></div>
    <div class="uim-main">
        <a class="uim-back" href="<?php echo $this->linkList('postbox'); ?>"><span class="uim-i uim-i-back"></span><?php echo _UDDEIM_POSTBOX; ?></a>
        <?php if (!$this->items) : ?>
            <?php echo $this->searchBar; ?>
            <div class="uim-empty"><span class="uim-i uim-i-inbox"></span><?php echo $this->emptyMessage; ?></div>
        <?php else : ?>
            <?php // a deleted user has no profile
            $partner = (object) ['userId' => $this->partnerId && uddeIMgetNameFromID($this->partnerId, $this->config) ? (int) $this->partnerId : 0, 'name' => $this->partnerName]; ?>
            <div class="uim-from">
                <?php echo uddeIMrenderLayout('mailbox.avatar', ['item' => $partner, 'config' => $this->config], $this->config); ?>
                <h3><?php echo $this->config->showcblink && $partner->userId ? uddeIMgetLinkOnly($this->partnerId, $this->partnerName, $this->config) : $this->partnerName; ?></h3>
                <?php if ($this->blockUrl) : ?>
                    <a class="uim-iconbtn" href="<?php echo $this->blockUrl; ?>" title="<?php echo _UDDEIM_BLOCKNOW; ?>" aria-label="<?php echo _UDDEIM_BLOCKNOW; ?>"><span class="uim-i uim-i-block"></span></a>
                <?php endif; ?>
            </div>
            <?php echo $this->searchBar; ?>
            <?php echo $this->loadTemplate('list'); ?>
            <?php if ($this->pagination) : ?>
                <div id="uddeim-pagenav"><?php echo $this->pagination; ?><a class="uim-chip" href="<?php echo $this->showAllUrl; ?>"><?php echo _UDDEIM_SHOWALL; ?></a></div>
            <?php endif; ?>
            <?php foreach ($this->notes as $note) : ?>
                <p class="uim-note"><?php echo $note; ?></p>
            <?php endforeach; ?>
            <?php if ($this->limitWarning) : ?>
                <p class="uddeim-warning"><?php echo $this->limitWarning; ?></p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
