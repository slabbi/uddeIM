<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the settings of the user: download of the messages.
// Values and what they contain: src/View/Settings/HtmlView.php. They are ready for output, do not escape them again.
// Keep the names of the form and its fields.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Site\View\Settings\HtmlView $this */
?>
<form name="uddeim-downloadform" method="post" action="<?php echo $this->link('download'); ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
    <?php foreach ([
        'box'  => ['COM_UDDEIM_DOWNLOAD_WHICH', $this->download->boxes],
        'type' => ['COM_UDDEIM_DOWNLOAD_TYPE', $this->download->formats],
    ] as $name => [$title, $choices]) : ?>
        <p class="uim-caption"><?php echo Text::_($title); ?></p>
        <div class="uim-box" role="radiogroup" aria-label="<?php echo Text::_($title); ?>">
            <?php foreach ($choices as $value => $label) : ?>
                <label class="uim-option"><input type="radio" name="<?php echo $name; ?>" value="<?php echo $value; ?>"<?php echo $value === array_key_first($choices) ? ' checked' : ''; ?>><span><?php echo $label; ?></span></label>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
    <p class="uim-caption"><?php echo Text::_('COM_UDDEIM_DOWNLOAD_PERIOD'); ?></p>
    <div class="uim-period" role="group" aria-label="<?php echo Text::_('COM_UDDEIM_DOWNLOAD_PERIOD'); ?>" aria-describedby="uddeim-period-hint">
        <label><?php echo Text::_('COM_UDDEIM_DOWNLOAD_SINCE'); ?><input type="date" name="since"></label>
        <label><?php echo Text::_('COM_UDDEIM_DOWNLOAD_UNTIL'); ?><input type="date" name="until"></label>
    </div>
    <p class="uim-hint" id="uddeim-period-hint"><span><?php echo Text::_('COM_UDDEIM_DOWNLOAD_PERIOD_EXP'); ?></span></p>
    <div class="uim-save"><button type="submit" class="uim-btn uim-primary"><?php echo Text::_('COM_UDDEIM_DOWNLOAD_BUTTON'); ?></button></div>
</form>
<p class="uim-hint"><span class="uim-i uim-i-lock"></span><span><?php echo Text::_('COM_UDDEIM_DOWNLOAD_NOTE'); ?></span></p>
