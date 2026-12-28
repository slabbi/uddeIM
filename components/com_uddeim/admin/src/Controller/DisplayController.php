<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;

/**
 * Displays the native administrator views (import, maintenance, about).
 * Requests without a view still go to the legacy code (see Dispatcher).
 */
class DisplayController extends BaseController
{
    protected $default_view = 'settings';

    public function display($cachable = false, $urlparams = [])
    {
        // Same permission as the global settings these pages belonged to.
        if (!$this->app->getIdentity()->authorise('core.manage', 'com_uddeim')) {
            throw new \Joomla\CMS\Access\Exception\NotAllowed($this->app->getLanguage()->_('JERROR_ALERTNOAUTHOR'), 403);
        }

        // The edit form is only reachable through emn.edit (Joomla's edit-id check).
        $view = $this->input->getCmd('view', $this->default_view);
        $id   = $this->input->getInt('id');

        if ($view === 'emn' && !$this->checkEditId('com_uddeim.edit.emn', $id)) {
            if (!\count($this->app->getMessageQueue())) {
                $this->setMessage(\Joomla\CMS\Language\Text::sprintf('JLIB_APPLICATION_ERROR_UNHELD_ID', $id), 'error');
            }

            $this->setRedirect('index.php?option=com_uddeim&view=usersettings');

            return false;
        }

        return parent::display($cachable, $urlparams);
    }
}
