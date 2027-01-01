<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\Conversation;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\View\InboxStatusTrait;
use Uddeim\Component\Uddeim\Site\View\MessageListHtmlView;

/** All messages between the user and one other user. This page has no filter and no sorting. */
class HtmlView extends MessageListHtmlView
{
    use InboxStatusTrait;

    protected const PAGE = 'postboxuser';
    protected const FORM_TASK = 'inboxfork';
    protected const DELETE_TASK = 'mulpostboxdelete';

    /** @var int id of the other user, 0 for all public users */
    public $partnerId = 0;

    /** @var string name of the other user */
    public $partnerName = '';

    /** @var string address that blocks the other user, empty when that is not possible */
    public $blockUrl = '';

    public function display($tpl = null)
    {
        /** @var \Uddeim\Component\Uddeim\Site\Model\ConversationModel $model */
        $model  = $this->getModel();
        $config = $this->config;
        $state  = $model->getState();
        $total  = $model->getTotal($config);
        $search = $model->getSearch($config);
        $filter = [$state->get('filter.user'), $state->get('filter.unread'), $state->get('filter.flagged')];

        $this->partnerId = (int) $state->get('conversation.partner');
        $partner = '&recip=' . $this->partnerId;

        $status = $this->describeStorage();
        $rows   = $model->getItems($config);

        $this->menu = $this->renderMenu('inbox', 'postbox');
        $this->searchBar = $this->capture(
            'uddeIMprintSearch', $search, static::PAGE, $this->itemId, $total, $partner, ['inbox', 'outbox'], $this->partnerId, $config
        );

        if (!$rows) {
            $this->emptyMessage = $this->capture(
                'uddeIMshowNoMessage', 'postbox', $filter[0] || $search?->isActive(), $filter[1], $filter[2]
            );
            $this->footer = $this->renderFooter();
            $this->render($tpl);

            return;
        }

        \uddeIMaddScript(\uddeIMgetPath('live_site') . '/components/com_uddeim/js/uddeimtools.js');

        // The same name as in the list of conversations, also for public users.
        $name = $rows[0]->toid == $this->userId ? $rows[0]->fromname : $rows[0]->toname;
        $this->partnerName = $this->escapeName(
            (!$this->partnerId ? \uddeIMgetSystemSenderName($this->userId) : null)
            ?? \uddeIMevaluateUsername($name, $this->partnerId, null)
        );

        if (
            $config->blocksystem && $this->partnerId && $this->partnerId != $this->userId
            && !\uddeIMcheckBlockerBlocked($this->userId, $this->partnerId)
        ) {
            $this->blockUrl = $this->link('blockuser', $partner . '&ret=postboxuser');
        }

        $this->prepareList($rows, \uddeIMmailboxListQuery(
            array_combine(['filter_user', 'filter_unread', 'filter_flagged'], $filter)
        ));

        $this->formAction = $this->link(static::FORM_TASK);
        $this->deleteUrl  = $this->getDeleteUrl($partner);
        $this->notes      = $this->describeLifespan();
        $this->footer     = $this->renderFooter($status);

        $this->render($tpl);
    }

    protected function preparePagination(int $total, int $start, int $limit, string $listQuery): void
    {
        $partner = '&recip=' . $this->partnerId;
        $pages   = new \uddeIMmosPageNav($total, $start, $limit);

        if ($listQuery !== '') {
            $pages->setAdditionalUrlParam('limit', $limit);
        }

        $links = $pages->writePagesLinks(
            'index.php?option=com_uddeim&task=' . static::PAGE . $partner . '&Itemid=' . $this->itemId . $listQuery
        );
        // The page numbers lose the other user, so add it again.
        $links = str_replace(static::PAGE, static::PAGE . $partner, $links);

        $this->pagination = \uddeIMarrowReplace($links, $this->config);
        $this->showAllUrl = $this->link(static::PAGE, $partner . '&limitstart=0&limit=' . $total . $listQuery);
    }

