<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\Trashcan;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\View\MessageListHtmlView;

/** The trash can. This list has no filter, search, sorting or checkboxes. */
class HtmlView extends MessageListHtmlView
{
    protected const PAGE = 'trashcan';

    public function display($tpl = null)
    {
        $config = $this->config;

        if (!$this->isAllowed()) {
            $this->displayText(_UDDEADM_NOTRASHACCESS_NOT, $tpl);

            return;
        }

        $rows = $this->getModel()->getItems($config);

        if (!$rows) {
            $this->displayText(_UDDEIM_NOMESSAGES_TRASHCAN, $tpl);

            return;
        }

        $this->menu = $this->renderMenu(static::PAGE);
        $this->prepareList($rows);

        if ($config->TrashLifespanNote) {
            $this->notes[] = _UDDEIM_TRASHCAN_INFO_1 . (float) $config->TrashLifespan * 24 . _UDDEIM_TRASHCAN_INFO_2;
        }

        $this->footer = $this->renderFooter();
        $this->render($tpl);
    }

    /** The setting "trashrestriction": 0 = every user, 1 = special users, 2 = administrators. */
    private function isAllowed(): bool
    {
        $config = $this->config;
        $group  = $config->usergid;

        return match ((int) $config->trashrestriction) {
            0       => true,
            1       => \uddeIMisSpecial($group) || \uddeIMisSpecial2($group, $config),
            2       => \uddeIMisAdmin($group) || \uddeIMisAdmin2($group, $config),
            default => false,
        };
    }

    /**
     * id, userId (of the other user, 0 for a guest or the system), name (of the other user, escaped), unread, sent
     * (true = sent by this user, false = received), attachments (number), text (first words),
     * date (of deleting), user (HTML, the other user with an arrow for the direction), userStyle (attribute),
     * readStatus (HTML), actions (restore: url, label, icon). An icon is a file name, $this->icon() gives its address.
     */
    protected function prepareItem(object $row, string $pageQuery, string $listQuery): object
    {
        // A copy to myself counts as received.
        $sent   = $this->userId == $row->fromid && $this->userId != $row->toid;
        $userId = $sent ? $row->toid : $row->fromid;
        $name   = \uddeIMevaluateUsername($sent ? $row->toname : $row->fromname, $userId, $row->publicname);
        $isUser = !$row->systemflag;

        // A received system message shows its own sender. Only when that is the user, it links to the user.
        if ($row->systemflag && $this->userId == $row->toid) {
            $isUser = $row->systemmessage == $name;
            $name   = $row->systemmessage;
        }

        $name = $this->escapeName($name);
        $user = ($sent ? '&gt;' : '&lt;') . ' ' . $name;

        return (object) [
            'id'          => (int) $row->id,
            'userId'      => $isUser && ($sent ? $row->toname : $row->fromname) ? (int) $userId : 0,
            'name'        => $name,
            'unread'      => !$row->toread,
            'sent'        => $sent,
            'attachments' => $this->countAttachments($row),
            'text'        => $this->firstWords($row),
            'date'        => $this->formatDate($sent ? $row->totrashdateoutbox : $row->totrashdate),
            'user'        => $userId && $isUser ? $this->linkUser($userId, $user) : $user,
            'userStyle'   => \uddeIMgetStyleForThumb($this->config),
            'readStatus'  => $GLOBALS[$row->toread ? 'uddeicons_readpic' : 'uddeicons_unreadpic'],
            'actions'     => ['restore' => [
                'url'   => $this->link('restore', $pageQuery . '&messageid=' . $row->id),
                'label' => _UDDEIM_RESTORE,
                'icon'  => 'recycle.gif',
            ]],
        ];
    }
}
