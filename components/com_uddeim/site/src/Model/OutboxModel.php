<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Model;

defined('_JEXEC') or die;

/** The messages in the outbox of one user. */
class OutboxModel extends MessageListModel
{
    protected function countMessages($config): int
    {
        return $this->countWith('uddeIMgetOutboxCount', $config);
    }

    public function getItems($config): array
    {
        return $this->selectWith('uddeIMselectOutbox', $config);
    }
}
