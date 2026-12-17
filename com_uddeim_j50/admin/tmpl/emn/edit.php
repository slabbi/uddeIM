<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Emn\HtmlView $this */
HTMLHelper::_('behavior.formvalidator');
HTMLHelper::_('behavior.keepalive');

$e = static fn ($text): string => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
?>
<form action="<?php echo Route::_('index.php?option=com_uddeim&layout=edit&id=' . (int) $this->item->id); ?>" method="post" name="adminForm" id="adminForm" class="form-validate">
    <h3><?php echo $e($this->owner->name); ?> (<?php echo $e($this->owner->username); ?>)</h3>

    <fieldset class="options-form">
        <legend><?php echo _UDDEIM_AUTORESPONDER; ?></legend>
        <p><?php echo _UDDEIM_AUTORESPONDER_EXP; ?></p>
        <?php echo $this->form->renderFieldset('autoresponder'); ?>
    </fieldset>

    <fieldset class="options-form">
        <legend><?php echo _UDDEIM_AUTOFORWARD; ?></legend>
        <p><?php echo _UDDEIM_AUTOFORWARD_EXP; ?></p>
        <?php echo $this->form->renderFieldset('autoforward'); ?>
    </fieldset>

    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
