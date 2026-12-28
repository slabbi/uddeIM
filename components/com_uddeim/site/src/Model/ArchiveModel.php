<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Model;

defined('_JEXEC') or die;

/** The messages in the archive of one user. */
class ArchiveModel extends MessageListModel
{
    protected function countMessages($config): int
    {
        return $this->countWith('uddeIMgetArchiveCount', $config);
    }

    public function getItems($config): array
    {
        return $this->selectWith('uddeIMselectArchive', $config);
    }

    /** Number of stored messages that count for the message limit. */
    public function getStored($config): int
    {
        return \uddeIMgetLimitCount($this->getState('user.id'), $config);
    }
}
