<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Spamcontrol;

defined('_JEXEC') or die;

use Joomla\CMS\Toolbar\ToolbarHelper;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** Spam control: messages reported by users. */
class HtmlView extends LegacyHtmlView
{
    /** @var array */
    public $items = [];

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
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        // The search box is always visible; only a real filter opens the Filter Options panel.
        $this->activeFilters = array_diff_key($model->getActiveFilters(), ['search' => true]);
    }

    protected function pageTitle(): string
    {
        return _UDDEADM_SPAMCONTROL_EDIT;
    }

    /** Same buttons as the former legacy toolbar of this page. */
    protected function addToolbar(): void
    {
        ToolbarHelper::title(_UDDEADM_UDDEIM . ': ' . $this->pageTitle());
        ToolbarHelper::deleteList('COM_UDDEIM_SPAMCONTROL_REMOVE_CONFIRM', 'spamcontrol.removeReport', _UDDEIM_TOOLBAR_REMOVEREPORT);
        ToolbarHelper::deleteList('COM_UDDEIM_SPAMCONTROL_DELETE_CONFIRM', 'spamcontrol.deleteMessage', _UDDEIM_TOOLBAR_REMOVESPAM);
        ToolbarHelper::link('index.php?option=com_uddeim&view=settings', 'JTOOLBAR_BACK', 'arrow-left');
    }
}
