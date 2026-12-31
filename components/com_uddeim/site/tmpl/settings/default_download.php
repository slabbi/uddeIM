<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The settings of the user: download of the messages.
// Values and what they contain: components/com_uddeim/src/View/Settings/HtmlView.php.
// All values are ready for output, do not escape them again.
// Keep the names of the form and its fields.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Site\View\Settings\HtmlView $this */
?>
<h4><?php echo Text::_('COM_UDDEIM_DOWNLOAD'); ?></h4>
<p><?php echo Text::_('COM_UDDEIM_DOWNLOAD_EXP') . ' ' . Text::_('COM_UDDEIM_DOWNLOAD_NOTE'); ?></p>
<form name="uddeim-downloadform" method="post" action="<?php echo $this->link('download'); ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
    <?php foreach ([
        'box'  => ['COM_UDDEIM_DOWNLOAD_WHICH', $this->download->boxes],
        'type' => ['COM_UDDEIM_DOWNLOAD_TYPE', $this->download->formats],
    ] as $name => [$title, $choices]) : ?>
        <fieldset class="uddeim-choices">
            <legend><?php echo Text::_($title); ?></legend>
            <?php foreach ($choices as $value => $label) : ?>
                <label><input type="radio" name="<?php echo $name; ?>" value="<?php echo $value; ?>"<?php echo $value === array_key_first($choices) ? ' checked="checked"' : ''; ?> /><?php echo $label; ?></label><br />
            <?php endforeach; ?>
        </fieldset>
    <?php endforeach; ?>
    <?php if ($this->download->years) : ?>
        <p><label for="uddeim-downloadyear"><strong><?php echo Text::_('COM_UDDEIM_DOWNLOAD_YEAR'); ?></strong></label><br />
            <select name="year" id="uddeim-downloadyear" class="inputbox">
                <option value="0"><?php echo Text::_('COM_UDDEIM_DOWNLOAD_YEARS'); ?></option>
                <?php foreach ($this->download->years as $year) : ?>
                    <option value="<?php echo $year; ?>"><?php echo $year; ?></option>
                <?php endforeach; ?>
            </select><br />
            <?php echo Text::_('COM_UDDEIM_DOWNLOAD_YEAR_EXP'); ?></p>
    <?php endif; ?>
    <input type="submit" class="button" value="<?php echo Text::_('COM_UDDEIM_DOWNLOAD_BUTTON'); ?>" />
</form>
