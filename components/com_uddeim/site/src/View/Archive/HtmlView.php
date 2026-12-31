<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\Archive;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\View\MessageListHtmlView;

/** The archive. */
class HtmlView extends MessageListHtmlView
{
    protected const PAGE = 'archive';
    protected const FORM_TASK = 'archivefork';
    protected const DELETE_TASK = 'archivetrash';

    /** @var string address that sends the checked messages to the user by e-mail, empty when that is off */
    public $exportUrl = '';

    /** @var string address that downloads the checked messages as a file, empty when that is off */
    public $downloadUrl = '';

    public function display($tpl = null)
    {
        if (!$this->config->allowarchive) {
            $this->displayText(_UDDEIM_ARCHIVENOTENABLED, $tpl);

            return;
        }

        if ($this->config->enabledownload) {
            $this->downloadUrl = $this->link('download', '&from=archive');

            if ($this->config->emailtrafficenabled) {
                $this->exportUrl = $this->link(
                    'archivedownload', '&limitstart=0&limit=' . $this->getModel()->getLimit($this->config)
                );
            }
        }

        parent::display($tpl);
    }

    protected function describeStorage(): string
    {
        return $this->describeLimit(
            $this->getModel()->getStored($this->config),
            $this->config->inboxlimit ? _UDDEIM_ARC_UNIVERSE_BOTH : _UDDEIM_ARC_UNIVERSE_ARC,
            _UDDEIM_ARC_SAVED_3
        );
    }

    /**
     * id, userId (of the sender, 0 for a guest or the system), name (of the sender, escaped), unread, flagged,
     * encrypted, attachments (number), url, origin (HTML, an icon or empty), text (first words), date,
     * user (HTML, the sender), userStyle (attribute), readStatus and flagStatus (HTML),
     * actions (forward, unarchive, delete: url, label, icon). An icon is a file name, $this->icon() gives its address.
     */
    protected function prepareItem(object $row, string $pageQuery, string $listQuery): object
    {
        $config    = $this->config;
        $encrypted = $this->isEncrypted($row);
        $message   = '&messageid=' . $row->id;
        $sender    = $this->escapeName($row->systemflag
            ? $row->systemmessage
            : \uddeIMevaluateUsername($row->fromname, $row->fromid, $row->publicname));

        $actions = [];
        if ($config->allowforwards) {
            $actions['forward'] = [
                'url'   => $this->link($encrypted ? 'forwardpass' : 'forward', $message),
                'label' => _UDDEIM_FORWARDLINK,
                'icon'  => 'forward.gif',
            ];
        }
        $actions['unarchive'] = [
            'url'   => $this->link('unarchive', $message . $listQuery),
            'label' => _UDDEIM_UNARCHIVE,
            'icon'  => 'unarchive.gif',
        ];
        $actions['delete'] = [
            'url'   => $this->pageLink('delete', $pageQuery . $message . $listQuery),
            'label' => _UDDEIM_DELETELINK,
            'icon'  => 'trash.gif',
        ];

        return (object) [
            'id'          => (int) $row->id,
            'userId'      => $row->fromname && $this->isFromUser($row) ? (int) $row->fromid : 0,
            'name'        => $sender,
            'unread'      => !$row->toread,
            'flagged'     => (bool) $row->flagged,
            'encrypted'   => $encrypted,
            'attachments' => $this->countAttachments($row),
            'url'         => $this->link($encrypted ? 'showpass' : 'show', $message),
            'origin'      => $this->describeOrigin($row),
            'text'        => $this->firstWords($row),
            'date'        => $this->formatDate($row->datum),
            'user'        => $row->fromid && $row->fromname && $this->isFromUser($row) ? $this->linkUser($row->fromid, $sender) : $sender,
            'userStyle'   => \uddeIMgetStyleForThumb($config),
            'readStatus'  => $GLOBALS[$row->toread ? 'uddeicons_readpic' : 'uddeicons_unreadpic'],
            'flagStatus'  => !$config->allowflagged ? '' : '<a href="'
                . $this->pageLink($row->flagged ? 'unflag' : 'flag', $message . $pageQuery) . '">'
                . $GLOBALS[$row->flagged ? 'uddeicons_flagged' : 'uddeicons_unflagged'] . '</a>',
            'actions'     => $actions,
        ];
    }

    /** Address of an action that returns to the archive. */
    private function pageLink(string $task, string $query): string
    {
        return \uddeIMsefRelToAbs('index.php?option=com_uddeim&task=' . $task . '&ret=archive&Itemid=' . $this->itemId . $query);
    }
}
