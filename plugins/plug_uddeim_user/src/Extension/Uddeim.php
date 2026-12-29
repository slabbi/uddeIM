<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\User\Uddeim\Extension;

defined('_JEXEC') or die;

use Uddeim\Plugin\User\Uddeim\Helper\WelcomeMessage;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Event\User\AfterDeleteEvent;
use Joomla\CMS\Event\User\AfterSaveEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;
use Uddeim\Component\Uddeim\Site\Service\UserData;

/**
 * Removes the uddeIM data of a user after Joomla deleted the account.
 * Messages stay in the mailboxes of other users.
 * Optionally, new users get a welcome message.
 */
final class Uddeim extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    public static function getSubscribedEvents(): array
    {
        return ['onUserAfterDelete' => 'cleanUp', 'onUserAfterSave' => 'welcome'];
    }

    /** The first moment that a new user can log in: directly, or after the activation of the account. */
    public function welcome(AfterSaveEvent $event): void
    {
        $user = $event->getUser();

        if (!$event->getSavingResult() || empty($user['id']) || !$this->params->get('welcome', 0) || !ComponentHelper::isEnabled('com_uddeim')) {
            return;
        }

        try {
            $message = new WelcomeMessage($this->getDatabase());

            if ($event->getIsNew()) {
                $message->expect((int) $user['id']);
            }

            if (empty($user['block']) && trim((string) ($user['activation'] ?? '')) === '') {
                $message->send(
                    $this->getApplication()->bootComponent('com_uddeim')->getApi(),
                    (int) $user['id'],
                    trim((string) $this->params->get('welcometext', '')),
                    (string) $this->getApplication()->get('sitename')
                );
            }
        } catch (\Throwable $e) {
            // The registration goes on without the message.
            WelcomeMessage::logFault($e);
        }
    }

    public function cleanUp(AfterDeleteEvent $event): void
    {
        $userId = (int) ($event->getUser()['id'] ?? 0);

        if (!$event->getDeletingResult() || $userId <= 0) {
            return;
        }

        try {
            $data = new UserData($this->getDatabase());
            $data->removeSettings($userId);

            if ($this->params->get('mailbox', 1)) {
                $data->emptyMailbox($userId);
            }
        } catch (\Throwable $e) {
            // Joomla has already deleted the account; the check report of uddeIM still finds what is left.
            $this->loadLanguage();
            $this->getApplication()->enqueueMessage(Text::sprintf('PLG_USER_UDDEIM_FAILED', $userId), 'warning');
        }
    }
}
