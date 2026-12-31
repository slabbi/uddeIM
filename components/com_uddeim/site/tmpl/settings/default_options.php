<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The settings of the user: other options.
// Values and what they contain: components/com_uddeim/src/View/Settings/HtmlView.php.
// All values are ready for output, do not escape them again.
// Keep the names of the form and its fields.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Site\View\Settings\HtmlView $this */
?>
<h4><?php echo _UDDEIM_OPTIONS; ?></h4>
<p><?php echo _UDDEIM_OPTIONS_EXP; ?></p>
<form name="uddeim-popupform" method="post" action="<?php echo $this->link('saveuseremn'); ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
    <?php if ($this->options->showPopup) : ?>
        <label><input type="checkbox"<?php echo $this->options->popup === 1 ? ' checked="checked"' : ''; ?> value="1" name="popupcheck" /><?php echo _UDDEIM_OPTIONS_P; ?></label><br />
    <?php else : ?>
        <input type="hidden" name="popupcheck" value="<?php echo $this->options->popup; ?>" />
    <?php endif; ?>
    <?php if ($this->options->showPublic) : ?>
        <label><input type="checkbox"<?php echo $this->options->public === 1 ? ' checked="checked"' : ''; ?> value="1" name="publiccheck" /><?php echo _UDDEIM_OPTIONS_F; ?></label><br />
    <?php else : ?>
        <input type="hidden" name="publiccheck" value="<?php echo $this->options->public; ?>" />
    <?php endif; ?>
    <?php if ($this->options->showOverview) : ?>
        <input type="hidden" name="overviewcheck" value="0" />
        <label><input type="checkbox"<?php echo $this->options->overview ? ' checked="checked"' : ''; ?> value="1" name="overviewcheck" /><?php echo Text::_('COM_UDDEIM_OVERVIEW_SHOW'); ?></label><br />
    <?php endif; ?>
    <input type="submit" name="reply" class="button" value="<?php echo _UDDEIM_SAVECHANGE; ?>" />
</form>
