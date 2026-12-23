<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Uddeim\Component\Uddeim\Administrator\Helper\LegacyBootstrap;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/**
 * Actions of spam control: remove the selected reports, or delete the
 * reported messages. Moved from the legacy code (admin.spamcontrol.php).
 */
class SpamcontrolController extends BaseController
{
    private const LIST_URL = 'index.php?option=com_uddeim&view=spamcontrol';

    /** Remove the selected reports; the messages stay. */
    public function removeReport(): void
    {
        $ids = $this->selectedReports();

        if ($ids) {
            $count = $this->getModel('Spamcontrol', 'Administrator', ['ignore_request' => true])->removeReports($ids);
            $this->setMessage(Text::sprintf('COM_UDDEIM_SPAMCONTROL_N_REMOVED', $count));
        }
    }

    /** Delete the reported messages and their reports. */
    public function deleteMessage(): void
    {
        $ids = $this->selectedReports();

        if ($ids) {
            $count = $this->getModel('Spamcontrol', 'Administrator', ['ignore_request' => true])->deleteMessages($ids);
            $this->setMessage(Text::sprintf('COM_UDDEIM_SPAMCONTROL_N_DELETED', $count, \count($ids)));
        }
    }

    /** Delete the reported message for every recipient, also for those who did not report it. */
    public function deleteForEveryone(): void
    {
        $ids = $this->selectedReports();

        if ($ids) {
            $legacy = LegacyBootstrap::load();
            [$recipients, $reports] = $this->getModel('Spamcontrol', 'Administrator', ['ignore_request' => true])->deleteForEveryone($ids, $legacy['config']);
            $this->setMessage(Text::sprintf('COM_UDDEIM_SPAMCONTROL_EVERYONE_DONE', $recipients, $reports));
        }
    }

    /**
     * Checks shared by all actions: POST with a valid token, core.admin, and
     * every posted id is an existing report.
     *
     * @return int[]
     */
    private function selectedReports(): array
    {
        $this->setRedirect(ReturnUrl::keep(self::LIST_URL));
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('core.admin', 'com_uddeim')) {
            throw new \Joomla\CMS\Access\Exception\NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $posted = (array) $this->input->post->get('cid', [], 'array');
        $ids    = $this->getModel('Spamcontrol', 'Administrator', ['ignore_request' => true])->reportIds($posted);

        if (!$posted || \count($ids) !== \count(array_unique(array_map('intval', $posted)))) {
            $this->setMessage(Text::_('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'), 'warning');

            return [];
        }

        return $ids;
    }
}
