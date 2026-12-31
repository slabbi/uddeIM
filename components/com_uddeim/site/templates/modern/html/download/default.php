<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": asks for the password or a code before the messages are downloaded.
// Values and what they contain: src/View/Download/HtmlView.php.
// All values are ready for output, do not escape them again.
// Keep the names of the fields and buttons.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Site\View\Download\HtmlView $this */
?>
<?php echo $this->menu; ?>
<div id="uddeim-m" class="uim-single">
    <p><a href="<?php echo $this->backUrl; ?>"><span class="uim-i uim-i-back"></span> <?php echo Text::_('COM_UDDEIM_CONFIRM_BACK'); ?></a></p>
    <h3><?php echo Text::_('COM_UDDEIM_DOWNLOAD'); ?></h3>
    <p class="uim-lead"><?php echo Text::sprintf([
        'ready' => 'COM_UDDEIM_CONFIRM_READY', 'code' => 'COM_UDDEIM_CONFIRM_CODE_EXP', 'send' => 'COM_UDDEIM_CONFIRM_SEND_EXP', 'password' => 'COM_UDDEIM_CONFIRM_EXP',
    ][$this->step], $this->email); ?></p>
    <?php if ($this->error !== '') : ?>
        <p class="uddeim-warning" role="alert"><?php echo $this->error; ?></p>
    <?php endif; ?>
    <form class="uim-form" name="uddeim-confirmform" method="post" action="<?php echo $this->formAction; ?>">
        <?php echo HTMLHelper::_('form.token'); ?>
        <?php foreach ($this->fields as [$name, $value]) : ?>
            <input type="hidden" name="<?php echo $name; ?>" value="<?php echo $value; ?>">
        <?php endforeach; ?>
        <?php if ($this->step === 'ready') : ?>
            <button type="submit" class="uim-btn uim-primary"><span class="uim-i uim-i-download"></span><?php echo Text::_('COM_UDDEIM_DOWNLOAD_BUTTON'); ?></button>
        <?php elseif ($this->step === 'code') : ?>
            <label class="uim-caption" for="uddeim-code"><?php echo Text::_('COM_UDDEIM_CONFIRM_CODE'); ?></label>
            <input type="text" class="form-control" id="uddeim-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" autofocus>
            <div class="uim-save">
                <button type="submit" class="uim-btn uim-primary" name="confirm" value="code"><?php echo Text::_('COM_UDDEIM_CONFIRM_NEXT'); ?></button>
                <button type="submit" class="uim-btn" name="confirm" value="<?php echo $this->allowsPassword ? 'ask' : 'send'; ?>"><?php echo Text::_($this->allowsPassword ? 'COM_UDDEIM_CONFIRM_USE_PASSWORD' : 'COM_UDDEIM_CONFIRM_SEND_AGAIN'); ?></button>
            </div>
        <?php elseif ($this->step === 'send') : ?>
            <button type="submit" class="uim-btn uim-primary" name="confirm" value="send"><?php echo Text::_('COM_UDDEIM_CONFIRM_SEND'); ?></button>
        <?php else : ?>
            <label class="uim-caption" for="uddeim-password"><?php echo Text::_('JGLOBAL_PASSWORD'); ?></label>
            <input type="password" class="form-control" id="uddeim-password" name="accountpass" autocomplete="current-password" autofocus>
            <div class="uim-save">
                <button type="submit" class="uim-btn uim-primary" name="confirm" value="password"><?php echo Text::_('COM_UDDEIM_CONFIRM_NEXT'); ?></button>
                <?php if ($this->email !== '') : ?>
                    <button type="submit" class="uim-btn" name="confirm" value="send"><?php echo Text::_('COM_UDDEIM_CONFIRM_SEND'); ?></button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </form>
</div>
<div id="uddeim-bottomborder"><?php echo $this->footer; ?></div>
