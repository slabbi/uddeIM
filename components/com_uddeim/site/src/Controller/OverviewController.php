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
use Uddeim\Component\Uddeim\Site\Service\Overview\Blocks;
use Uddeim\Component\Uddeim\Site\Service\Overview\Connections;
use Uddeim\Component\Uddeim\Site\Service\Overview\Pictures;

/** The buttons on the page "My overview". */
class OverviewController extends BaseController
{
    /** Accepts or declines a connection request of Community Builder. */
    public function answer(): void
    {
        $config = $this->open();

        if (!$config) {
            return;
        }

        $api         = $this->app->bootComponent('com_uddeim')->getApi();
        $userId      = (int) $this->app->getIdentity()->id;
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

    /** Stores which blocks the user wants on the page, or goes back to the settings of the administrator. */
    public function save(): void
    {
        $config = $this->open();

        if (!$config || !$config->overviewchoice) {
            return;
        }

        $userId = (int) $this->app->getIdentity()->id;
        $post   = $this->input->post;
        $choice = $post->getInt('standard') ? null : Blocks::fromForm(
            $post->get('lines', [], 'array'),
            $post->get('shown', [], 'array'),
            \uddeIMgetEMNoverview($userId)
        );

        if (!\uddeIMexistsEMN($userId)) {
            \uddeIMinsertEMNdefaults($userId, $config);
        }

        \uddeIMupdateEMNoverview($userId, $choice);
        $this->setMessage(Text::_($choice === null ? 'COM_UDDEIM_OVERVIEW_IS_STANDARD' : 'COM_UDDEIM_OVERVIEW_SAVED'));
    }

    /** Sends the user back to the page afterwards. Returns the settings, or null when the user may not do this. */
    private function open(): ?object
    {
        $itemId = $this->input->getInt('Itemid', 0);
        $this->setRedirect(Route::_('index.php?option=com_uddeim&task=overview' . ($itemId ? '&Itemid=' . $itemId : ''), false));

        $config = $this->app->bootComponent('com_uddeim')->getApi()->getConfiguration();
        $userId = (int) $this->app->getIdentity()?->id;

        // The page shows guests the login form, and others why they cannot use uddeIM.
        if (!$userId || \uddeIMcheckMailboxAccess($userId, $config) !== null) {
            return null;
        }

        if ($this->input->getMethod() !== 'POST' || !Session::checkToken()) {
            $this->setMessage(Text::_('JINVALID_TOKEN_NOTICE'), 'warning');

            return null;
        }

        return $config;
    }
}
