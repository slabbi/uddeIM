<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Emn;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** Edit form for the autoresponder and autoforward of one user. */
class HtmlView extends LegacyHtmlView
{
    /** @var \Joomla\CMS\Form\Form */
    public $form;

    /** @var object */
    public $item;

    /** @var object|null name and username of the owner */
    public $owner;

    protected function prepare(array $legacy): void
    {
        $model       = $this->getModel();
        $this->form  = $model->getForm();
        $this->item  = $model->getItem();
        $this->owner = $model->getOwner((int) $this->item->id);

        if (!$this->form || !$this->owner) {
            throw new \Exception(\Joomla\CMS\Language\Text::_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
        }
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
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        ToolbarHelper::title(Text::_('COM_UDDEIM_ADM_UDDEIM') . ': ' . $this->pageTitle(), $this->pageIcon());
        ToolbarHelper::apply('emn.apply');
        ToolbarHelper::save('emn.save');
        ToolbarHelper::cancel('emn.cancel', 'JTOOLBAR_CLOSE');
    }
}
