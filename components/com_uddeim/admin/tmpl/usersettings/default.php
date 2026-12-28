<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Made for sites with very many users: search first, and only the users with something special in the first tab.

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\Helper\UserSettingsText;

/** @var \Uddeim\Component\Uddeim\Administrator\View\Usersettings\HtmlView $this */
HTMLHelper::_('behavior.multiselect');
$this->getDocument()->getWebAssetManager()->useScript('com_uddeim.admin-users');

$here    = ReturnUrl::keep('index.php?option=com_uddeim&view=usersettings');
$total   = (int) $this->pagination->total;
$search  = $this->selection['search'] ?? '';
$filters = ['entry', 'status', 'popup', 'public', 'name', 'username'];
$input   = fn (string $name, string $group = 'filter'): string => $this->filterForm->getInput($name, $group);
$first   = 'if (this.form.limitstart) { this.form.limitstart.value = 0; }';
$tabs    = ['special' => 'COM_UDDEIM_USERSET_SPECIAL', 'locked' => 'COM_UDDEIM_ADM_USERSET_LOCKED', 'moderated' => 'COM_UDDEIM_USERSET_MODERATED',
    'autoresponder' => 'COM_UDDEIM_USERCHECK_AUTORESPONDER', 'autoforward' => 'COM_UDDEIM_USERCHECK_AUTOFORWARD', 'all' => 'JALL'];
