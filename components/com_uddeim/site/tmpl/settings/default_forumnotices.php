<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// The settings of the user: notices of the forum in the inbox.
// Values and what they contain: components/com_uddeim/src/View/Settings/HtmlView.php.
// All values are ready for output, do not escape them again.
// Keep the names of the form and its fields.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Site\View\Settings\HtmlView $this */
?>
<h4><?php echo Text::_('COM_UDDEIM_FORUM_NOTICES'); ?></h4>
<p><?php echo Text::_('COM_UDDEIM_FORUM_NOTICES_EXP'); ?></p>
<form name="uddeim-forumnoticesform" method="post" action="<?php echo $this->link('saveforumnoticesemn'); ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
    <label><input type="checkbox"<?php echo $this->forumNotices->active ? ' checked="checked"' : ''; ?> value="1" name="forumnoticescheck" /><?php echo Text::_('COM_UDDEIM_FORUM_NOTICES_SHOW'); ?></label><br />
    <?php if ($this->forumNotices->kinds) : ?>
        <fieldset class="uddeim-noticekinds">
            <legend><?php echo Text::_('COM_UDDEIM_FORUM_NOTICES_KINDS'); ?></legend>
            <?php foreach ($this->forumNotices->kinds as $kind => $choice) : ?>
                <label><input type="checkbox"<?php echo $choice->active ? ' checked="checked"' : ''; ?> value="<?php echo $kind; ?>" name="forumnoticekinds[]" /><?php echo $choice->label; ?></label><br />
            <?php endforeach; ?>
        </fieldset>
    <?php endif; ?>
    <?php if ($this->forumNotices->email !== null) : ?>
        <input type="hidden" name="forumnoticesemail" value="0" />
        <label><input type="checkbox"<?php echo $this->forumNotices->email ? ' checked="checked"' : ''; ?> value="1" name="forumnoticesemail" /><?php echo Text::_('COM_UDDEIM_FORUM_NOTICES_EMAIL'); ?></label><br />
    <?php endif; ?>
    <input type="submit" name="reply" class="button" value="<?php echo _UDDEIM_SAVECHANGE; ?>" />
</form>
