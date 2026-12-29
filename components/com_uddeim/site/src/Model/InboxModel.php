<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Model;

defined('_JEXEC') or die;

/** The messages in the inbox of one user. State filter.kind: 0 = all, 1 = without the notices of the forum, 2 = only these. */
class InboxModel extends MessageListModel
{
    protected function countMessages($config): int
    {
        return $this->countWith('uddeIMgetInboxCount', $config, (int) $this->getState('filter.kind'));
    }

    public function getItems($config): array
    {
        return $this->selectWith('uddeIMselectInbox', $config, (int) $this->getState('filter.kind'));
    }

    /** Number of stored messages that count for the message limit. Without a limit for the inbox: the messages that the inbox opens with. */
    public function getStored($config): int
    {
        $userId = $this->getState('user.id');

        return $config->inboxlimit ? \uddeIMgetLimitCount($userId, $config) : \uddeIMgetInboxCount($userId, 0, 0, 0, null, \uddeIMgetInboxKind());
    }
}
