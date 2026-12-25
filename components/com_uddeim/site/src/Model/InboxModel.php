<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Uddeim\Component\Uddeim\Site\Service\MessageSearch;

/**
 * The messages in the inbox of one user.
 *
 * State, set by the controller: user.id, filter.user (-1 = public users), filter.unread,
 * filter.flagged, list.sort (0-3), list.start and list.limit.
 */
class InboxModel extends BaseDatabaseModel
{
    private ?int $total = null;

    private MessageSearch|false|null $search = false;

    /** The search of the user, or null when searching is switched off. */
    public function getSearch($config): ?MessageSearch
    {
        if ($this->search === false) {
            $this->search = \uddeIMgetSearch($this->getState('user.id'), $config);
        }

        return $this->search;
    }

    /** Number of messages in the inbox that match the filter and the search. */
    public function getTotal($config): int
    {
        return $this->total ??= \uddeIMgetInboxCount(
            $this->getState('user.id'), $this->getState('filter.user'), $this->getState('filter.unread'),
            $this->getState('filter.flagged'), $this->getSearch($config)
        );
    }

    /** Number of stored messages that count for the message limit. */
    public function getStored($config): int
    {
        $userId = $this->getState('user.id');

        return $config->inboxlimit && $config->allowarchive
            ? \uddeIMgetInboxArchiveCount($userId)
            : \uddeIMgetInboxCount($userId);
    }

    /** First message of the page. Shows the page before when the last message of a page is gone. */
    public function getStart($config): int
    {
        $start = (int) $this->getState('list.start');

        return $start >= $this->getTotal($config) ? max(0, $start - $this->getLimit($config)) : $start;
    }

    public function getLimit($config): int
    {
        return (int) ($this->getState('list.limit') ?: $config->perpage);
    }

    /** @return object[] rows of #__uddeim with the name of the sender as "fromname" */
    public function getItems($config): array
    {
        return \uddeIMselectInbox(
            $this->getState('user.id'), $this->getStart($config), $this->getLimit($config), $config,
            $this->getState('filter.user'), $this->getState('filter.unread'), $this->getState('filter.flagged'),
            $this->getState('list.sort'), $this->getSearch($config)
        );
    }
}
