<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Style "modern": the contact lists, on their own page and beside the form for one list.
// The values are described in src/View/UserLists/HtmlView.php. They are ready for output, do not escape them again.
// Keep the name of the form and of the checkboxes, the delete action needs them.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/**
 * @var array                                                      $displayData
 * @var \Uddeim\Component\Uddeim\Site\View\UserLists\HtmlView      $view
 * @var int                                                        $current Id of the list that is open
 */
extract($displayData);
?>
<?php if (!$view->enabled) : ?>
    <p><?php echo _UDDEIM_LISTSNOTENABLED; ?></p>
    <?php return; ?>
<?php endif; ?>
<div class="uim-listhead">
    <h3 class="uim-listtitle"><?php echo _UDDEIM_LISTS; ?></h3>
    <a class="uim-btn" href="<?php echo $view->newUrl; ?>"><span class="uim-i uim-i-plus"></span><?php echo Text::_('COM_UDDEIM_MODERN_NEW_LIST'); ?></a>
</div>
<?php if (!$view->items) : ?>
    <div class="uim-empty"><span class="uim-i uim-i-people"></span><p><?php echo Text::_('COM_UDDEIM_MODERN_NO_LISTS'); ?></p></div>
    <?php return; ?>
<?php endif; ?>
<input type="checkbox" class="uim-select-toggle visually-hidden" id="uim-select" autocomplete="off">
<div class="uim-choices"><label class="uim-chip uim-select" for="uim-select"><?php echo _UDDEIM_SELECT; ?></label></div>
<form method="post" name="messages" action="<?php echo $view->formAction; ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
    <div class="uim-bulk">
        <label><input type="checkbox" name="arcmes[]" value="" autocomplete="off" onclick="wiglwogl(this);"> <?php echo _UDDEIM_CHECKALL; ?></label>
        <details class="uim-more">
            <summary class="uim-iconbtn uim-danger" title="<?php echo Text::_('JACTION_DELETE'); ?>" aria-label="<?php echo Text::_('JACTION_DELETE'); ?>"><span class="uim-i uim-i-trash"></span></summary>
            <div class="uim-sure">
                <p><?php echo Text::_('COM_UDDEIM_MODERN_DELETE_LISTS'); ?></p>
                <button type="button" class="uim-btn" data-uim-close><?php echo Text::_('JCANCEL'); ?></button>
                <button type="submit" class="uim-btn uim-danger" formaction="<?php echo $view->deleteUrl; ?>"><?php echo Text::_('JACTION_DELETE'); ?></button>
            </div>
        </details>
    </div>
    <ul class="uim-rows uim-topics">
        <?php foreach ($view->items as $item) : ?>
            <?php $isOpen = $item->id === $current; ?>
            <li class="uim-row<?php echo $isOpen ? ' uim-open' : ''; ?>">
                <input type="checkbox" class="uim-check" name="arcmes[]" value="<?php echo $item->id; ?>" autocomplete="off" aria-label="<?php echo _UDDEIM_SELECT . ': ' . $item->name; ?>">
                <a class="uim-link" href="<?php echo $item->actions['edit']['url']; ?>"<?php echo $isOpen ? ' aria-current="true"' : ''; ?>>
                    <span class="uim-words">
                        <span class="uim-name"><?php echo $item->name; ?></span>
                        <span class="uim-text"><?php echo $item->description; ?></span>
                        <?php if ($view->isAdmin && ($item->creator !== '' || $item->type !== _UDDEIM_LISTGLOBAL_NORMAL)) : ?>
                            <span class="uim-tag"><?php echo $item->type . ($item->creator !== '' ? ' · ' . _UDDEIM_LISTGLOBAL_CREATOR . ' ' . $item->creator : ''); ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="uim-state" title="<?php echo _UDDEIM_LISTGLOBAL_ENTRIES; ?>"><span class="uim-i uim-i-people"></span><?php echo $item->members; ?></span>
                    <span class="uim-i uim-i-next"></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</form>
<?php if ($view->pagination) : ?>
    <div id="uddeim-pagenav"><?php echo $view->pagination; ?><a class="uim-chip" href="<?php echo $view->showAllUrl; ?>"><?php echo _UDDEIM_SHOWALL; ?></a></div>
<?php endif; ?>
