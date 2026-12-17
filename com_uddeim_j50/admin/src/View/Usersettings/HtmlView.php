<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Usersettings;

defined('_JEXEC') or die;

use Joomla\CMS\Toolbar\ToolbarHelper;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** All users with their uddeIM settings. */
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
        return _UDDEADM_USERSET_EDITSETTINGS;
    }

    /** Same buttons as the former legacy toolbar of this page. */
    protected function addToolbar(): void
    {
        ToolbarHelper::title(_UDDEADM_UDDEIM . ': ' . $this->pageTitle());
        // These three actions still run in the legacy code; they get the selected users as uddeid[].
        ToolbarHelper::addNew('usersettingsnew', _UDDEIM_TOOLBAR_CREATESETTINGS, true);
        ToolbarHelper::deleteList('', 'usersettingsremove', _UDDEIM_TOOLBAR_REMOVESETTINGS);
        ToolbarHelper::deleteList('', 'usermessagesremove', _UDDEIM_TOOLBAR_TRASHMSGS);
        ToolbarHelper::link('index.php?option=com_uddeim&view=settings', 'JTOOLBAR_BACK', 'arrow-left');
    }
}
