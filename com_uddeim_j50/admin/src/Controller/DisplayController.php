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
    protected $default_view = 'maintenance';

    public function display($cachable = false, $urlparams = [])
    {
        // Same permission as the global settings these pages belonged to.
        if (!$this->app->getIdentity()->authorise('core.admin', 'com_uddeim')) {
            throw new \Joomla\CMS\Access\Exception\NotAllowed($this->app->getLanguage()->_('JERROR_ALERTNOAUTHOR'), 403);
        }

        return parent::display($cachable, $urlparams);
    }
}
