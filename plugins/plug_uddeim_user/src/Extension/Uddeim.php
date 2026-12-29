<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\User\Uddeim\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Event\User\AfterDeleteEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;
use Uddeim\Component\Uddeim\Site\Service\UserData;

/**
 * Removes the uddeIM data of a user after Joomla deleted the account.
 * Messages stay in the mailboxes of other users.
 */
final class Uddeim extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    public static function getSubscribedEvents(): array
    {
        return ['onUserAfterDelete' => 'cleanUp'];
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
