<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Search bar above the message lists, set up like the search bar of Joomla's own lists.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Uddeim\Component\Uddeim\Site\Service\MessageSearch;

/**
 * @var array         $displayData
 * @var MessageSearch $search  Current search
 * @var string        $action  Address of the current list
 * @var int           $count   Number of results
 * @var string        $result  Language key for the number of results
 * @var int           $locked  Messages whose text could not be searched
 */
extract($displayData);
?>
<div id="uddeim-search" role="search">
    <form name="uddeimsearch" method="post" action="<?php echo htmlspecialchars($action, ENT_QUOTES, 'UTF-8', false); ?>">
        <div class="input-group">
            <label for="uddeim-searchterm" class="visually-hidden"><?php echo Text::_('JSEARCH_FILTER'); ?></label>
            <input type="text" id="uddeim-searchterm" name="searchterm" class="form-control" inputmode="search"
                minlength="<?php echo MessageSearch::MIN_LENGTH; ?>" maxlength="<?php echo MessageSearch::MAX_LENGTH; ?>"
                value="<?php echo htmlspecialchars($search->getTerm(), ENT_QUOTES, 'UTF-8'); ?>"
                placeholder="<?php echo Text::_('JSEARCH_FILTER'); ?>"
                title="<?php echo Text::_('COM_UDDEIM_SEARCH_HINT'); ?>">
            <button type="submit" class="btn btn-primary" aria-label="<?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?>">
                <span class="icon-search" aria-hidden="true"></span>
            </button>
        </div>
        <button type="submit" name="searchclear" value="1" class="btn btn-primary" formnovalidate><?php echo Text::_('JSEARCH_FILTER_CLEAR'); ?></button>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
    <?php if ($search->isActive()) : ?>
        <div role="status">
            <b><?php echo $count ? Text::plural($result, $count) : Text::_('COM_UDDEIM_SEARCH_NONE'); ?></b>
            <?php if ($locked) : ?>
                <br><?php echo Text::plural('COM_UDDEIM_SEARCH_N_LOCKED', $locked); ?>
            <?php endif; ?>
            <?php if ($search->isLimited()) : ?>
                <br><?php echo Text::sprintf('COM_UDDEIM_SEARCH_LIMITED', MessageSearch::DECODE_LIMIT); ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
