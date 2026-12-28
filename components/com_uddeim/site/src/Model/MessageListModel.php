<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Uddeim\Component\Uddeim\Site\Service\MessageSearch;

/**
 * Shared base for the message lists: one page of the messages in one box of one user.
 *
 * State, set by the controller: user.id, filter.user (-1 = public users), filter.unread,
 * filter.flagged, list.sort (0-3), list.start and list.limit.
 */
abstract class MessageListModel extends BaseDatabaseModel
{
    private ?int $total = null;

    private MessageSearch|false|null $search = false;

    /** Number of messages in the box that match the filter and the search. */
    abstract protected function countMessages($config): int;

    /** @return object[] rows of #__uddeim with the name of the other user as "fromname" or "toname" */
    abstract public function getItems($config): array;

    public function getTotal($config): int
    {
        return $this->total ??= $this->countMessages($config);
    }

    /** The search of the user, or null when searching is switched off. */
    public function getSearch($config): ?MessageSearch
    {
        if ($this->search === false) {
            $this->search = \uddeIMgetSearch($this->getState('user.id'), $config);
        }

        return $this->search;
    }

    /** First message of the page. Shows the last page when the messages of this page are gone. */
    public function getStart($config): int
    {
        $start = (int) $this->getState('list.start');
        $total = $this->getTotal($config);
        $limit = max(1, $this->getLimit($config));

        return $start >= $total ? $limit * intdiv(max(0, $total - 1), $limit) : $start;
    }

    public function getLimit($config): int
    {
        return (int) ($this->getState('list.limit') ?: $config->perpage);
    }

    /**
     * Result of a function that counts the messages of a user with the filter and the search.
     *
     * @param mixed ...$more further arguments, for a filter that only this box has
     */
    protected function countWith(callable $count, $config, ...$more): int
    {
        return $count(
            $this->getState('user.id'), $this->getState('filter.user'), $this->getState('filter.unread'),
            $this->getState('filter.flagged'), $this->getSearch($config), ...$more
        );
    }

    /** Result of a function that selects one page of the messages of a user with the filter and the search. */
    protected function selectWith(callable $select, $config, ...$more): array
    {
        return $select(
            $this->getState('user.id'), $this->getStart($config), $this->getLimit($config), $config,
            $this->getState('filter.user'), $this->getState('filter.unread'), $this->getState('filter.flagged'),
            $this->getState('list.sort'), $this->getSearch($config), ...$more
        );
    }
}