    /**
     * One message: id, userId (of the sender, 0 for a guest or the system), name (of the sender, escaped), incoming
     * (sent by the other user), unread, flagged, encrypted, reported (as spam),
     * expanded (starts with the whole message open), attachments (number), origin (HTML, an icon or empty), text (first words), body and
     * files (HTML, whole message and attachments), date, user (HTML, "Message from ..." or a picture),
     * readStatus and flagStatus (HTML), passwordUrl (page that asks for the password, empty when not encrypted),
     * reportUrl (page to report the message, or takes the report back, empty when switched off),
     * open, compose and actions (forward, recall, archive, delete): url, label, icon.
     * An icon is a file name, $this->icon() gives its address.
     */
    protected function prepareItem(object $row, string $pageQuery, string $listQuery): object
    {
        $config = $this->config;
        // A copy to the user counts as received.
        $incoming  = $row->toid == $this->userId || $row->fromid != $this->userId;
        $encrypted = $this->isEncrypted($row);
        $message   = '&messageid=' . $row->id;
        $partner   = '&recip=' . $this->partnerId;
        $showUrl   = $this->link(($incoming ? 'show' : 'showout') . ($encrypted ? 'pass' : ''), $message);
        $reported  = $incoming && $config->reportspam && \uddeIMgetSpamStatus($row->id);

        $item = (object) [
            'id'          => (int) $row->id,
            'userId'      => $row->fromname && $this->isFromUser($row) ? (int) $row->fromid : 0,
            'name'        => $this->escapeName($row->systemflag
                ? $row->systemmessage : \uddeIMevaluateUsername($row->fromname, $row->fromid, $row->publicname)),
            'incoming'    => $incoming,
            'unread'      => !$row->toread,
            'flagged'     => (bool) $row->flagged,
            'encrypted'   => $encrypted,
            'reported'    => $reported,
            'expanded'    => $row->toread
                && ($config->postboxfull == 2 || ($config->postboxfull == 1 && !$this->items)),
            'attachments' => $this->countAttachments($row),
            'origin'      => $this->describeOrigin($row),
            'text'        => str_replace(['&#60;', '&#62;'], '', $this->firstWords($row)),
            'body'        => $this->formatBody($row),
            'files'       => $config->enableattachment ? $this->capture(
                'uddeIMshowAttachments', $incoming ? 'inbox' : 'outbox', $this->itemId, $row->id, $config
            ) : '',
            'date'        => $this->formatDate($row->datum),
            'user'        => $incoming ? $this->describeSender($row) : $this->describeRecipient($row),
            'flagStatus'  => '',
            'passwordUrl' => $encrypted ? $showUrl : '',
            'reportUrl'   => '',
            'open'        => $incoming && !$row->disablereply
                ? ['url' => $showUrl, 'label' => _UDDEIM_DOREPLY, 'icon' => 'reply.gif']
                : ['url' => $showUrl, 'label' => _UDDEIM_DISPLAY, 'icon' => 'page_white_magnify.gif'],
            'compose'     => [
                'url'   => $this->link($incoming ? 'reply' : 'new', $partner . ($incoming ? $message : '')),
                'label' => _UDDEIM_COMPOSE,
                'icon'  => 'menu_new.gif',
            ],
            'actions'     => $this->prepareActions($row, $incoming, $pageQuery),
        ];

        if (!$incoming) {
            $item->readStatus = $GLOBALS[
                $row->delayed ? 'uddeicons_delayedpic' : ($row->toread ? 'uddeicons_readpic' : 'uddeicons_sentunread')
            ];

            return $item;
        }

        $item->readStatus = \uddeIMreadStatusLink((int) $row->id, (bool) $row->toread, $this->itemId);

        if ($config->allowflagged) {
            $item->flagStatus = "<a href='javascript:uddeIMflgSwitch(\"" . ($row->flagged ? 'unflag' : 'flag') . '","' . $row->id
                . '","' . $this->partnerId . "\");'>" . $GLOBALS[$row->flagged ? 'uddeicons_flagged' : 'uddeicons_unflagged']
                . '</a><br />';
        }
        if ($config->reportspam) {
            $item->reportUrl = $this->link(
                $reported ? 'unreportspam' : 'report', $message . $partner . '&ret=postboxuser'
            );
        }

        return $item;
    }

