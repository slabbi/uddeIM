<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Emn\HtmlView $this */
HTMLHelper::_('behavior.formvalidator');
HTMLHelper::_('behavior.keepalive');

$e = static fn ($text): string => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
?>
<form action="<?php echo Route::_(ReturnUrl::keep('index.php?option=com_uddeim&layout=edit&id=' . (int) $this->item->id)); ?>" method="post" name="adminForm" id="adminForm" class="form-validate">
    <h2 class="h3 mb-3"><?php echo $e($this->owner->name); ?> (<?php echo $e($this->owner->username); ?>)</h2>

    <div class="main-card p-3 p-md-4">
    <fieldset class="options-form">
        <legend><?php echo Text::_('COM_UDDEIM_AUTORESPONDER'); ?></legend>
        <p><?php echo Text::_('COM_UDDEIM_AUTORESPONDER_EXP'); ?></p>
        <?php echo $this->form->renderFieldset('autoresponder'); ?>
    </fieldset>

    <fieldset class="options-form">
        <legend><?php echo Text::_('COM_UDDEIM_AUTOFORWARD'); ?></legend>
        <p><?php echo Text::_('COM_UDDEIM_AUTOFORWARD_EXP'); ?></p>
        <?php echo $this->form->renderFieldset('autoforward'); ?>
    </fieldset>
    </div>

    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