?>
<form action="<?php echo Route::_($here); ?>" method="post" name="adminForm" id="adminForm" class="uim-page">
    <div class="uim-card uim-lookup">
        <div>
            <h2><label for="filter_search"><?php echo $this->escape(Text::_('COM_UDDEIM_USERSET_FIND')); ?></label></h2>
            <small><?php echo $this->escape(Text::sprintf('COM_UDDEIM_USERSET_FIND_ALL', $this->number($this->groups['all']))); ?></small>
        </div>
        <div class="input-group">
            <?php echo $input('search'); ?>
            <button type="submit" class="btn btn-primary" onclick="<?php echo $first; ?>"><span class="icon-search" aria-hidden="true"></span><span class="visually-hidden"><?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?></span></button>
            <?php if ($search !== '') : ?>
                <button type="submit" class="btn btn-secondary" onclick="this.form.elements['filter[search]'].value = ''; <?php echo $first; ?>"><?php echo Text::_('JSEARCH_FILTER_CLEAR'); ?></button>
            <?php endif; ?>
        </div>
    </div>

    <input type="hidden" name="filter[group]" value="<?php echo $this->escape($this->group); ?>">
    <?php if ($search !== '') : ?>
        <div class="uim-title"><h2><?php echo $this->escape(Text::sprintf($total === 1 ? 'COM_UDDEIM_USERSET_FOUND_1' : 'COM_UDDEIM_USERSET_FOUND', $this->number($total))); ?></h2></div>
    <?php else : ?>
        <nav class="uim-tabs" aria-label="<?php echo $this->escape($this->pageTitle()); ?>">
            <?php foreach ($tabs as $group => $key) : ?>
                <button type="submit" name="filter[group]" value="<?php echo $group; ?>" onclick="<?php echo $first; ?>"<?php echo $group === $this->group ? ' aria-current="page"' : ''; ?>><?php echo $this->escape(Text::_($key)); ?> <span class="uim-count"><?php echo $this->number($this->groups[$group]); ?></span></button>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <div class="uim-bar">
        <?php if ($search === '' && $this->group === 'all') : ?>
            <details<?php echo \count($this->selection) > 1 ? ' open' : ''; ?>>
                <summary><?php echo $this->escape(Text::_('JFILTER_OPTIONS')); ?></summary>
                <div class="uim-filters">
                    <?php foreach ($filters as $filter) : ?>
                        <?php echo $this->filterForm->getLabel($filter, 'filter'), $input($filter); ?>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php elseif ($search === '' && $this->group === 'special') : ?>
            <p><?php echo $this->escape(Text::_('COM_UDDEIM_USERSET_SPECIAL_EXP')); ?></p>
        <?php endif; ?>
        <div class="uim-order"><label for="list_fullordering"><?php echo Text::_('JGLOBAL_SORT_BY'); ?></label><?php echo $input('fullordering', 'list'); ?><label for="list_limit" class="visually-hidden"><?php echo Text::_('JGLOBAL_LIST_LIMIT'); ?></label><?php echo $input('limit', 'list'); ?></div>
    </div>

    <?php if (!$this->items) : ?>
        <div class="uim-card uim-empty"><p><?php echo $this->escape(Text::_($search !== '' || \count($this->selection) > 1 ? 'JGLOBAL_NO_MATCHING_RESULTS' : 'COM_UDDEIM_USERSET_NONE_HERE')); ?></p></div>
    <?php else : ?>
        <?php if ($total > \count($this->items)) : ?>
            <?php // Shown by the script when every user on this page is selected. ?>
            <div class="uim-notice" id="uddeim-all-users" role="status" hidden data-chosen="<?php echo $this->escape(Text::sprintf('COM_UDDEIM_USERSET_ALL_CHOSEN', $this->number($total))); ?>" data-confirm="<?php echo $this->escape(Text::sprintf('COM_UDDEIM_USERSET_ALL_CONFIRM', $this->number($total))); ?>">
                <span><?php echo $this->escape(Text::sprintf('COM_UDDEIM_USERSET_PAGE_CHOSEN', \count($this->items))); ?></span>
                <button type="button" class="btn btn-sm btn-secondary"><?php echo $this->escape(Text::sprintf('COM_UDDEIM_USERSET_CHOOSE_ALL', $this->number($total))); ?></button>
            </div>
        <?php endif; ?>
        <div class="uim-card">
            <table class="uim-table" id="uddeimUsersettingsList">
                <caption class="visually-hidden"><?php echo $this->escape($this->pageTitle()); ?></caption>
                <thead>
                    <tr>
                        <td><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <th scope="col"><?php echo $this->escape(Text::_('COM_UDDEIM_ADM_USERSET_NAME')); ?></th>
                        <th scope="col"><?php echo $this->escape(Text::_('COM_UDDEIM_USERSET_SPECIAL')); ?></th>
                        <th scope="col" class="uim-extra"><?php echo $this->escape(Text::_('COM_UDDEIM_USERCHECK_NOTIFICATION')); ?></th>
                        <th scope="col" class="uim-extra uim-number"><?php echo $this->escape(Text::_('COM_UDDEIM_USERCHECK_INBOX')); ?></th>
                        <th scope="col" class="uim-extra"><?php echo $this->escape(Text::_('COM_UDDEIM_USERSET_OPENED')); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($this->items as $i => $row) : ?>
                    <tr>
                        <td><?php echo HTMLHelper::_('grid.id', $i, (int) $row->uid, false, 'uddeid'); ?></td>
                        <th scope="row">
                            <a class="uim-person" href="<?php echo Route::_(ReturnUrl::from('index.php?option=com_uddeim&view=usercheck&userid=' . (int) $row->uid, $here)); ?>">
                                <?php echo $this->avatar((string) $row->name, 'small'); ?>
                                <span><strong><?php echo $this->escape($row->name); ?></strong><small><?php echo $this->escape($row->username . ' · ID ' . (int) $row->uid); ?></small></span>
                            </a>
                        </th>
                        <td><span class="uim-chips">
                            <?php echo $row->locked ? $this->chip(Text::_('COM_UDDEIM_ADM_USERSET_LOCKED'), 'wrong', 'lock') : ''; ?>
                            <?php echo $row->moderated ? $this->chip(Text::_('COM_UDDEIM_USERSET_MODERATED'), 'warn') : ''; ?>
                            <?php echo $row->autoresponder ? $this->chip(Text::_('COM_UDDEIM_USERCHECK_AUTORESPONDER')) : ''; ?>
                            <?php echo $row->autoforward ? $this->chip(Text::sprintf('COM_UDDEIM_USERSET_FORWARDS_TO', $row->forwardname ?? Text::_('COM_UDDEIM_DELETEDUSER')), $row->forwardname === null ? 'warn' : '') : ''; ?>
                        </span></td>
                        <td class="uim-extra"><?php echo $row->id === null
                            ? '<span class="uim-muted">' . $this->escape(Text::sprintf('COM_UDDEIM_USERSET_DEFAULT', UserSettingsText::notification($this->config->notifydefault))) . '</span>'
                            : $this->escape(UserSettingsText::notification($row->status)); ?></td>
                        <td class="uim-extra uim-number"><?php echo $this->number($row->inbox); ?></td>
                        <td class="uim-extra uim-muted"><?php echo $this->escape($this->dateTime($row->remindersent) ?: Text::_('COM_UDDEIM_USERSET_NOT_OPENED')); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php echo $this->pagination->getListFooter(); ?>
        <p class="uim-note"><?php echo $this->escape(Text::_('COM_UDDEIM_USERSET_CLICK_NAME')); ?></p>
    <?php endif; ?>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <input type="hidden" name="all_users" value="" autocomplete="off">
    <input type="hidden" name="all_total" value="<?php echo $total; ?>">
    <input type="hidden" name="selection" value="<?php echo $this->escape(json_encode($this->selection)); ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
