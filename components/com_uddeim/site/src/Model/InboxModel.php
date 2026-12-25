<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Model;

defined('_JEXEC') or die;

/** The messages in the inbox of one user. */
class InboxModel extends MessageListModel
{
    protected function countMessages($config): int
    {
        return $this->countWith('uddeIMgetInboxCount', $config);
    }

    public function getItems($config): array
    {
        return $this->selectWith('uddeIMselectInbox', $config);
    }

    /** Number of stored messages that count for the message limit. */
    public function getStored($config): int
    {
        $userId = $this->getState('user.id');

        return $config->inboxlimit && $config->allowarchive
            ? \uddeIMgetInboxArchiveCount($userId)
            : \uddeIMgetInboxCount($userId);
    }
}
