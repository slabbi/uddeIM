<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\Database\DatabaseInterface;
use Uddeim\Component\Uddeim\Site\Service\Overview\Connections;
use Uddeim\Component\Uddeim\Site\Service\Overview\Pictures;

/** The buttons on the page "My overview". */
class OverviewController extends BaseController
{
    /** Accepts or declines a connection request of Community Builder. */
    public function answer(): void
    {
        $itemId = $this->input->getInt('Itemid', 0);
        $this->setRedirect(Route::_('index.php?option=com_uddeim&task=overview' . ($itemId ? '&Itemid=' . $itemId : ''), false));

        $api    = $this->app->bootComponent('com_uddeim')->getApi();
        $config = $api->getConfiguration();
        $userId = (int) $this->app->getIdentity()?->id;

        // The page shows guests the login form, and others why they cannot use uddeIM.
        if (!$userId || \uddeIMcheckMailboxAccess($userId, $config) !== null) {
            return;
        }

        if ($this->input->getMethod() !== 'POST' || !Session::checkToken()) {
            $this->setMessage(Text::_('JINVALID_TOKEN_NOTICE'), 'warning');

            return;
        }

        $accept      = $this->input->post->getCmd('answer') === 'accept';
        $db          = Factory::getContainer()->get(DatabaseInterface::class);
        $connections = new Connections($db, $api, $config, $userId, new Pictures($config));
        $reason      = $connections->answer($this->input->post->getInt('user', 0), $accept);

        if ($reason === null) {
            $this->setMessage(Text::_($accept ? 'COM_UDDEIM_OVERVIEW_ACCEPTED' : 'COM_UDDEIM_OVERVIEW_DECLINED'));
        } else {
            $this->setMessage($reason ?: Text::_('COM_UDDEIM_OVERVIEW_NOT_DONE'), 'warning');
        }
    }
}
