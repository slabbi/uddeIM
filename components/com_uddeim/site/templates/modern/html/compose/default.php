<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the page to write a message beside the inbox. The form is in layouts/compose/form.php of this style.
// Values and what they contain: src/View/Compose/HtmlView.php. They are ready for output, do not escape them again.

defined('_JEXEC') or die;

/** @var \Uddeim\Component\Uddeim\Site\View\Compose\HtmlView $this */

$page = $this->config->enablepostbox ? 'postbox' : 'inbox';
$list = $this->getList($page);
?>
<?php echo $this->menu; ?>
<div id="uddeim-m" class="uim-panes uim-reading">
    <div class="uim-list"><?php echo $list ? uddeIMrenderLayout('mailbox.list', ['view' => $list, 'current' => 0], $this->config) : ''; ?></div>
    <div class="uim-main">
        <a class="uim-back" href="<?php echo $this->linkList($page); ?>"><span class="uim-i uim-i-back"></span><?php echo $page === 'postbox' ? _UDDEIM_POSTBOX : _UDDEIM_INBOX; ?></a>
        <h3><?php echo _UDDEIM_COMPOSE; ?></h3>
        <?php if ($this->notice) : ?>
            <p class="uim-note"><?php echo $this->notice; ?></p>
        <?php endif; ?>
        <?php if ($this->limitWarning) : ?>
            <p class="uddeim-warning"><?php echo $this->limitWarning; ?></p>
        <?php endif; ?>
        <?php echo $this->form; ?>
        <?php if ($this->systemUrl) : ?>
            <p class="uim-note"><a href="<?php echo $this->systemUrl; ?>"><?php echo trim(_UDDEIM_WRITE_SYSM_GM, '[]'); ?></a></p>
        <?php endif; ?>
    </div>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
