<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\Message;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\Service\MessageForm;
use Uddeim\Component\Uddeim\Site\View\MailboxHtmlView;

/** One received or sent message with the form to answer it, or only the form to forward it. */
class HtmlView extends MailboxHtmlView
{
    /** @var string password for an encrypted message */
    public $cryptpass = '';

    /** @var bool forward the message instead of reading it */
    public $forward = false;

    /** @var bool the text is readable, so not with a missing or wrong password */
    public $decrypted = false;

    /** @var object|null the message, see prepareItem() for the values, null when it is forwarded */
    public $item;

    /** @var string HTML of the form to answer or forward the message, can be empty */
    public $form = '';

    /** @var string text that tells why the user cannot answer, can be empty */
    public $noReply = '';

    /** @var string address that recalls a sent message, empty when it is read or received */
    public $recallUrl = '';

    /** @var string warning that there are too many messages, shown instead of the form */
    public $limitWarning = '';

    /** @var string box the message is in: inbox, outbox or archive */
    public $box = 'inbox';

    public function display($tpl = null)
    {
        /** @var \Uddeim\Component\Uddeim\Site\Model\MessageModel $model */
        $model    = $this->getModel();
        $config   = $this->config;
        $row      = $model->getItem($config);
        $sent     = (bool) $model->getState('message.sent');
        $name     = $this->getOtherName($row, $sent);
        $text     = (string) \uddeIMgetMessage(
            $row->message, $this->cryptpass, $row->cryptmode, $row->crypthash, $config->cryptkey, $this->decrypted
        );
        $quote = $this->decrypted && ($sent || $config->replytext) ? \uddeIMreplySuggestion(
            $text, $row, $sent ? '' : $name, $sent ? $name : '', $this->forward, $sent ? 'outbox' : 'inbox', $config
        ) : '';

        // A message counts as read once its text is shown, so not when it is forwarded or the password is wrong.
        // Do this before the menu counts the unread messages.
        if (!$sent && !$this->forward && $this->decrypted) {
            $model->markAsRead();
        }

        $this->box  = $sent ? 'outbox' : ($row->archived ? 'archive' : 'inbox');
        $this->menu = $this->renderMenu('message', $config->enablepostbox && $this->box !== 'archive' ? 'postbox' : $this->box);

        if (!$this->forward) {
            $this->item = $this->prepareItem($row, $sent, $name, $text, $quote);
        }

        $canForward = $this->forward && $config->allowforwards;
        $canReply   = !$sent && $this->canReply($row);
        $limit      = $canForward || $canReply ? $this->describeFullMailbox() : '';

        if ($limit) {
            $this->limitWarning = $limit . ' ' . _UDDEIM_INBOX_LIMIT_4;
        } else {
            if ($canForward || $canReply) {
                $form = new MessageForm($config, $this->userId, $this->itemId);
                $form->returnUrl = \uddeIMgetReturnUrl('com_uddeim');
                $form->text = $quote;
                if (!$canForward) {
                    $form->recipient = $row->fromid;
                    $form->messageId = $row->id;
                    $form->isReply = true;
                }
                $this->form = $form->render();
            } elseif (!$sent) {
                $this->noReply = $row->archived ? _UDDEIM_CANTREPLYARCHIVE : _UDDEIM_CANTREPLY;
            }
            if ($sent && !$row->toread) {
                $this->recallUrl = $this->getRecallUrl($row);
            }
        }

        $this->footer = $this->renderFooter($limit ?: 'none');

        parent::display($tpl);
    }

    /**
     * id, userId (of the other user, 0 for a guest or the system), name (escaped), sent, encrypted, reported (as
     * spam), user (HTML, "Message from ..." or "Message to ..."), picture (HTML, can be
     * empty), date, origin (HTML, an icon or empty), body and files (HTML, whole message and attachments), actions (forward, archive, delete, block, spam,
     * recall: url, label, class), original (the message this one answers: url, empty when it is deleted; null when
     * this is no answer) and replies (answers to this message: url, copy).
     */
    private function prepareItem(object $row, bool $sent, string $name, string $text, string $quote): object
    {
        $config   = $this->config;
        $otherId  = $sent ? $row->toid : $row->fromid;
        $hasName  = $sent ? $row->toname : $row->fromname;
        $isUser   = $sent || $this->isFromUser($row);
        $reported = !$sent && $config->reportspam && \uddeIMgetSpamStatus($row->id);

        $name = $this->escapeName($name);
        // The program for e-mail starts with the same text as the form.
        $user = $hasName && $isUser && $config->showcblink ? \uddeIMgetLinkOnly($otherId, $name, $config) : $name;
        if (!$hasName && !$otherId) {
            $user .= $this->linkEmail($row, '?body=' . rawurlencode($quote));
        }
        if ($hasName && $isUser && $config->showonline) {
            $user .= $this->describeOnline($otherId);
        }

        $body = str_replace('&amp;&lt;/br&gt;', '</br>', $this->formatText($text, $row));

        return (object) [
            'id'        => (int) $row->id,
            'userId'    => $hasName && $isUser ? (int) $otherId : 0,
            'name'      => $name,
            'sent'      => $sent,
            'encrypted' => $this->isEncrypted($row),
            'reported'  => $reported,
            'user'      => ($sent ? _UDDEIM_MESSAGETO : $this->labelSender($row)) . $user,
            'picture'   => $isUser && ($config->showcbpic && $hasName || $config->gravatar)
                ? (string) \uddeIMgetPicOnly($otherId, $config) : '',
            'date'      => (string) \uddeLdate($row->datum, $config, \uddeIMgetUserTZ()),
            'origin'    => $this->describeOrigin($row),
            'body'      => (string) \uddeIMreplyquoteMarkup($body, $config->quotedivider),
            'files'     => $config->enableattachment ? $this->capture(
                'uddeIMshowAttachments', $sent ? 'outbox' : 'inbox', $this->itemId, $row->id, $config
            ) : '',
            'actions'   => $sent ? $this->prepareSentActions($row) : $this->prepareReceivedActions($row, $reported),
            'original'  => $config->enablereply && $row->replyid ? $this->prepareOriginal($row) : null,
            'replies'   => $config->enablereply ? $this->prepareReplies($row, $sent) : [],
        ];
    }

