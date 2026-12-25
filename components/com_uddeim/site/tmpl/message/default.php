<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// One message: everything around the message itself, which is in default_message.php.
// Values and what they contain: components/com_uddeim/src/View/Message/HtmlView.php.
// All values are ready for output, do not escape them again.

defined('_JEXEC') or die;

/** @var \Uddeim\Component\Uddeim\Site\View\Message\HtmlView $this */
?>
<?php echo $this->menu; ?>
<div id="uddeim-m">
<?php if ($this->item) : ?>
    <?php echo $this->loadTemplate('message'); ?>
<?php endif; ?>
<?php if ($this->limitWarning) : ?>
    <div id="uddeim-bottomlines"><span class="uddeim-warning"><?php echo $this->limitWarning; ?></span></div>
<?php endif; ?>
<?php echo $this->form; ?>
<?php if ($this->noReply) : ?>
    <div id="uddeim-bottomlines"><?php echo $this->noReply; ?></div>
<?php endif; ?>
<?php if ($this->recallUrl) : ?>
    <div id="uddeim-bottomlines"><a href="<?php echo $this->recallUrl; ?>"><?php echo _UDDEIM_RECALLTHISMESSAGE; ?></a></div>
<?php endif; ?>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
