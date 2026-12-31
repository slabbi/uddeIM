<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Asks for the password or a code before the messages are downloaded.
// Values and what they contain: components/com_uddeim/src/View/Download/HtmlView.php.
// All values are ready for output, do not escape them again.
// Keep the names of the fields and buttons.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Site\View\Download\HtmlView $this */
?>
<?php echo $this->menu; ?>
<div id="uddeim-m">
    <div class="uddeim-set-block">
        <h4><?php echo Text::_('COM_UDDEIM_DOWNLOAD'); ?></h4>
        <?php if ($this->error !== '') : ?>
            <p class="uddeim-warning" role="alert"><?php echo $this->error; ?></p>
        <?php endif; ?>
        <form name="uddeim-confirmform" method="post" action="<?php echo $this->formAction; ?>">
            <?php echo HTMLHelper::_('form.token'); ?>
            <?php foreach ($this->fields as [$name, $value]) : ?>
                <input type="hidden" name="<?php echo $name; ?>" value="<?php echo $value; ?>" />
            <?php endforeach; ?>
            <?php if ($this->step === 'ready') : ?>
                <p><?php echo Text::_('COM_UDDEIM_CONFIRM_READY'); ?></p>
                <input type="submit" class="button" value="<?php echo Text::_('COM_UDDEIM_DOWNLOAD_BUTTON'); ?>" />
            <?php elseif ($this->step === 'code') : ?>
                <p><?php echo Text::sprintf('COM_UDDEIM_CONFIRM_CODE_EXP', $this->email); ?></p>
                <p><label for="uddeim-code"><?php echo Text::_('COM_UDDEIM_CONFIRM_CODE'); ?></label> <input type="text" id="uddeim-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" /></p>
                <button type="submit" class="button" name="confirm" value="code"><?php echo Text::_('COM_UDDEIM_CONFIRM_NEXT'); ?></button>
                <button type="submit" class="button" name="confirm" value="<?php echo $this->allowsPassword ? 'ask' : 'send'; ?>"><?php echo Text::_($this->allowsPassword ? 'COM_UDDEIM_CONFIRM_USE_PASSWORD' : 'COM_UDDEIM_CONFIRM_SEND_AGAIN'); ?></button>
            <?php elseif ($this->step === 'send') : ?>
                <p><?php echo Text::sprintf('COM_UDDEIM_CONFIRM_SEND_EXP', $this->email); ?></p>
                <button type="submit" class="button" name="confirm" value="send"><?php echo Text::_('COM_UDDEIM_CONFIRM_SEND'); ?></button>
            <?php else : ?>
                <p><?php echo Text::_('COM_UDDEIM_CONFIRM_EXP'); ?></p>
                <p><label for="uddeim-password"><?php echo Text::_('JGLOBAL_PASSWORD'); ?></label> <input type="password" id="uddeim-password" name="accountpass" autocomplete="current-password" /></p>
                <button type="submit" class="button" name="confirm" value="password"><?php echo Text::_('COM_UDDEIM_CONFIRM_NEXT'); ?></button>
                <?php if ($this->email !== '') : ?>
                    <button type="submit" class="button" name="confirm" value="send"><?php echo Text::_('COM_UDDEIM_CONFIRM_SEND'); ?></button>
                <?php endif; ?>
            <?php endif; ?>
        </form>
        <p><a href="<?php echo $this->backUrl; ?>"><?php echo Text::_('COM_UDDEIM_CONFIRM_BACK'); ?></a></p>
    </div>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
