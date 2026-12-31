<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Uddeim\Component\Uddeim\Administrator\Helper\Actions;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/**
 * Actions for the selected users of the list: back to the default settings, and
 * messages to the trash. The settings of one user are saved by UsercheckController.
 */
class UsersettingsController extends BaseController
{
    private const LIST_URL = 'index.php?option=com_uddeim&view=usersettings';

    /** Remove the settings of the selected users (they get the site defaults again). */
    public function remove(): void
    {
        $userIds = $this->selectedUsers();

        if ($userIds) {
            $count = $this->getModel('Usersettings', 'Administrator', ['ignore_request' => true])->removeSettings($userIds);
            $this->setMessage(Text::sprintf('COM_UDDEIM_USERSET_N_REMOVED', $count));

            if ($count) {
                Actions::tell('users.reset', $userIds, ['number' => $count]);
            }
        }
    }

    /** Move all sent and received messages of the selected users to the trash. */
    public function trashMessages(): void
    {
        $userIds = $this->selectedUsers();

        if ($userIds) {
            [$sent, $received] = $this->getModel('Usersettings', 'Administrator', ['ignore_request' => true])->trashMessages($userIds);
            $this->setMessage(Text::sprintf('COM_UDDEIM_USERSET_N_TRASHED', \count($userIds), $sent, $received));

            if ($sent + $received) {
                Actions::tell('users.trash', $userIds, ['number' => $sent + $received]);
            }
        }
    }

    /**
     * Token, permission and selection checks shared by the toolbar actions.
     *
     * @return int[] Selected existing user ids, empty when refused
     */
    private function selectedUsers(): array
    {
        $this->setRedirect(ReturnUrl::keep(self::LIST_URL));
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('core.manage', 'com_uddeim')) {
            throw new \Joomla\CMS\Access\Exception\NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $model = $this->getModel('Usersettings', 'Administrator', ['ignore_request' => true]);

        // All users of the list, also on the other pages. The page sends which list it showed and how many users that were.
        if ($this->input->post->getInt('all_users', 0) === 1) {
            $selection = json_decode($this->input->post->get('selection', '', 'raw'), true);
            $userIds   = \is_array($selection) ? $model->getSelectedIds($selection) : [];

            if (!$userIds || \count($userIds) !== $this->input->post->getInt('all_total', 0)) {
                $this->setMessage(Text::_('COM_UDDEIM_USERSET_LIST_CHANGED'), 'warning');

                return [];
            }

            return $userIds;
        }

        $posted  = (array) $this->input->post->get('uddeid', [], 'array');
        $userIds = $model->existingUserIds($posted);

        if (!$posted || \count($userIds) !== \count(array_unique(array_map('intval', $posted)))) {
            $this->setMessage(Text::_('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'), 'warning');

            return [];
        }

        return $userIds;
    }
}
