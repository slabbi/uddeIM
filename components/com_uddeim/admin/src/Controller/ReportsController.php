<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Uddeim\Component\Uddeim\Administrator\Helper\Actions;
use Uddeim\Component\Uddeim\Administrator\Helper\Attachments;
use Uddeim\Component\Uddeim\Administrator\Helper\LegacyBootstrap;
use Uddeim\Component\Uddeim\Administrator\Helper\Reports;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/**
 * Actions on reported messages: change the status of the selected reports,
 * remove them, or delete the messages. Moved from the legacy code (admin.spamcontrol.php).
 */
class ReportsController extends BaseController
{
    private const LIST_URL = 'index.php?option=com_uddeim&view=reports';

    /** Open the selected reports again. */
    public function reopen(): void
    {
        $this->changeStatus(Reports::STATUS_NEW);
    }

    /** Show that somebody works on the selected reports. */
    public function start(): void
    {
        $this->changeStatus(Reports::STATUS_ACTIVE);
    }

    /** The selected reports need no more attention. */
    public function handle(): void
    {
        $this->changeStatus(Reports::STATUS_HANDLED);
    }

    /** Download an attachment of a reported message. */
    public function download(): void
    {
        $this->checkToken('get');
        $this->checkAccess();

        $legacy = LegacyBootstrap::load();
        $file   = $this->getModel('Reports', 'Administrator', ['ignore_request' => true])->getAttachment($this->input->getInt('id'), $legacy['config']);

        if (!$file) {
            throw new \Joomla\CMS\Access\Exception\NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        if (!Attachments::isSafeForAdministrator($file)) {
            $this->setRedirect(ReturnUrl::keep(self::LIST_URL), Text::sprintf('COM_UDDEIM_REPORTS_FILE_REFUSED', htmlspecialchars($file->filename, ENT_QUOTES, 'UTF-8')), 'warning');

            return;
        }

        Actions::tell('reports.download', [$file->fromid]);
        require_once $legacy['pathtouser'] . '/attachment.php';
        Attachments::send($file, uddeIMext2mime(pathinfo($file->filename, PATHINFO_EXTENSION)));
    }

    /** Deliver the selected messages that uddeIM holds. */
    public function deliver(): void
    {
        $ids = $this->selectedReports();

        if ($ids) {
            $legacy  = LegacyBootstrap::load();
            $held    = $this->getModel('Reports', 'Administrator', ['ignore_request' => true])->heldMessages($ids);
            $senders = Actions::sendersOfMessages($held);
            $count   = $this->getModel('Mcp', 'Administrator', ['ignore_request' => true])->deliver($held, $legacy['config']);
            $this->setMessage(Text::sprintf('COM_UDDEIM_MCP_N_DELIVERED', $count), $count ? 'message' : 'warning');

            if ($count) {
                Actions::tell('messages.deliver', $senders, ['number' => $count]);
            }
        }
    }

    /** Remove the selected reports; the messages stay. */
    public function removeReport(): void
    {
        $ids = $this->selectedReports();

        if ($ids) {
            $senders = Actions::sendersOfReports($ids);
            $count   = $this->getModel('Reports', 'Administrator', ['ignore_request' => true])->removeReports($ids);
            $this->setMessage(Text::sprintf('COM_UDDEIM_REPORTS_N_REMOVED', $count));
            Actions::tell('reports.remove', $senders, ['number' => $count]);
        }
    }

    /** Delete the reported messages and their reports. */
    public function deleteMessage(): void
    {
        $ids = $this->selectedReports();

        if ($ids) {
            $senders = Actions::sendersOfReports($ids);
            $count   = $this->getModel('Reports', 'Administrator', ['ignore_request' => true])->deleteMessages($ids);
            $this->setMessage(Text::sprintf('COM_UDDEIM_REPORTS_N_DELETED', $count, \count($ids)));
            Actions::tell('reports.deletemessages', $senders, ['number' => $count, 'reports' => \count($ids)]);
        }
    }

    /** Delete the reported message for every recipient, also for those who did not report it. */
    public function deleteForEveryone(): void
    {
        $ids = $this->selectedReports();

        if ($ids) {
            $legacy  = LegacyBootstrap::load();
            $senders = Actions::sendersOfReports($ids);
            [$recipients, $reports] = $this->getModel('Reports', 'Administrator', ['ignore_request' => true])->deleteForEveryone($ids, $legacy['config']);
            $this->setMessage(Text::sprintf('COM_UDDEIM_REPORTS_EVERYONE_DONE', $recipients, $reports));
            Actions::tell('reports.deleteforeveryone', $senders, ['number' => $recipients, 'reports' => $reports]);
        }
    }

    private function changeStatus(int $status): void
    {
        $ids = $this->selectedReports();

        if ($ids) {
            $legacy = LegacyBootstrap::load();
            $count  = $this->getModel('Reports', 'Administrator', ['ignore_request' => true])
                ->setStatus($ids, $status, (int) $this->app->getIdentity()->id, $legacy['config']);
            $this->setMessage(Text::sprintf('COM_UDDEIM_REPORTS_N_CHANGED', $count, Text::_('COM_UDDEIM_REPORTS_STATUS_' . Reports::STATUSES[$status])));

            if ($count) {
                $action = [Reports::STATUS_NEW => 'reopen', Reports::STATUS_ACTIVE => 'start', Reports::STATUS_HANDLED => 'handle'][$status];
                Actions::tell('reports.' . $action, Actions::sendersOfReports($ids), ['number' => $count]);
            }
        }
    }

    private function checkAccess(): void
    {
        if (!$this->app->getIdentity()->authorise('core.manage', 'com_uddeim')) {
            throw new \Joomla\CMS\Access\Exception\NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    /**
     * Checks shared by all actions: POST with a valid token, core.manage, and
     * every posted id is an existing report.
     *
     * @return int[]
     */
    private function selectedReports(): array
    {
        $this->setRedirect(ReturnUrl::keep(self::LIST_URL));
        $this->checkToken();
        $this->checkAccess();

        $posted = (array) $this->input->post->get('cid', [], 'array');
        $ids    = $this->getModel('Reports', 'Administrator', ['ignore_request' => true])->reportIds($posted);

        if (!$posted || \count($ids) !== \count(array_unique(array_map('intval', $posted)))) {
            $this->setMessage(Text::_('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'), 'warning');

            return [];
        }

        return $ids;
    }
}
