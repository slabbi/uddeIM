<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the settings of the user: other options.
// Values and what they contain: src/View/Settings/HtmlView.php. They are ready for output, do not escape them again.
// Keep the names of the form and its fields.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Site\View\Settings\HtmlView $this */

$options = [
    'popupcheck'  => [$this->options->showPopup, $this->options->popup, _UDDEIM_OPTIONS_P],
    'publiccheck' => [$this->options->showPublic, $this->options->public, _UDDEIM_OPTIONS_F],
];
?>
<form name="uddeim-popupform" method="post" action="<?php echo $this->link('saveuseremn'); ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
    <div class="uim-box">
        <?php foreach ($options as $name => [$isShown, $value, $label]) : ?>
            <?php if ($isShown) : ?>
                <label class="uim-option"><span><?php echo $label; ?></span><input type="checkbox" class="uim-switch" name="<?php echo $name; ?>" value="1"<?php echo $value === 1 ? ' checked' : ''; ?>></label>
            <?php else : ?>
                <input type="hidden" name="<?php echo $name; ?>" value="<?php echo $value; ?>">
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if ($this->options->showOverview) : ?>
            <input type="hidden" name="overviewcheck" value="0">
            <label class="uim-option"><span><?php echo Text::_('COM_UDDEIM_OVERVIEW_SHOW'); ?></span><input type="checkbox" class="uim-switch" name="overviewcheck" value="1"<?php echo $this->options->overview ? ' checked' : ''; ?>></label>
        <?php endif; ?>
    </div>
    <div class="uim-save"><button type="submit" class="uim-btn uim-primary"><?php echo _UDDEIM_SAVE; ?></button></div>
</form>
