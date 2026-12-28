<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\Outbox;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\View\MessageListHtmlView;

/** The outbox. */
class HtmlView extends MessageListHtmlView
{
    protected const PAGE = 'outbox';
    protected const FORM_TASK = 'outboxfork';
    protected const DELETE_TASK = 'outboxmuldelete';

    public function display($tpl = null)
    {
        $this->notes[] = _UDDEIM_OUTBOX_WARNING;

        if ($this->config->SentMessagesLifespanNote) {
            $this->notes[] = _UDDEIM_SENT_INFO_1 . $this->config->SentMessagesLifespan * 1 . _UDDEIM_SENT_INFO_2;
        }

        parent::display($tpl);
    }

    /**
     * id, userId (of the recipient, 0 for a guest), name (of the recipient, escaped), unread, delayed (waits for
     * approval), encrypted, attachments (number), url, origin (HTML, an icon or empty), text (first words), date,
     * user (HTML, the recipient), userStyle (attribute), readStatus (HTML),
     * actions (forward, recall, delete: url, label, icon). An icon is a file name, $this->icon() gives its address.
     */
    protected function prepareItem(object $row, string $pageQuery, string $listQuery): object
    {
        $encrypted = $this->isEncrypted($row);
        $message   = '&messageid=' . $row->id;
        $name      = $this->escapeName(\uddeIMevaluateUsername($row->toname, $row->toid, $row->publicname));

        $actions = [];
        if ($this->config->allowforwards) {
            $actions['forward'] = [
                'url'   => $this->link($encrypted ? 'forwardoutboxpass' : 'forwardoutbox', $message),
                'label' => _UDDEIM_FORWARDLINK,
                'icon'  => 'forward.gif',
            ];
        }
        // Only a message that is not read yet can be recalled.
        if (!$row->toread) {
            $actions['recall'] = [
                'url'   => $this->link($encrypted ? 'recallpass' : 'recall', $message),
                'label' => _UDDEIM_RECALL,
                'icon'  => 'restore.gif',
            ];
        }
        $actions['delete'] = [
            'url'   => $this->link('deletefromoutbox', $pageQuery . $message . $listQuery),
            'label' => _UDDEIM_DELETELINK,
            'icon'  => 'trash.gif',
        ];

        return (object) [
            'id'          => (int) $row->id,
            'userId'      => $row->toname ? (int) $row->toid : 0,
            'name'        => $name,
            'unread'      => !$row->toread,
            'delayed'     => (bool) $row->delayed,
            'encrypted'   => $encrypted,
            'attachments' => $this->countAttachments($row),
            'url'         => $this->link($encrypted ? 'showoutpass' : 'showout', $message),
            'origin'      => $this->describeOrigin($row),
            'text'        => $this->firstWords($row),
            'date'        => $this->formatDate($row->datum),
            'user'        => $row->toname ? $this->linkUser($row->toid, $name) : $name,
            'userStyle'   => \uddeIMgetStyleForThumb($this->config),
            'readStatus'  => $GLOBALS[
                $row->delayed ? 'uddeicons_delayedpic' : ($row->toread ? 'uddeicons_readpic' : 'uddeicons_sentunread')
            ],
            'actions'     => $actions,
        ];
    }
}
