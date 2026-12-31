<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Uddeim\Component\Uddeim\Administrator\Helper\Actions;
use Uddeim\Component\Uddeim\Administrator\Helper\LegacyBootstrap;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\Model\EmnModel;

/** The actions of the page of one user: POST only, with a token, for users with core.manage. */
class UsercheckController extends BaseController
{
    public function __construct($config = [], $factory = null, $app = null, $input = null)
    {
        parent::__construct($config, $factory, $app, $input);

        $this->registerTask('apply', 'save');
    }

    /** Save the settings of the user. Someone without settings gets a row of their own now. */
    public function save(): void
    {
        $userId = $this->allowed();
        $model  = $this->getModel('Emn', 'Administrator', ['ignore_request' => true]);
        $data   = (array) $this->input->post->get('jform', [], 'array');

        if (!$model->saveUser($userId, $data)) {
            // Show the page again with what was typed.
            $this->app->setUserState(EmnModel::TYPED, ['userid' => $userId] + $data);
            $this->setMessage(implode(' ', array_map(static fn ($error): string => $error instanceof \Exception ? $error->getMessage() : (string) $error, $model->getErrors())), 'error');

            return;
        }

        $this->setMessage(Text::_('COM_UDDEIM_USERCHECK_SAVED'));
        Actions::tell('users.save', [$userId]);

        if ($this->getTask() === 'save') {
            $this->setRedirect(ReturnUrl::back());
        }
    }

    /** Restore the messages that the user trashed on the selected days. */
    public function restore(): void
    {
        $userId = $this->allowed();
        $model  = $this->getModel('Usercheck', 'Administrator', ['ignore_request' => true]);
        $days   = (array) $this->input->post->get('days', [], 'array');

        if (!$days || !$model->getAccount($userId)) {
            $this->setMessage(Text::_('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'), 'warning');

            return;
        }

        [$received, $sent] = $model->restoreTrash($userId, $days, LegacyBootstrap::load()['config']);
        $this->setMessage(Text::sprintf('COM_UDDEIM_USERCHECK_RESTORE_DONE', $received, $sent));

        if ($received + $sent) {
            Actions::tell('users.restore', [$userId], ['number' => $received + $sent]);
        }
    }

    /** Token and access check shared by the actions; goes back to the page of the user. */
    private function allowed(): int
    {
        $userId = $this->input->post->getInt('userid', 0);
        $this->setRedirect(ReturnUrl::keep('index.php?option=com_uddeim&view=usercheck' . ($userId > 0 ? '&userid=' . $userId : '')));
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('core.manage', 'com_uddeim')) {
            throw new \Joomla\CMS\Access\Exception\NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        return $userId;
    }
}
