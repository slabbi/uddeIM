<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Uddeim\Component\Uddeim\Administrator\Helper\Actions;
use Uddeim\Component\Uddeim\Administrator\Helper\LegacyBootstrap;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\Model\ImportModel;

/**
 * Imports messages from another private message component (was task=importpms).
 * POST only, with a token, for users with core.manage.
 */
class ImportController extends BaseController
{
    /** Import all messages of a source, or one batch of ImportModel::BATCH messages. */
    public function import(): void
    {
        $this->setRedirect(ReturnUrl::keep('index.php?option=com_uddeim&view=import'));
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('core.manage', 'com_uddeim')) {
            throw new \Joomla\CMS\Access\Exception\NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $config = LegacyBootstrap::load()['config'];
        /** @var ImportModel $model */
        $model   = $this->getModel('Import', 'Administrator', ['ignore_request' => true]);
        $sources = $model->getSources();

        $type  = $this->input->post->getInt('source', 0);
        $batch = $this->input->post->getInt('batch', 0);
        $start = ($batch - 1) * ImportModel::BATCH;

        if (!isset($sources[$type]) || $batch < 0 || ($batch > 0 && $start >= $sources[$type])) {
            $this->setMessage(Text::_('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'), 'warning');

            return;
        }

        $model->import($type, $batch ? $start : 0, $batch ? ImportModel::BATCH : 0, $config);
        Actions::tell('import.run', [], ['source' => $model->getSourceName($type)]);
        $this->setMessage(strip_tags($batch ? Text::_('COM_UDDEIM_ADM_PARTIALIMPORTDONE') : Text::_('COM_UDDEIM_ADM_IMPORTDONE')));
    }
}
