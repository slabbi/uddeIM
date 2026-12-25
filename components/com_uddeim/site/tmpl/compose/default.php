<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The page to write a message. The form itself is in layouts/compose/form.php.
// Values and what they contain: components/com_uddeim/src/View/Compose/HtmlView.php.
// All values are ready for output, do not escape them again.

defined('_JEXEC') or die;

/** @var \Uddeim\Component\Uddeim\Site\View\Compose\HtmlView $this */
?>
<?php echo $this->menu; ?>
<div id="uddeim-m">
<?php if ($this->notice) : ?>
    <div id="uddeim-toplines"><p><?php echo $this->notice; ?></p></div>
<?php endif; ?>
<?php if ($this->limitWarning) : ?>
    <div id="uddeim-bottomlines"><span class="uddeim-warning"><?php echo $this->limitWarning; ?></span></div>
<?php endif; ?>
<?php echo $this->form; ?>
<?php if ($this->systemUrl) : ?>
    <div id="uddeim-bottomlines"><p><a class="btn btn-sm btn-info" href="<?php echo $this->systemUrl; ?>"><?php echo _UDDEIM_WRITE_SYSM_GM; ?></a></p></div>
<?php endif; ?>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
