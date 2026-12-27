<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the settings of the user: RSS feed.
// Values and what they contain: src/View/Settings/HtmlView.php. They are ready for output, do not escape them again.

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \Uddeim\Component\Uddeim\Site\View\Settings\HtmlView $this */
?>
<label class="uim-caption" for="uim-feed"><?php echo Text::_('COM_UDDEIM_MODERN_FEED_URL'); ?></label>
<div class="uim-copy">
    <input type="text" id="uim-feed" class="form-control" readonly value="<?php echo $this->feedUrl; ?>">
    <button type="button" class="uim-btn" data-uim-copy="uim-feed" data-uim-done="<?php echo Text::_('COM_UDDEIM_MODERN_COPIED'); ?>"><span class="uim-i uim-i-copy"></span><span aria-live="polite"><?php echo Text::_('COM_UDDEIM_MODERN_COPY'); ?></span></button>
</div>
<p class="uim-hint"><span class="uim-i uim-i-lock"></span><span><?php echo _UDDEIM_RSS_INTRO2; ?></span></p>
