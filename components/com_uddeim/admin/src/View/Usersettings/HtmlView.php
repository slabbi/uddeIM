<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Usersettings;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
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

    /** @var string The open tab */
    public $group = '';

    /** @var int[] Tab => number of users */
    public $groups = [];

    /** @var string[] What the list shows, see UsersettingsModel::getSelection() */
    public $selection = [];

    /** @var \Joomla\Registry\Registry */
    public $state;

    protected function prepare(array $legacy): void
    {
        $model = $this->getModel();

        $this->items         = $model->getItems() ?: [];
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        $this->group         = $model->getGroup();
        $this->groups        = $model->getGroupCounts();
        $this->selection     = $model->getSelection();
    }

    protected function pageTitle(): string
    {
        return Text::_('COM_UDDEIM_DASHBOARD_USERSETTINGS');
    }

    protected function pageIcon(): string
    {
        return 'users';
    }

    protected function addToolbar(): void
    {
        ToolbarHelper::title(Text::_('COM_UDDEIM_ADM_UDDEIM') . ': ' . $this->pageTitle(), $this->pageIcon());
        ToolbarHelper::deleteList('COM_UDDEIM_USERSET_REMOVE_CONFIRM', 'usersettings.remove', Text::_('COM_UDDEIM_USERSET_RESET'));
        ToolbarHelper::deleteList('COM_UDDEIM_USERSET_TRASH_CONFIRM', 'usersettings.trashMessages', Text::_('COM_UDDEIM_TOOLBAR_TRASHMSGS'));
        ToolbarHelper::link(ReturnUrl::back(), 'JTOOLBAR_BACK', 'arrow-left');
    }
}
