<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\Postbox;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\Service\OnlineStatus;
use Uddeim\Component\Uddeim\Site\View\InboxStatusTrait;
use Uddeim\Component\Uddeim\Site\View\MessageListHtmlView;

/** The list of conversations. */
class HtmlView extends MessageListHtmlView
{
    use InboxStatusTrait;

    protected const PAGE = 'postbox';
    protected const FORM_TASK = 'postboxfork';
    protected const DELETE_TASK = 'muldeletealluser';
    protected const SEARCH_BOXES = ['inbox', 'outbox'];

    public function display($tpl = null)
    {
        $this->notes = $this->describeLifespan();

        parent::display($tpl);
    }

    protected function getDeleteUrl(string $listQuery): string
    {
        return parent::getDeleteUrl('');
    }

    /** A row is a conversation, its id is the id of the other user. */
    protected function preload(array $rows): void
    {
        if ($this->config->showonline) {
            OnlineStatus::preload(array_column($rows, 'id'), $this->config);
        }
    }

    /**
     * One conversation: id (of the other user, 0 for public users), userId (the same, 0 for deleted users too), name
     * (the same as user), unread, flagged, count (messages), url, date,
     * user (name, escaped), picture (HTML, can be empty), userStyle (attribute), onlineStatus, readStatus and flagStatus (HTML),
     * actions (delete: url, label, icon). An icon is a file name, $this->icon() gives its address.
     */
    protected function prepareItem(object $row, string $pageQuery, string $listQuery): object
    {
        $config  = $this->config;
        $partner = '&recip=' . $row->id;
        $isUser  = $row->id && $row->displayname;
        $name    = $this->escapeName(
            (!$row->id ? \uddeIMgetSystemSenderName($this->userId) : null)
            ?? \uddeIMevaluateUsername($row->displayname, $row->id, null)
        );
        // Opens the conversation at one message.
        $linkTo = fn ($messageId, string $icon): string
            => '<a href="' . $this->link('postboxuser', $partner . '&ret=postboxuser#m' . $messageId) . '">' . $GLOBALS[$icon] . '</a>';

        return (object) [
            'id'           => (int) $row->id,
            'userId'       => $isUser ? (int) $row->id : 0,
            'name'         => $name,
            'unread'       => !$row->toread,
            'flagged'      => (bool) $row->flagged,
            'count'        => (int) $row->cnt,
            'url'          => $this->link('postboxuser', $partner),
            'date'         => $this->formatDate($row->datum),
            'user'         => $name,
            'picture'      => $isUser && $config->showcblink ? (string) \uddeIMgetPicOnly($row->id, $config, true) : '',
            'userStyle'    => \uddeIMgetStyleForThumb($config),
            'onlineStatus' => $isUser && $config->showonline
                ? $GLOBALS[OnlineStatus::isOnline((int) $row->id, $config) ? 'uddeicons_onlinepic' : 'uddeicons_offlinepic'] : '',
            'readStatus'   => $row->toread ? $GLOBALS['uddeicons_readpic'] : $linkTo($row->readid, 'uddeicons_unreadpic'),
            'flagStatus'   => !$config->allowflagged ? ''
                : $linkTo($row->flagid, $row->flagged ? 'uddeicons_flagged' : 'uddeicons_unflagged') . '<br />',
            'actions'      => ['delete' => [
                'url'   => $this->link('deletealluser', $pageQuery . $partner),
                'label' => _UDDEIM_DELETELINK,
                'icon'  => 'trash.gif',
            ]],
        ];
    }
}
