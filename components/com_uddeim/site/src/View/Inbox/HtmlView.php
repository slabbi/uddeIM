<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\Inbox;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\View\InboxStatusTrait;
use Uddeim\Component\Uddeim\Site\View\MessageListHtmlView;

/** The inbox. */
class HtmlView extends MessageListHtmlView
{
    use InboxStatusTrait;

    protected const PAGE = 'inbox';
    protected const FORM_TASK = 'inboxfork';
    protected const DELETE_TASK = 'muldelete';

    public function display($tpl = null)
    {
        $this->notes = $this->describeLifespan();

        parent::display($tpl);
    }

    /**
     * id, userId (of the sender, 0 for a guest or the system), name (of the sender, escaped), unread, flagged,
     * encrypted, attachments (number), url, origin (HTML, an icon or empty), text (first words), date,
     * user (HTML, the sender), userStyle (attribute), readStatus and flagStatus (HTML),
     * actions (forward, archive, delete: url, label, icon). An icon is a file name, $this->icon() gives its address.
     */
    protected function prepareItem(object $row, string $pageQuery, string $listQuery): object
    {
        $config    = $this->config;
        $encrypted = $this->isEncrypted($row);
        $message   = '&messageid=' . $row->id;
        $flag      = $row->flagged ? 'unflag' : 'flag';

        // A system message shows its own sender. Only when that is the user, it links to the user.
        $name   = \uddeIMevaluateUsername($row->fromname, $row->fromid, $row->publicname);
        $isUser = $row->fromid && $row->fromname && (!$row->systemflag || $row->systemmessage == $name);
        $sender = $this->escapeName($row->systemflag ? $row->systemmessage : $name);

        // The list beside the open message shows the same kind of messages.
        $kind = \uddeIMmailboxListQuery(['filter_kind' => (int) $this->getModel()->getState('filter.kind')]);

        $actions = [];
        if ($config->allowforwards) {
            $actions['forward'] = [
                'url'   => $this->link($encrypted ? 'forwardpass' : 'forward', $message),
                'label' => _UDDEIM_FORWARDLINK,
                'icon'  => 'forward.gif',
            ];
        }
        if ($config->allowarchive && $row->toread) {
            $actions['archive'] = [
                'url'   => $this->link('archivemessage', $pageQuery . $message),
                'label' => _UDDEIM_STORE,
                'icon'  => 'archive.gif',
            ];
        }
        $actions['delete'] = [
            'url'   => $this->link('delete', $pageQuery . $message . $listQuery),
            'label' => _UDDEIM_DELETELINK,
            'icon'  => 'trash.gif',
        ];

        return (object) [
            'id'          => (int) $row->id,
            'userId'      => $isUser ? (int) $row->fromid : 0,
            'name'        => $sender,
            'unread'      => !$row->toread,
            'flagged'     => (bool) $row->flagged,
            'encrypted'   => $encrypted,
            'attachments' => $this->countAttachments($row),
            'url'         => $this->link($encrypted ? 'showpass' : 'show', $message . $kind),
            'origin'      => $this->describeOrigin($row),
            'text'        => $this->firstWords($row),
            'date'        => $this->formatDate($row->datum),
            'user'        => $isUser ? $this->linkUser($row->fromid, $sender) : $sender,
            'userStyle'   => \uddeIMgetStyleForThumb($config),
            'readStatus'  => \uddeIMreadStatusLink((int) $row->id, (bool) $row->toread, $this->itemId),
            'flagStatus'  => !$config->allowflagged ? '' : "<a href='javascript:uddeIMflgSwitch(\"" . $flag . '","' . $row->id
                . "\");'>" . $GLOBALS[$row->flagged ? 'uddeicons_flagged' : 'uddeicons_unflagged'] . '</a><br />',
            'actions'     => $actions,
        ];
    }
}
