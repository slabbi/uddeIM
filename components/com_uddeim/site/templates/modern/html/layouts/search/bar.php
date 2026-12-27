<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the search bar above a list. The values are described in layouts/search/bar.php.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Uddeim\Component\Uddeim\Site\Service\MessageSearch;

extract($displayData);

// A conversation has its own search bar next to the one of the list.
$id = 'uddeim-searchterm-' . crc32($action);
?>
<div class="uim-search" role="search">
    <form name="uddeimsearch" method="post" action="<?php echo htmlspecialchars($action, ENT_QUOTES, 'UTF-8', false); ?>">
        <span class="uim-i uim-i-search"></span>
        <label for="<?php echo $id; ?>" class="visually-hidden"><?php echo Text::_('JSEARCH_FILTER'); ?></label>
        <input type="text" id="<?php echo $id; ?>" name="searchterm" inputmode="search" enterkeyhint="search"
            minlength="<?php echo MessageSearch::MIN_LENGTH; ?>" maxlength="<?php echo MessageSearch::MAX_LENGTH; ?>"
            value="<?php echo htmlspecialchars($search->getTerm(), ENT_QUOTES, 'UTF-8'); ?>"
            placeholder="<?php echo Text::_('JSEARCH_FILTER'); ?>"
            title="<?php echo Text::_('COM_UDDEIM_SEARCH_HINT'); ?>">
        <button type="submit" class="visually-hidden"><?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?></button>
        <?php if ($search->isActive()) : ?>
            <button type="submit" name="searchclear" value="1" class="uim-iconbtn" formnovalidate title="<?php echo Text::_('JSEARCH_FILTER_CLEAR'); ?>" aria-label="<?php echo Text::_('JSEARCH_FILTER_CLEAR'); ?>"><span class="uim-i uim-i-close"></span></button>
        <?php endif; ?>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
    <?php if ($search->isActive()) : ?>
        <div class="uim-result" role="status">
            <?php echo $count ? Text::plural($result, $count) : Text::_('COM_UDDEIM_SEARCH_NONE'); ?>
            <?php if ($locked) : ?>
                <br><?php echo Text::plural('COM_UDDEIM_SEARCH_N_LOCKED', $locked); ?>
            <?php endif; ?>
            <?php if ($search->isLimited()) : ?>
                <br><?php echo Text::sprintf('COM_UDDEIM_SEARCH_LIMITED', MessageSearch::DECODE_LIMIT); ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
