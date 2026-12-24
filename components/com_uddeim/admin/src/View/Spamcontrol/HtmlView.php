<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Spamcontrol;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** Spam control: messages reported by users. */
class HtmlView extends LegacyHtmlView
{
    /** @var array */
    public $items = [];

    /** @var array  Copies per message id, see SpamcontrolModel::findCopies() */
    public $copies = [];

    /** @var \Joomla\CMS\Pagination\Pagination */
    public $pagination;

    /** @var \Joomla\CMS\Form\Form|null */
    public $filterForm;

    /** @var array */
    public $activeFilters = [];

    /** @var \Joomla\Registry\Registry */
    public $state;

    protected function prepare(array $legacy): void
    {
        $model = $this->getModel();

        $this->items         = $model->getItems() ?: [];
        $this->copies        = $model->findCopies(array_column($this->items, 'mid'), $legacy['config']);
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        // The search box is always visible; only a real filter opens the Filter Options panel.
        $this->activeFilters = array_diff_key($model->getActiveFilters(), ['search' => true]);
    }

    /** True when a search or a filter is set, so an empty list does not mean that there is nothing to do. */
    public function isFiltered(): bool
    {
        return $this->getModel()->getActiveFilters() !== [];
    }

    protected function pageTitle(): string
    {
        return Text::_('COM_UDDEIM_DASHBOARD_SPAMCONTROL');
    }

    protected function pageIcon(): string
    {
        return 'flag';
    }

    /** Same buttons as the former legacy toolbar of this page. */
    protected function addToolbar(): void
    {
        ToolbarHelper::title(Text::_('COM_UDDEIM_ADM_UDDEIM') . ': ' . $this->pageTitle(), $this->pageIcon());
        ToolbarHelper::deleteList('COM_UDDEIM_SPAMCONTROL_REMOVE_CONFIRM', 'spamcontrol.removeReport', Text::_('COM_UDDEIM_TOOLBAR_REMOVEREPORT'));
        ToolbarHelper::deleteList('COM_UDDEIM_SPAMCONTROL_DELETE_CONFIRM', 'spamcontrol.deleteMessage', Text::_('COM_UDDEIM_TOOLBAR_REMOVESPAM'));
        ToolbarHelper::link(ReturnUrl::back(), 'JTOOLBAR_BACK', 'arrow-left');
    }
}
