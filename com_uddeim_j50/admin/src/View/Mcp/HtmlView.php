<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Mcp;

defined('_JEXEC') or die;

use Joomla\CMS\Toolbar\ToolbarHelper;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** Message Control Center: messages held for moderation. */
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
        return _UDDEADM_MCP_EDIT;
    }

    /** Same buttons as the former legacy toolbar of this page. */
    protected function addToolbar(): void
    {
        ToolbarHelper::title(_UDDEADM_UDDEIM . ': ' . $this->pageTitle());
        ToolbarHelper::publishList('mcp.deliver', _UDDEIM_TOOLBAR_DELIVERMESSAGE);
        ToolbarHelper::deleteList('COM_UDDEIM_MCP_DELETE_CONFIRM', 'mcp.delete', _UDDEIM_TOOLBAR_REMOVEMESSAGE);
        ToolbarHelper::link('index.php?option=com_uddeim&view=settings', 'JTOOLBAR_BACK', 'arrow-left');
    }
}
