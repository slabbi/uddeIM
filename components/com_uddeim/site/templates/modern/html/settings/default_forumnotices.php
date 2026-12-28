<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the settings of the user: notices of the forum in the inbox.
// Values and what they contain: src/View/Settings/HtmlView.php. They are ready for output, do not escape them again.
// Keep the names of the form and its fields.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Site\View\Settings\HtmlView $this */
?>
<form name="uddeim-forumnoticesform" method="post" action="<?php echo $this->link('saveforumnoticesemn'); ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
    <div class="uim-box">
        <label class="uim-option"><span><?php echo Text::_('COM_UDDEIM_FORUM_NOTICES_SHOW'); ?></span><input type="checkbox" class="uim-switch" name="forumnoticescheck" value="1"<?php echo $this->forumNotices->active ? ' checked' : ''; ?>></label>
    </div>
    <?php if ($this->forumNotices->kinds) : ?>
        <fieldset class="uddeim-noticekinds">
            <legend><?php echo Text::_('COM_UDDEIM_FORUM_NOTICES_KINDS'); ?></legend>
            <div class="uim-box">
                <?php foreach ($this->forumNotices->kinds as $kind => $choice) : ?>
                    <label class="uim-option"><span><?php echo $choice->label; ?></span><input type="checkbox" class="uim-switch" name="forumnoticekinds[]" value="<?php echo $kind; ?>"<?php echo $choice->active ? ' checked' : ''; ?>></label>
                <?php endforeach; ?>
            </div>
        </fieldset>
    <?php endif; ?>
    <?php if ($this->forumNotices->email !== null) : ?>
        <input type="hidden" name="forumnoticesemail" value="0">
        <div class="uim-box">
            <label class="uim-option"><span><?php echo Text::_('COM_UDDEIM_FORUM_NOTICES_EMAIL'); ?></span><input type="checkbox" class="uim-switch" name="forumnoticesemail" value="1"<?php echo $this->forumNotices->email ? ' checked' : ''; ?>></label>
        </div>
    <?php endif; ?>
    <div class="uim-save"><button type="submit" class="uim-btn uim-primary"><?php echo _UDDEIM_SAVE; ?></button></div>
</form>