    private function prepareActions(object $row, bool $incoming, string $pageQuery): array
    {
        $message = '&messageid=' . $row->id;
        $pass    = $this->isEncrypted($row) ? 'pass' : '';
        $actions = [];

        if ($this->config->allowforwards) {
            $actions['forward'] = [
                'url'   => $this->link(($incoming ? 'forward' : 'forwardoutbox') . $pass, $message),
                'label' => _UDDEIM_FORWARDLINK,
                'icon'  => 'forward.gif',
            ];
        }
        // Only a message that is not read yet can be recalled.
        if (!$incoming && !$row->toread) {
            $actions['recall'] = [
                'url'   => $this->link('recall' . $pass, $message),
                'label' => _UDDEIM_RECALL,
                'icon'  => 'restore.gif',
            ];
        }
        if ($incoming && $this->config->allowarchive && $row->toread) {
            $actions['archive'] = [
                'url'   => $this->link('archivemessage', $pageQuery . $message),
                'label' => _UDDEIM_STORE,
                'icon'  => 'archive.gif',
            ];
        }
        $actions['delete'] = [
            'url'   => $this->link(
                $incoming ? 'postboxdeleteinbox' : 'postboxdeleteoutbox', '&recip=' . $this->partnerId . $pageQuery . $message
            ),
            'label' => _UDDEIM_DELETELINK,
            'icon'  => 'trash.gif',
        ];

        return $actions;
    }

    /** The whole message, escaped for output, with BB code and smileys. */
    private function formatBody(object $row): string
    {
        $config = $this->config;
        $text   = \uddeIMgetMessage($row->message, $this->cryptpass, $row->cryptmode, $row->crypthash, $config->cryptkey);

        return (string) \uddeIMreplyquoteMarkup(
            $this->formatText((string) $text, $row), $config->quotedivider
        );
    }

    private function describeSender(object $row): string
    {
        $config = $this->config;
        $name   = $this->escapeName($row->systemflag
            ? $row->systemmessage
            : \uddeIMevaluateUsername($row->fromname, $row->fromid, $row->publicname));
        $isUser = $row->fromname && $this->isFromUser($row);
        $label  = '';

        if ($config->postboxavatars) {
            if ($config->showcblink && $isUser) {
                $name = \uddeIMgetPicOnly($row->fromid, $config, false) ?: $name;
            }
        } else {
            // The name is enough for a received message. A copy keeps its label, because its sender is "to" with a name.
            $label = $row->toid != $row->fromid ? '' : $this->labelSender($row);
            if ($config->showcblink && $isUser) {
                $name = \uddeIMgetLinkOnly($row->fromid, $name, $config);
            }
        }

        if (!$row->fromname && !$row->fromid) {
            $name .= $this->linkEmail($row);
        }
        if ($config->showonline && $isUser) {
            $name .= $this->describeOnline($row->fromid);
        }

        return $label . $name;
    }

    /** With pictures on, a sent message shows the picture of its sender. */
    private function describeRecipient(object $row): string
    {
        $config = $this->config;

        if ($config->postboxavatars) {
            $name = \uddeIMgetPicOnly($row->fromid, $config, false) ?: $this->escapeName($row->fromname);
        } else {
            $name = $this->escapeName(\uddeIMevaluateUsername($row->toname, $row->toid, $row->publicname));
            if ($config->showcblink && $row->toname) {
                $name = \uddeIMgetLinkOnly($row->toid, $name, $config);
            }
            $name = _UDDEIM_MESSAGETO . $name;
        }

        if (!$row->toname && !$row->toid) {
            $name .= $this->linkEmail($row);
        }

        // The status belongs to the user whose picture or name is shown.
        $shownId = $config->postboxavatars ? $row->fromid : ($row->toname ? $row->toid : 0);

        return $name . ($config->showonline && $shownId ? $this->describeOnline($shownId) : '');
    }
}
