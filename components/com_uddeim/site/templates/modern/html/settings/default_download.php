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
    <?php if ($this->download->years) : ?>
        <p class="uim-caption"><label for="uddeim-downloadyear"><?php echo Text::_('COM_UDDEIM_DOWNLOAD_YEAR'); ?></label></p>
        <select name="year" id="uddeim-downloadyear" aria-describedby="uddeim-downloadyear-hint">
            <option value="0"><?php echo Text::_('COM_UDDEIM_DOWNLOAD_YEARS'); ?></option>
            <?php foreach ($this->download->years as $year) : ?>
                <option value="<?php echo $year; ?>"><?php echo $year; ?></option>
            <?php endforeach; ?>
        </select>
        <p class="uim-hint" id="uddeim-downloadyear-hint"><span><?php echo Text::_('COM_UDDEIM_DOWNLOAD_YEAR_EXP'); ?></span></p>
    <?php endif; ?>
    <div class="uim-save"><button type="submit" class="uim-btn uim-primary"><?php echo Text::_('COM_UDDEIM_DOWNLOAD_BUTTON'); ?></button></div>
</form>
<p class="uim-hint"><span class="uim-i uim-i-lock"></span><span><?php echo Text::_('COM_UDDEIM_DOWNLOAD_NOTE'); ?></span></p>
