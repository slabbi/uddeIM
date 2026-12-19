<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;

class DisplayController extends BaseController
{
    public function rss(): void
    {
        $context = $this->loadLegacyContext();
        $plugin = \uddeIMcheckPlugin('rss');

        if ($plugin && $context['config']->enablerss) {
            include_once $plugin;

            if (\uddeIMcheckVersionPlugin('rss')) {
                $this->app->getDocument()->setMimeEncoding('application/xml');
                \uddeIMrssFeedPlugin($context['versionstring'], $context['userid'], $context['config']);
            }

            return;
        }

        $legacyEntry = JPATH_SITE . '/components/com_uddeim/uddeim.php';

        if (!is_file($legacyEntry)) {
            throw new \RuntimeException(
                $this->app->getLanguage()->_('JLIB_APPLICATION_ERROR_COMPONENT_NOT_FOUND'),
                404
            );
        }

        require $legacyEntry;
    }

    public function ajaxGetNewMessages(): void
    {
        $context = $this->loadLegacyContext();
        $accessError = \uddeIMcheckMailboxAccess($context['userid'], $context['config']);

        echo $accessError ?? \uddeIMgetUnreadMessageCount($context['userid']);
    }

    public function downloadInbox(): void
    {
        $this->downloadAttachment('downloadInbox');
    }

    public function downloadOutbox(): void
    {
        $this->downloadAttachment('downloadOutbox');
    }

    private function downloadAttachment(string $task): void
    {
        $context = $this->loadLegacyContext();
        $config = $context['config'];
        $attachmentsEnabled = \uddeIMloadAttachments($config);
        $accessError = \uddeIMcheckMailboxAccess($context['userid'], $config);

        if ($accessError !== null) {
            echo $accessError;

            return;
        }

        if ($attachmentsEnabled) {
            \uddeIMdownloadAttachments(
                $task,
                $context['userid'],
                $this->input->getInt('Itemid'),
                $this->input->getInt('messageid'),
                $this->input->getInt('fileid'),
                $config
            );
        }
    }

    private function loadLegacyContext(): array
    {
        global $versionstring;

        $GLOBALS['uddeim_isadmin'] = 0;
        $userPath = JPATH_SITE . '/components/com_uddeim';

        require_once $userPath . '/uddeimlib50.php';

        $adminPath = \uddeIMgetPath('admin');
        $userPath = \uddeIMgetPath('user');

        require_once $adminPath . '/admin.shared.php';
        require_once $userPath . '/bbparser.php';
        require_once $userPath . '/includes.php';
        require_once $userPath . '/includes.db.php';
        require_once $userPath . '/crypt.class.php';
        require_once $userPath . '/getpiclink.php';
        require $adminPath . '/config.class.php';

        $config = new \uddeimconfigclass();
        $userId = \uddeIMgetUserID();
        $userGroup = \uddeIMgetGID($userId);
        $config->userid = $userId;
        $config->usergid = $userGroup;
        $config->cbitemid = \uddeIMinitGetPicLink($config);

        \uddeIMcheckConfig($userPath, $adminPath, $config);
        \uddeIMloadLanguage($adminPath, $config);
        $config->flags = 0;

        return [
            'config' => $config,
            'userid' => $userId,
            'versionstring' => $versionstring,
        ];
    }
}
