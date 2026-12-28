<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;

/**
 * Edit, save and cancel of a user's autoresponder and autoforward.
 * Replaces the legacy tasks editautoresponder, saveautoresponder,
 * editautoforward and saveautoforward.
 */
class EmnController extends FormController
{
    protected $view_item = 'emn';

    protected $view_list = 'usersettings';

    protected $text_prefix = 'COM_UDDEIM_EMN';

    /** Settings rows are created from the list (Create settings), not here. */
    protected function allowAdd($data = [])
    {
        return false;
    }

    /** Same permission as the rest of the uddeIM administration. */
    protected function allowEdit($data = [], $key = 'id')
    {
        $id = (int) ($data[$key] ?? 0);

        return $this->app->getIdentity()->authorise('core.manage', 'com_uddeim')
            && $id > 0 && $this->getModel()->rowExists($id);
    }

    /** Only existing rows can be saved. */
    protected function allowSave($data, $key = 'id')
    {
        return (int) ($data[$key] ?? 0) > 0 && $this->allowEdit($data, $key);
    }
}
