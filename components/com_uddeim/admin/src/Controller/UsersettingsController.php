<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\Model\UsersettingsModel;

/**
 * Actions of the user settings list: the notification menu, the row switches
 * (popup, public frontend, moderated, locked) and the toolbar actions Create settings,
 * Remove settings and Trash messages. Moved from the legacy code.
 */
class UsersettingsController extends BaseController
{
    private const LIST_URL = 'index.php?option=com_uddeim&view=usersettings';

    public function __construct($config = [], $factory = null, $app = null, $input = null)
    {
        parent::__construct($config, $factory, $app, $input);

        foreach (['status', 'popup', 'public', 'moderated', 'locked'] as $task) {
            $this->registerTask($task, 'toggle');
        }
    }

    /**
     * Change one setting of the selected user: the chosen value for the
     * notification, the other value for a yes/no setting. Only users that
     * already have a settings row can be changed, as before.
     */
    public function toggle(): void
    {
        $this->setRedirect(ReturnUrl::keep(self::LIST_URL));

        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('core.manage', 'com_uddeim')) {
            throw new \Joomla\CMS\Access\Exception\NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $column = $this->getTask();
        $ids    = (array) $this->input->post->get('uddeid', [], 'array');

        if (\count($ids) !== 1 || !\in_array($column, ['status', 'popup', 'public', 'moderated', 'locked'], true)) {
            $this->app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'warning');

            return;
        }

        $status = $this->input->post->getString('status_value', '');

        if ($column === 'status' && !\in_array($status, UsersettingsModel::STATUS_VALUES, true)) {
            $this->app->enqueueMessage(Text::_('JGLOBAL_VALIDATION_FORM_FAILED'), 'warning');

            return;
        }

        $model = $this->getModel('Usersettings', 'Administrator', ['ignore_request' => true]);

        if (!$model->changeSetting((int) reset($ids), $column, $column === 'status' ? (int) $status : null)) {
            $this->app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'warning');
        }
    }

    /** Create settings with the site defaults for the selected users. */
    public function create(): void
    {
        $userIds = $this->selectedUsers();

        if ($userIds) {
            $count = $this->getModel('Usersettings', 'Administrator', ['ignore_request' => true])->createSettings($userIds);
            $this->setMessage(Text::sprintf('COM_UDDEIM_USERSET_N_CREATED', $count));
        }
    }

    /** Remove the settings of the selected users (they get the site defaults again). */
    public function remove(): void
    {
        $userIds = $this->selectedUsers();

        if ($userIds) {
            $count = $this->getModel('Usersettings', 'Administrator', ['ignore_request' => true])->removeSettings($userIds);
            $this->setMessage(Text::sprintf('COM_UDDEIM_USERSET_N_REMOVED', $count));
        }
    }

    /** Move all sent and received messages of the selected users to the trash. */
    public function trashMessages(): void
    {
        $userIds = $this->selectedUsers();

        if ($userIds) {
            [$sent, $received] = $this->getModel('Usersettings', 'Administrator', ['ignore_request' => true])->trashMessages($userIds);
            $this->setMessage(Text::sprintf('COM_UDDEIM_USERSET_N_TRASHED', \count($userIds), $sent, $received));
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

        $posted  = (array) $this->input->post->get('uddeid', [], 'array');
        $userIds = $this->getModel('Usersettings', 'Administrator', ['ignore_request' => true])->existingUserIds($posted);

        if (!$posted || \count($userIds) !== \count(array_unique(array_map('intval', $posted)))) {
            $this->setMessage(Text::_('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'), 'warning');

            return [];
        }

        return $userIds;
    }
}
