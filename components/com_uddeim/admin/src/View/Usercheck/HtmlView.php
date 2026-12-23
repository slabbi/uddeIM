<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Usercheck;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;

/** Check one user: numbers, settings and blocks, without the content of messages. */
class HtmlView extends LegacyHtmlView
{
    /** @var string What the administrator searched for */
    public $search = '';

    /** @var array|null Report about the user, null when no user was chosen or found */
    public $report;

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
    }

    /** Address of the check of another user; its Back button goes where the one of this page goes. */
    protected function userLink(int $userId, ?string $username): string
    {
        return '<a href="' . Route::_(ReturnUrl::keep('index.php?option=com_uddeim&view=usercheck&userid=' . $userId)) . '">'
            . $this->escape($username ?? Text::sprintf('COM_UDDEIM_USERCHECK_DELETED_ID', $userId)) . '</a>';
    }

    protected function pageTitle(): string
    {
        return Text::_('COM_UDDEIM_USERCHECK_TITLE');
    }

    protected function pageIcon(): string
    {
        return 'user';
    }
}
