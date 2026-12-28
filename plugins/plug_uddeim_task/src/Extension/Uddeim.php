<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\Task\Uddeim\Extension;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Event\SubscriberInterface;

defined('_JEXEC') or die;

/**
 * Scheduled tasks for uddeIM: clean up old messages (and send the reminder
 * e-mails for unread messages), and remove attachments nobody uses anymore.
 * The rules come from the uddeIM settings, the same as for the clean-up that
 * starts when a mailbox is opened.
 */
final class Uddeim extends CMSPlugin implements SubscriberInterface
{
    use TaskPluginTrait;

    private const TASKS_MAP = [
        'uddeim.messages' => [
            'langConstPrefix' => 'PLG_TASK_UDDEIM_MESSAGES',
            'method'          => 'messages',
        ],
        'uddeim.files' => [
            'langConstPrefix' => 'PLG_TASK_UDDEIM_FILES',
            'method'          => 'files',
        ],
    ];

    protected $autoloadLanguage = true;

    public static function getSubscribedEvents(): array
    {
        return [
            'onTaskOptionsList'    => 'advertiseRoutines',
            'onExecuteTask'        => 'standardRoutineHandler',
            'onContentPrepareForm' => 'enhanceTaskItemForm',
        ];
    }

    private function messages(ExecuteTaskEvent $event): int
    {
        $config = $this->uddeim();

        if ($config === null) {
            return Status::KNOCKOUT;
        }

        uddeIMdoPrune($config);

        // From the command line Joomla only knows the address of the site with --live-site
        // or $live_site in configuration.php; without it the e-mails would link nowhere.
        if (Uri::getInstance(Uri::root())->getHost() === 'joomla.invalid') {
            $this->logTask('uddeIM reminder e-mails skipped: unknown site address, run the command with --live-site', 'warning');
        } else {
            // This runs once a day by default, so it sends more e-mails than a visit to the inbox.
            uddeIMreminderDispatch(uddeIMgetItemid($config), $config, 100);
        }

        $this->logTask('uddeIM messages cleaned up');

        return Status::OK;
    }

    private function files(ExecuteTaskEvent $event): int
    {
        $config = $this->uddeim();

        if ($config === null) {
            return Status::KNOCKOUT;
        }

        uddeIMdoFilePrune($config);
        $this->logTask('uddeIM attachments cleaned up');

        return Status::OK;
    }

    /**
     * Loads the uddeIM functions and settings in the same way as the uddeIM API.
     */
    private function uddeim(): ?object
    {
        $api = JPATH_SITE . '/components/com_uddeim/uddeim.api.php';

        if (!is_file($api)) {
            $this->logTask('uddeIM is not installed', 'warning');

            return null;
        }

        require_once $api;

        return (new \uddeIMAPI())->config;
    }
}
