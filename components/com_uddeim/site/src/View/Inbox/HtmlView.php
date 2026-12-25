<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\Inbox;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\View\MessageListHtmlView;

/** The inbox. */
class HtmlView extends MessageListHtmlView
{
    protected const PAGE = 'inbox';
    protected const FORM_TASK = 'inboxfork';
    protected const DELETE_TASK = 'muldelete';

    public function display($tpl = null)
    {
        $config = $this->config;

        if ($config->ReadMessagesLifespanNote) {
            $this->notes[] = _UDDEIM_READ_INFO_1 . $config->ReadMessagesLifespan * 1 . _UDDEIM_READ_INFO_2;
        }
        if ($config->UnreadMessagesLifespanNote) {
            $this->notes[] = _UDDEIM_UNREAD_INFO_1 . $config->UnreadMessagesLifespan * 1 . _UDDEIM_UNREAD_INFO_2;
        }

        parent::display($tpl);
    }

    protected function describeStorage(): string
    {
        $config = $this->config;
        $stored = $this->getModel()->getStored($config);

        if ($config->inboxlimit) {
            return $this->describeLimit(
                $stored, $config->allowarchive ? _UDDEIM_ARC_UNIVERSE_BOTH : _UDDEIM_ARC_UNIVERSE_INBOX, _UDDEIM_INBOX_LIMIT_4
            );
        }

        // Without a limit for the inbox, only the archive has one.
        return _UDDEIM_INBOX_LIMIT_1 . ' ' . $stored . ' '
            . ($stored == 1 ? _UDDEIM_INBOX_LIMIT_2_SINGULAR : _UDDEIM_INBOX_LIMIT_2) . ' ' . _UDDEIM_ARC_UNIVERSE_INBOX . '.';
    }

    /**
     * id, unread, flagged, encrypted, attachments (number), url, text (first words), date,
     * user (HTML, the sender), userStyle (attribute), readStatus and flagStatus (HTML),
     * actions (forward, archive, delete: url, label, icon). An icon is a file name, $this->icon() gives its address.
     */
    protected function prepareItem(object $row, string $pageQuery, string $listQuery): object
    {
        $config    = $this->config;
        $encrypted = $this->isEncrypted($row);
        $message   = '&messageid=' . $row->id;
        $flag      = $row->flagged ? 'unflag' : 'flag';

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
            'unread'      => !$row->toread,
            'flagged'     => (bool) $row->flagged,
            'encrypted'   => $encrypted,
            'attachments' => $this->countAttachments($row),
            'url'         => $this->link($encrypted ? 'showpass' : 'show', $message),
            'text'        => $this->firstWords($row),
            'date'        => $this->formatDate($row->datum),
            'user'        => $this->describeSender($row),
            'userStyle'   => \uddeIMgetStyleForThumb($config),
            'readStatus'  => \uddeIMreadStatusLink((int) $row->id, (bool) $row->toread, $this->itemId),
            'flagStatus'  => !$config->allowflagged ? '' : "<a href='javascript:uddeIMflgSwitch(\"" . $flag . '","' . $row->id
                . "\");'>" . $GLOBALS[$row->flagged ? 'uddeicons_flagged' : 'uddeicons_unflagged'] . '</a><br />',
            'actions'     => $actions,
        ];
    }

    private function describeSender(object $row): string
    {
        $name = \uddeIMevaluateUsername($row->fromname, $row->fromid, $row->publicname);

        // A system message shows its own sender. Only when that is the user, it links to the user.
        $isUser = !$row->systemflag || $row->systemmessage == $name;
        $sender = (string) ($row->systemflag ? $row->systemmessage : $name);

        return $row->fromid && $row->fromname && $isUser ? $this->linkUser($row->fromid, $sender) : $sender;
    }
}
