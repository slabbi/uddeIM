<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Reports;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** Messages reported by users. */
class HtmlView extends LegacyHtmlView
{
    /** @var array */
    public $items = [];

    /** @var array  Copies per message id, see ReportsModel::findCopies() */
    public $copies = [];

    /** @var array  Attachments per message id */
    public $attachments = [];

    /** @var int[] Status => number of reports */
    public $counts = [];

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
        $this->attachments   = $model->getAttachments(array_column($this->items, 'mid'));
        $this->counts        = $model->getStatusCounts();
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        // The search box and the tabs are always visible; only a real filter opens the Filter Options panel.
        $this->activeFilters = array_diff_key($model->getActiveFilters(), ['search' => true, 'status' => true]);
    }

    /** True when a search or a filter other than the tabs is set, so an empty list does not mean that there is nothing to do. */
    public function isFiltered(): bool
    {
        return $this->activeFilters !== [] || trim((string) $this->state->get('filter.search')) !== '';
    }

    protected function pageTitle(): string
    {
        return Text::_('COM_UDDEIM_DASHBOARD_REPORTS');
    }

    protected function pageIcon(): string
    {
        return 'flag';
    }

    protected function addToolbar(): void
    {
        ToolbarHelper::title(Text::_('COM_UDDEIM_ADM_UDDEIM') . ': ' . $this->pageTitle(), $this->pageIcon());

        $actions = $this->getDocument()->getToolbar()->dropdownButton('status-group')
            ->text('JTOOLBAR_CHANGE_STATUS')
            ->toggleSplit(false)
            ->icon('icon-ellipsis-h')
            ->buttonClass('btn btn-action')
            ->listCheck(true)
            ->getChildToolbar();
        $actions->standardButton('deliver', 'COM_UDDEIM_REPORTS_DELIVER', 'reports.deliver')->icon('icon-envelope')->listCheck(true);
        $actions->standardButton('start', 'COM_UDDEIM_REPORTS_START', 'reports.start')->icon('icon-clock')->listCheck(true);
        $actions->standardButton('handle', 'COM_UDDEIM_REPORTS_HANDLE', 'reports.handle')->icon('icon-check')->listCheck(true);
        $actions->standardButton('reopen', 'COM_UDDEIM_REPORTS_REOPEN', 'reports.reopen')->icon('icon-undo')->listCheck(true);
        $actions->confirmButton('remove', 'COM_UDDEIM_TOOLBAR_REMOVEREPORT', 'reports.removeReport')
            ->message('COM_UDDEIM_REPORTS_REMOVE_CONFIRM')->icon('icon-times')->listCheck(true);
        $actions->confirmButton('delete', 'COM_UDDEIM_TOOLBAR_REMOVESPAM', 'reports.deleteMessage')
            ->message('COM_UDDEIM_REPORTS_DELETE_CONFIRM')->icon('icon-trash')->listCheck(true);

        ToolbarHelper::link(ReturnUrl::back(), 'JTOOLBAR_BACK', 'arrow-left');
    }
}
