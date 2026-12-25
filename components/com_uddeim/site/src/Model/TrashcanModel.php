<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Model;

defined('_JEXEC') or die;

/** The deleted messages of one user, received and sent, that can still be restored. */
class TrashcanModel extends MessageListModel
{
    private ?float $deletedSince = null;

    protected function countMessages($config): int
    {
        return \uddeIMgetTrashcanCount($this->getState('user.id'), $this->getDeletedSince($config));
    }

    public function getItems($config): array
    {
        return $this->getTotal($config) > 0 ? \uddeIMselectTrashcan(
            $this->getState('user.id'), $this->getDeletedSince($config),
            $this->getStart($config), $this->getLimit($config), $config
        ) : [];
    }

    /** Time stamp: messages deleted before this moment are gone. */
    private function getDeletedSince($config): float
    {
        return $this->deletedSince ??= \uddetime($config->timezone) - (float) $config->TrashLifespan * 86400;
    }
}
