<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Uddeim\Component\Uddeim\Administrator\Helper\LegacyBootstrap;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/**
 * Actions of the Maintenance page. POST only, with a token, for users with
 * core.admin; each one returns to the Maintenance page, or its check report, with a message.
 */
class MaintenanceController extends BaseController
{
    private const PAGE_URL = 'index.php?option=com_uddeim&view=maintenance';

    /** Clean up after deleted users, fix trash dates and prune (was task=maintenance&act=trash). */
    public function repair(): void
    {
        $config = $this->allowed();
        [$users, $dates, $files] = $this->getModel('Maintenance', 'Administrator', ['ignore_request' => true])->repair($config);
        $this->setMessage(Text::sprintf('COM_UDDEIM_MAINTENANCE_REPAIR_DONE', $users, $dates, $files));
    }

    /** Delete expired messages (was task=maintenanceprune). */
    public function prune(): void
    {
        $config = $this->allowed();
        uddeIMdoPrune($config);
        $this->setMessage(_UDDEADM_PRUNE_DONE);
    }

    /** Delete expired file attachments (was task=filemaintenanceprune). */
    public function filePrune(): void
    {
        $config = $this->allowed();
        uddeIMdoFilePrune($config);
        $this->setMessage(_UDDEADM_FILEPRUNE_DONE);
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

        if (!$this->app->getIdentity()->authorise('core.admin', 'com_uddeim')) {
            throw new \Joomla\CMS\Access\Exception\NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        return LegacyBootstrap::load()['config'];
    }
}
