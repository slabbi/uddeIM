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
use Joomla\Database\ParameterType;
use Joomla\Event\SubscriberInterface;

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
            $this->removeSettings($userId);
            $this->removeReferences($userId);

            if ($this->params->get('mailbox', 1)) {
                $this->emptyMailbox($userId);
            }
        } catch (\Throwable $e) {
            // Joomla has already deleted the account; the check report of uddeIM still finds what is left.
            $this->loadLanguage();
            $this->getApplication()->enqueueMessage(Text::sprintf('PLG_USER_UDDEIM_FAILED', $userId), 'warning');
        }
    }

    /** Settings, blocks and contact lists of the user. */
    private function removeSettings(int $userId): void
    {
        $db = $this->getDatabase();

        foreach ([['#__uddeim_emn', 'userid'], ['#__uddeim_blocks', 'blocker'], ['#__uddeim_blocks', 'blocked'], ['#__uddeim_userlists', 'userid']] as [$table, $column]) {
            $query = $db->getQuery(true)
                ->delete($db->quoteName($table))
                ->where($db->quoteName($column) . ' = :userid')
                ->bind(':userid', $userId, ParameterType::INTEGER);

            // A list for other users too stays in use without its owner.
            if ($table === '#__uddeim_userlists') {
                $query->where($db->quoteName('global') . ' = 0');
            }

            $db->setQuery($query)->execute();
        }

        // What an administrator chose for the page Statistics.
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__user_profiles'))
            ->where([$db->quoteName('user_id') . ' = :userid', $db->quoteName('profile_key') . ' = ' . $db->quote('uddeim.statistics')])
            ->bind(':userid', $userId, ParameterType::INTEGER);
        $db->setQuery($query)->execute();
    }

    /** The user in the forwarding and the contact lists of others. */
    private function removeReferences(int $userId): void
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__uddeim_emn'))
            ->set([$db->quoteName('autoforward') . ' = 0', $db->quoteName('autoforwardid') . ' = 0'])
            ->where($db->quoteName('autoforwardid') . ' = :userid')
            ->bind(':userid', $userId, ParameterType::INTEGER);
        $db->setQuery($query)->execute();

        // The members of a list are stored as "1,2,3".
        $like  = '%' . $userId . '%';
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'userids']))
            ->from($db->quoteName('#__uddeim_userlists'))
            ->where($db->quoteName('userids') . ' LIKE :userid')
            ->bind(':userid', $like);

        foreach ($db->setQuery($query)->loadObjectList() as $list) {
            $members = explode(',', $list->userids);
            $left    = array_filter($members, static fn (string $id): bool => (int) $id !== $userId);

            if (\count($left) !== \count($members)) {
                $list->userids = implode(',', $left);
                $db->updateObject('#__uddeim_userlists', $list, 'id');
            }
        }
    }

    /**
     * Empty the mailbox of the user. A message has one record for the sender and
     * the recipient, so only the side of this user goes to the trash, with an old
     * date. The normal clean-up deletes the record when the other side is in the
     * trash too. Messages that no other user has are deleted now.
     */
    private function emptyMailbox(int $userId): void
    {
        $db = $this->getDatabase();

        foreach ([['toid', 'fromid', 'totrash', 'totrashdate'], ['fromid', 'toid', 'totrashoutbox', 'totrashdateoutbox']] as [$own, $other, $flag, $date]) {
            $users = $db->getQuery(true)->select($db->quoteName('id'))->from($db->quoteName('#__users'));
            $query = $db->getQuery(true)
                ->delete($db->quoteName('#__uddeim'))
                ->where([$db->quoteName($own) . ' = :userid', $db->quoteName($other) . ' NOT IN (' . $users . ')'])
                ->bind(':userid', $userId, ParameterType::INTEGER);
            $db->setQuery($query)->execute();

            $query = $db->getQuery(true)
                ->update($db->quoteName('#__uddeim'))
                ->set([$db->quoteName($flag) . ' = 1', $db->quoteName($date) . ' = 1'])
                ->where($db->quoteName($own) . ' = :userid')
                ->bind(':userid', $userId, ParameterType::INTEGER);
            $db->setQuery($query)->execute();
        }

        // Reports made by the user have a copy of messages from this mailbox.
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__uddeim_spam'))
            ->where($db->quoteName('toid') . ' = :userid')
            ->bind(':userid', $userId, ParameterType::INTEGER);
        $db->setQuery($query)->execute();
    }
}
