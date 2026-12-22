<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Actions of the user settings list: the row switches (notification, popup,
 * public frontend, moderated, locked) and the toolbar actions Create settings,
 * Remove settings and Trash messages. Moved from the legacy code.
 */
class UsersettingsController extends BaseController
{
    private const LIST_URL = 'index.php?option=com_uddeim&view=usersettings';

    /** Next notification value, in the same order as the original switch. */
    private const STATUS_CYCLE = [0 => 1, 1 => 2, 2 => 10, 10 => 20, 20 => 0];

    public function __construct($config = [], $factory = null, $app = null, $input = null)
    {
        parent::__construct($config, $factory, $app, $input);

        foreach (['status', 'popup', 'public', 'moderated', 'locked'] as $task) {
            $this->registerTask($task, 'toggle');
        }
    }

    /**
     * Change one setting of the selected user. Only users that already have
     * a settings row can be changed, as before.
     */
    public function toggle(): void
    {
        $this->setRedirect(self::LIST_URL);

        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('core.admin', 'com_uddeim')) {
            throw new \Joomla\CMS\Access\Exception\NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $column = $this->getTask();
        $ids    = (array) $this->input->post->get('uddeid', [], 'array');

        if (\count($ids) !== 1 || !\in_array($column, ['status', 'popup', 'public', 'moderated', 'locked'], true)) {
            $this->app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'warning');

            return;
        }

        $userId = (int) reset($ids);
        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $query  = $db->getQuery(true)
            ->select($db->quoteName(['e.id', 'e.' . $column], ['id', 'value']))
            ->from($db->quoteName('#__uddeim_emn', 'e'))
            ->join('INNER', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('e.userid'))
            ->where($db->quoteName('e.userid') . ' = :userid')
            ->bind(':userid', $userId, ParameterType::INTEGER);
        $row = $db->setQuery($query, 0, 1)->loadObject();

        if ($row === null) {
            $this->app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'warning');

            return;
        }

        $value = (int) $row->value;
        $value = $column === 'status' ? (self::STATUS_CYCLE[$value] ?? 0) : 1 - ($value ? 1 : 0);
        $id    = (int) $row->id;

        $query = $db->getQuery(true)
            ->update($db->quoteName('#__uddeim_emn'))
            ->set($db->quoteName($column) . ' = :value')
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':value', $value, ParameterType::INTEGER)
            ->bind(':id', $id, ParameterType::INTEGER);
        $db->setQuery($query)->execute();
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
        $this->setRedirect(self::LIST_URL);
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('core.admin', 'com_uddeim')) {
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
