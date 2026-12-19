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

    public function saveemn(): void
    {
        $this->saveUserPreferences('saveemn');
    }

    public function saveresponderemn(): void
    {
        $this->saveUserPreferences('saveresponderemn');
    }

    public function saveforwardemn(): void
    {
        $this->saveUserPreferences('saveforwardemn');
    }

    public function saveuseremn(): void
    {
        $this->saveUserPreferences('saveuseremn');
    }

    private function saveUserPreferences(string $task): void
    {
        $context = $this->loadLegacyContext();
        $config = $context['config'];
        $userId = $context['userid'];
        $accessError = \uddeIMcheckMailboxAccess($userId, $config);

        if ($accessError !== null) {
            echo $accessError;

            return;
        }

        $itemId = \uddeIMresolveMailboxItemid($this->input, $config);
        \uddeIMrequireFormToken($itemId);
        $post = $this->input->post;

        match ($task) {
            'saveemn' => \uddeIMsaveEMN(
                $userId, $itemId, $post->getInt('emailradio', 0), $post->getInt('emailreplycheck', 0), $config
            ),
            'saveresponderemn' => \uddeIMsaveAutoresponderEMN(
                $userId, $itemId, strip_tags(\uddeIMinputString($post, 'autorespondertext', '')),
                \uddeIMinputString($post, 'autorespondercheck', 0), $config
            ),
            'saveforwardemn' => \uddeIMsaveAutoforwardEMN(
                $userId, $itemId, $post->getInt('autoforwardid', 0), $post->getInt('autoforwardcheck', 0), $config
            ),
            'saveuseremn' => \uddeIMsaveUserEMN(
                $userId, $itemId, $post->getInt('popupcheck', 0), $post->getInt('publiccheck', 0), $config
            ),
        };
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
