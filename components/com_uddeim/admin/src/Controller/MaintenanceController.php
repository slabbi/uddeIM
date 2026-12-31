<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Uddeim\Component\Uddeim\Administrator\Helper\Actions;
use Uddeim\Component\Uddeim\Administrator\Helper\Attachments;
use Uddeim\Component\Uddeim\Administrator\Helper\LegacyBootstrap;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;
use Uddeim\Component\Uddeim\Administrator\Model\MaintenanceModel;
use Uddeim\Component\Uddeim\Administrator\View\Maintenance\HtmlView;

/**
 * Actions of the Maintenance page. POST only, with a token, for users with
 * core.manage; each one returns to the Maintenance page, or its check report, with a message.
 */
class MaintenanceController extends BaseController
{
    private const PAGE_URL = 'index.php?option=com_uddeim&view=maintenance';

    /** Do the repairs chosen in the check report (was task=maintenance&act=trash, which did everything). */
    public function repair(): void
    {
        $config = $this->allowed();
        $this->setRedirect(ReturnUrl::keep(self::PAGE_URL . '&layout=check'));
        $chosen = array_intersect(MaintenanceModel::REPAIRS, (array) $this->input->post->get('repair', [], 'array'));

        if (!$chosen) {
            $this->setMessage(Text::_('COM_UDDEIM_REPAIR_NOTHING_SELECTED'), 'warning');

            return;
        }

        // "1,2,3" when only some of the users of a check were selected, '' for all.
        $only = array_map(
            static fn ($ids): array => array_map('intval', explode(',', (string) $ids)),
            array_filter((array) $this->input->post->get('only', [], 'array'), static fn ($ids): bool => \is_string($ids) && $ids !== '')
        );
        $done = $this->getModel('Maintenance', 'Administrator', ['ignore_request' => true])->repair($config, $chosen, $only);
        $lines = [];
        $repaired = [];

        foreach ($done as $name => $number) {
            $lines[] = Text::_('COM_UDDEIM_CHECK_' . strtoupper($name)) . ': ' . $number;

            if ($number) {
                $repaired[] = end($lines);
            }
        }

        $this->setMessage(Text::sprintf('COM_UDDEIM_REPAIR_DONE', implode('; ', $lines)));

        if ($repaired) {
            Actions::tell('maintenance.repair', [], ['result' => implode('; ', $repaired)]);
        }

        // The attachments of messages that are gone are left for that clean-up.
        if (($done['mailbox'] ?? 0) + ($done['others'] ?? 0) && uddeIMgetUnusedFiles($config)) {
            $this->app->enqueueMessage(Text::sprintf('COM_UDDEIM_REPAIR_ATTACHMENTS', Text::_('COM_UDDEIM_MAINTENANCE_FILEPRUNE_HEAD')), 'notice');
        }
    }

    /** Delete expired messages (was task=maintenanceprune). */
    public function prune(): void
    {
        $config = $this->allowed();
        uddeIMdoPrune($config);
        $this->setMessage(Text::_('COM_UDDEIM_ADM_PRUNE_DONE'));
        Actions::tell('maintenance.prune');
    }

    /** Delete expired file attachments (was task=filemaintenanceprune). */
    public function filePrune(): void
    {
        $config = $this->allowed();

        if (Attachments::isForeign()) {
            $this->setMessage(Text::_('COM_UDDEIM_ATTFOLDER_FOREIGN'), 'warning');

            return;
        }

        uddeIMdoFilePrune($config);
        $this->setMessage(Text::_('COM_UDDEIM_ADM_FILEPRUNE_DONE'));
        Actions::tell('maintenance.fileprune');
    }

    /** Enable the task plugin and create the missing scheduled tasks. */
    public function setupTasks(): void
    {
        $this->allowed();

        if (!HtmlView::maySetupTasks()) {
            throw new \Joomla\CMS\Access\Exception\NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        try {
            $this->getModel('Maintenance', 'Administrator', ['ignore_request' => true])->setupScheduledTasks();
            $this->setMessage(Text::_('COM_UDDEIM_TASKS_SETUP_DONE'));
            Actions::tell('maintenance.tasks');
        } catch (\RuntimeException $e) {
            $this->setMessage(Text::sprintf('COM_UDDEIM_TASKS_SETUP_FAILED', $e->getMessage()), 'error');
        }
    }

    /** Move the attachment files to another folder, or back to the standard folder (empty field). */
    public function moveAttachments(): void
    {
        $config = $this->allowed();
        $target = trim($this->input->post->getString('attachmentfolder', ''));

        try {
            // After a move to another server the files can already be there.
            if ($found = Attachments::adopt($target)) {
                $this->setMessage(Text::sprintf('COM_UDDEIM_ATTFOLDER_ADOPTED', $found[0], $found[1], Attachments::folder()));
                Actions::tell('maintenance.folder');

                return;
            }

            $moved = Attachments::move($target, !$config->unprotectdownloads);
            $this->setMessage(Text::sprintf('COM_UDDEIM_ATTFOLDER_MOVED', $moved, Attachments::folder()));
            Actions::tell('maintenance.folder');
        } catch (\RuntimeException $e) {
            $this->setMessage(Text::_($e->getMessage()), 'error');
        }
    }

    /** Confirm that no other site uses the folder of the attachments. */
    public function claimAttachments(): void
    {
        $this->allowed();

        if (Attachments::claim()) {
            $this->setMessage(Text::_('COM_UDDEIM_ATTFOLDER_CLAIMED'));
            Actions::tell('maintenance.folder');
        } else {
            $this->setMessage(Text::_('COM_UDDEIM_ATTFOLDER_MISSING'), 'error');
        }
    }

    /** Convert the affected database tables to the supported Unicode collation. */
    public function unicode(): void
    {
        $this->setRedirect(ReturnUrl::keep(self::PAGE_URL));

        if ($this->input->getMethod() !== 'POST') {
            throw new \Joomla\CMS\Access\Exception\NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this->allowed();
        $this->setRedirect(ReturnUrl::keep(self::PAGE_URL . '&layout=check'));

        if ($this->input->post->getString('confirm_unicode', '') !== '1') {
            $this->app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'warning');

            return;
        }

        require_once JPATH_ADMINISTRATOR . '/components/com_uddeim/UnicodeSchemaMigration.php';

        try {
            if (\UddeimUnicodeSchemaMigration::migrateOnline(uddeIMgetDatabase())) {
                $this->setMessage(Text::_('COM_UDDEIM_UNICODE_READY'));
                Actions::tell('maintenance.unicode');
            } else {
                $this->app->enqueueMessage(Text::_('COM_UDDEIM_UNICODE_BUSY'), 'warning');
            }
        } catch (\Throwable $e) {
            $this->app->enqueueMessage(Text::_('COM_UDDEIM_UNICODE_STOPPED'), 'warning');
        }
    }

    /** Token and access check shared by all actions; returns the uddeIM configuration. */
    private function allowed(): object
    {
        $this->setRedirect(ReturnUrl::keep(self::PAGE_URL));
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('core.manage', 'com_uddeim')) {
            throw new \Joomla\CMS\Access\Exception\NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        return LegacyBootstrap::load()['config'];
    }
}
