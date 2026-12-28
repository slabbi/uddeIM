<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Module\ModernInbox\Site\Dispatcher;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Uddeim\Component\Uddeim\Site\Service\Fault;

/**
 * A link to the inbox of uddeIM with the number of unread messages.
 */
final class Dispatcher extends AbstractModuleDispatcher
{
    /** The link is on the page once, also when several of these modules are published. */
    private static bool $shown = false;

    /**
     * false (no output, so no module title either) for everyone who has no inbox in the Modern template.
     */
    protected function getLayoutData(): array|false
    {
        $inbox = self::$shown ? null : $this->getInbox();
        if (!$inbox) {
            return false;
        }
        self::$shown = true;

        return parent::getLayoutData() + $inbox;
    }

    /**
     * inboxUrl, unread and config (the settings of uddeIM). The API decides who may see them: no guests, and no blocked, locked or banned users.
     */
    private function getInbox(): ?array
    {
        $app  = $this->getApplication();
        $user = $app->getIdentity();
        $file = JPATH_SITE . '/components/com_uddeim/uddeim.api.php';
        if (!$user || $user->guest || $app->getDocument()->getType() !== 'html'
            || !ComponentHelper::isEnabled('com_uddeim') || !is_readable($file)) {
            return null;
        }

        try {
            require_once $file;
            $api = new \uddeIMAPI();
            if (!method_exists($api, 'getInboxSummary')) {
                return null;
            }
            $summary = $api->getInboxSummary(1);

            // The inbox can open without the notices of the forum.
            if ($summary && \function_exists('uddeIMgetInboxKind') && $kind = \uddeIMgetInboxKind()) {
                $summary['unread']   = \uddeIMgetInboxCount((int) $user->id, 0, true, 0, null, $kind);
                $summary['inboxUrl'] = $api->getLinkToBox('inbox', 2);
            }

            return $summary ? ['inboxUrl' => $summary['inboxUrl'], 'unread' => $summary['unread'], 'config' => $api->getConfiguration()] : null;
        } catch (\Throwable $error) {
            // The page must keep working without the module. The reason is in the log of uddeIM.
            if (class_exists(Fault::class)) {
                Fault::log($error, 'mod_uddeimmodern');
            }

            return null;
        }
    }
}
