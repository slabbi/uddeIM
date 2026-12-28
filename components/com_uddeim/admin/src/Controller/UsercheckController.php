<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Uddeim\Component\Uddeim\Administrator\Helper\LegacyBootstrap;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/** The action of the page "Check one user": POST only, with a token, for users with core.manage. */
class UsercheckController extends BaseController
{
    /** Restore the messages that the user trashed on the selected days. */
    public function restore(): void
    {
        $userId = $this->input->post->getInt('userid', 0);
        $this->setRedirect(ReturnUrl::keep('index.php?option=com_uddeim&view=usercheck' . ($userId > 0 ? '&userid=' . $userId : '')));
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('core.manage', 'com_uddeim')) {
            throw new \Joomla\CMS\Access\Exception\NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $model = $this->getModel('Usercheck', 'Administrator', ['ignore_request' => true]);
        $days  = (array) $this->input->post->get('days', [], 'array');

        if (!$days || !$model->getAccount($userId)) {
            $this->setMessage(Text::_('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'), 'warning');

            return;
        }

        [$received, $sent] = $model->restoreTrash($userId, $days, LegacyBootstrap::load()['config']);
        $this->setMessage(Text::sprintf('COM_UDDEIM_USERCHECK_RESTORE_DONE', $received, $sent));
    }
}
