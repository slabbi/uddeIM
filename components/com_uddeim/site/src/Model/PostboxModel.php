<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Model;

defined('_JEXEC') or die;

/** The conversations of one user: one row for each other user. The message limit counts the inbox. */
class PostboxModel extends InboxModel
{
    protected function countMessages($config): int
    {
        return \uddeIMgetPostboxCount(
            $this->getState('user.id'), 0, $this->getState('filter.user'), $this->getState('filter.unread'),
            $this->getState('filter.flagged'), $this->getSearch($config)
        );
    }

    /** @return object[] id and displayname of the other user, cnt, toread, readid, flagged, flagid and datum */
    public function getItems($config): array
    {
        return $this->selectWith('uddeIMselectPostbox', $config);
    }
}
