<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Model;

defined('_JEXEC') or die;

/**
 * The messages between one user and one other user, in both directions.
 *
 * Extra state: conversation.partner, the id of the other user, 0 for all public users.
 */
class ConversationModel extends InboxModel
{
    protected function countMessages($config): int
    {
        return \uddeIMgetPostboxUserCount(
            $this->getState('user.id'), $this->getState('conversation.partner'), $this->getState('filter.user'),
            $this->getState('filter.unread'), $this->getState('filter.flagged'), $this->getSearch($config)
        );
    }

    /** @return object[] rows of #__uddeim with the names of both users as "fromname" and "toname" */
    public function getItems($config): array
    {
        return \uddeIMselectPostboxUser(
            $this->getState('user.id'), $this->getState('conversation.partner'), $this->getStart($config),
            $this->getLimit($config), $config, $this->getState('filter.user'), $this->getState('filter.unread'),
            $this->getState('filter.flagged'), $this->getSearch($config)
        );
    }
}
