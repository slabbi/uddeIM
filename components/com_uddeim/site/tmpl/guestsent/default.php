<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The page after a guest has sent a message.
// $this->menu is ready for output, do not escape it again.

defined('_JEXEC') or die;

/** @var \Uddeim\Component\Uddeim\Site\View\GuestSent\HtmlView $this */
?>
<?php echo $this->menu; ?>
<div id="uddeim-m">
<div id="uddeim-bottomlines"><p><b><?php echo _UDDEIM_PUBLICSENT; ?></b></p></div>
</div>
<div id="uddeim-bottomborder"></div>
