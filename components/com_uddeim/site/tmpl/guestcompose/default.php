<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The page where a guest (a visitor who is not logged in) writes a message. The form is in default_form.php.
// $this->menu is ready for output, do not escape it again.

defined('_JEXEC') or die;

/** @var \Uddeim\Component\Uddeim\Site\View\GuestCompose\HtmlView $this */
?>
<?php echo $this->menu; ?>
<div id="uddeim-m">
<?php echo $this->loadTemplate('form'); ?>
</div>
<div id="uddeim-bottomborder"></div>