    private function getOtherName(object $row, bool $sent): string
    {
        if ($sent) {
            return (string) \uddeIMevaluateUsername($row->toname, $row->toid, $row->publicname);
        }

        return (string) ($row->systemflag
            ? $row->systemmessage
            : \uddeIMevaluateUsername($row->fromname, $row->fromid, $row->publicname));
    }

    private function prepareReceivedActions(object $row, bool $reported): array
    {
        $config  = $this->config;
        $message = '&messageid=' . $row->id;
        $actions = $this->prepareForward('forward', $row);

        if ($config->allowarchive) {
            $actions['archive'] = [
                'url'   => $this->link($row->archived ? 'unarchive' : 'archivemessage', $message),
                'label' => $row->archived ? _UDDEIM_UNARCHIVE : _UDDEIM_STORE,
                'class' => 'uddeim-messageactionlink-archive',
            ];
        }
        $actions['delete'] = [
            'url'   => $this->link('delete', '&ret=top' . $message),
            'label' => _UDDEIM_DELETELINK,
            'class' => 'uddeim-messageactionlink-delete',
        ];
        if ($config->blocksystem && !$row->systemflag && $row->fromid) {
            $actions['block'] = [
                'url'   => $this->link('blockuser', '&recip=' . $row->fromid),
                'label' => _UDDEIM_BLOCKNOW,
                'class' => 'uddeim-messageactionlink-block',
            ];
        }
        if ($config->reportspam) {
            $actions['spam'] = [
                'url'   => $this->link($reported ? 'unreportspam' : 'report', $message),
                'label' => $reported ? _UDDEIM_SPAMCONTROL_UNREPORT : _UDDEIM_SPAMCONTROL_REPORT,
                'class' => 'uddeim-messageactionlink-spam' . ($reported ? ' unreport' : ''),
            ];
        }

        return $actions;
    }

    private function prepareSentActions(object $row): array
    {
        $actions = $this->prepareForward('forwardoutbox', $row);
        $actions['delete'] = [
            'url'   => $this->link('deletefromoutbox', '&ret=top&messageid=' . $row->id),
            'label' => _UDDEIM_DELETELINK,
            'class' => 'uddeim-messageactionlink-delete',
        ];
        // Only a message that is not read yet can be recalled.
        if (!$row->toread) {
            $actions['recall'] = [
                'url'   => $this->getRecallUrl($row),
                'label' => _UDDEIM_RECALL,
                'class' => 'uddeim-messageactionlink-recall',
            ];
        }

        return $actions;
    }

    private function prepareForward(string $task, object $row): array
    {
        return !$this->config->allowforwards ? [] : ['forward' => [
            'url'   => $this->linkMessage($task, $row),
            'label' => _UDDEIM_FORWARDLINK,
            'class' => 'uddeim-messageactionlink-forward',
        ]];
    }

    private function prepareOriginal(object $row): object
    {
        $model    = $this->getModel();
        $original = $model->getOriginal($row, $this->config);

        return (object) [
            'url' => $original ? $this->linkMessage($model->isOriginalReceived($row) ? 'show' : 'showout', $original) : '',
        ];
    }

    private function prepareReplies(object $row, bool $sent): array
    {
        $replies = [];

        foreach ($this->getModel()->getReplies($row) as $reply) {
            // The copy of a sent answer is a received message.
            $copy      = !$sent && $reply->toid == $reply->fromid;
            $replies[] = (object) ['url' => $this->linkMessage($sent || $copy ? 'show' : 'showout', $reply), 'copy' => $copy];
        }

        return $replies;
    }

    private function getRecallUrl(object $row): string
    {
        return $this->linkMessage('recall', $row);
    }

    /** Page or action for a message. An encrypted message asks for its password first. */
    private function linkMessage(string $task, object $row): string
    {
        return $this->link($task . ($this->isEncrypted($row) ? 'pass' : ''), '&messageid=' . $row->id);
    }

    private function canReply(object $row): bool
    {
        if ($row->disablereply || $row->archived || \uddeIMisDeletedUser($row->fromname, $row->fromid)) {
            return false;
        }
        if (\uddeIMisPublicUser($row->fromname, $row->fromid)) {
            return $this->config->pubreplies && $row->publicemail;
        }

        // Not a copy of a message of the user.
        return $row->fromid != $this->userId || $row->fromid != $row->toid;
    }
}
