<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;

/**
 * One received or sent message of one user. Messages in the trash can are not found.
 *
 * State, set by the controller: user.id, message.id and message.sent (true for a message from the outbox).
 */
class MessageModel extends BaseDatabaseModel
{
    /** @return object|null row of #__uddeim with the name of the other user as "fromname" or "toname" */
    public function getItem($config): ?object
    {
        return $this->select($this->getState('message.sent'), (int) $this->getState('message.id'), $config);
    }

    /** The message that this message answers, null when it is deleted. */
    public function getOriginal(object $item, $config): ?object
    {
        return $this->select(!$this->isOriginalReceived($item), (int) $item->replyid, $config);
    }

    /** The answer to a sent message is received and the other way around. A copy to the user is always received. */
    public function isOriginalReceived(object $item): bool
    {
        return $this->getState('message.sent') || $item->toid == $item->fromid;
    }

    /** @return object[] answers to this message: id, fromid, toid and cryptmode */
    public function getReplies(object $item): array
    {
        return \uddeIMselectMessageReplies(
            $item->id, $this->getState('message.sent') ? 'inbox' : 'outbox', $this->getState('user.id')
        );
    }

    /** Number of stored messages that count for the message limit. */
    public function getStored($config): int
    {
        $userId = $this->getState('user.id');

        return $config->allowarchive ? \uddeIMgetInboxArchiveCount($userId) : \uddeIMgetInboxCount($userId);
    }

    public function markAsRead(): void
    {
        \uddeIMupdateToread($this->getState('user.id'), (int) $this->getState('message.id'), 1);
    }

    private function select(bool $sent, int $messageId, $config): ?object
    {
        $select = $sent ? 'uddeIMselectOutboxMessage' : 'uddeIMselectInboxMessage';

        return $select($this->getState('user.id'), $messageId, $config, 0)[0] ?? null;
    }
}
