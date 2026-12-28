<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Usercheck;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** One user: numbers, settings to change, and blocks, without the content of messages. */
class HtmlView extends LegacyHtmlView
{
    /** @var string What the administrator searched for */
    public $search = '';

    /** @var array|null Report about the user, null when no user was chosen or found */
    public $report;

    /** @var \Joomla\CMS\Form\Form|null Settings of the user, null for a deleted user */
    public $form;

    protected function prepare(array $legacy): void
    {
        $input  = Factory::getApplication()->getInput();
        $model  = $this->getModel();
        $userId = $input->getInt('userid', 0);

        $this->search = $userId > 0 ? '#' . $userId : trim($input->getString('user', ''));

        if ($this->search === '') {
            return;
        }

        $userId = $model->findUserId($this->search);

        if ($userId) {
            $this->report = $model->getReport($userId, $legacy['config']);
        }

        if ($this->report && $this->report['account']) {
            $this->form = Factory::getApplication()->bootComponent('com_uddeim')->getMVCFactory()
                ->createModel('Emn', 'Administrator', ['ignore_request' => true])->getUserForm($userId);
        }
    }

    /** Address of the check of another user; its Back button goes where the one of this page goes. */
    protected function userLink(int $userId, ?string $username): string
    {
        return '<a href="' . Route::_(ReturnUrl::keep('index.php?option=com_uddeim&view=usercheck&userid=' . $userId)) . '">'
            . $this->escape($username ?? Text::sprintf('COM_UDDEIM_USERCHECK_DELETED_ID', $userId)) . '</a>';
    }

    protected function pageTitle(): string
    {
        return Text::_($this->report ? 'COM_UDDEIM_USERCHECK_USER' : 'COM_UDDEIM_USERCHECK_TITLE');
    }

    protected function pageIcon(): string
    {
        return 'user';
    }

    protected function addToolbar(): void
    {
        if (!$this->form) {
            parent::addToolbar();

            return;
        }

        ToolbarHelper::title(Text::_('COM_UDDEIM_ADM_UDDEIM') . ': ' . $this->pageTitle(), $this->pageIcon());
        ToolbarHelper::apply('usercheck.apply');
        ToolbarHelper::save('usercheck.save');
        ToolbarHelper::link(ReturnUrl::back(), 'JTOOLBAR_CLOSE', 'times');
    }
}
