<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the page after a guest has sent a message.
// $this->menu is ready for output, do not escape it again.

defined('_JEXEC') or die;

/** @var \Uddeim\Component\Uddeim\Site\View\GuestSent\HtmlView $this */
?>
<?php echo $this->menu; ?>
<div id="uddeim-m">
    <div class="uim-sent">
        <span class="uim-done"><span class="uim-i uim-i-check"></span></span>
        <h3 role="status"><?php echo rtrim(_UDDEIM_PUBLICSENT, '.'); ?></h3>
        <a class="uim-btn" href="<?php echo $this->link('publicnew'); ?>"><span class="uim-i uim-i-pen"></span><?php echo _UDDEIM_COMPOSE; ?></a>
    </div>
</div>
<div id="uddeim-bottomborder"></div>
