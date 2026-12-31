<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Uddeim\Component\Uddeim\Administrator\Helper\GroupRules;

/**
 * The form to write a message, an answer or a system message. The page to write a message and the page
 * with one message both show it. Its HTML is in layouts/compose, a Joomla template can override it in
 * html/layouts/com_uddeim/compose.
 */
class MessageForm
{
    protected const EMPTY_TEXT = 4;
    protected const WRONG_CAPTCHA = 7;
    protected const BAD_WORD = 21;
    public const EXPIRED = 25;
    public const NEEDS_APPROVAL = 30;

    /** Errors in the name of the recipient or in the attachments, these mark the field of the recipient. */
    protected const RECIPIENT_ERRORS = [2, 3, 5, 6, 9, 10, 11, 17, 18, 19, 20, 22, GroupRules::TOO_MANY];

    /** @var string name(s) of the recipient, for an answer the user id (empty for a public user) */
    public $recipient = '';

    /** @var string */
    public $text = '';

    /** @var int message this one answers */
    public $messageId = 0;

    /** @var bool an answer has a fixed recipient */
    public $isReply = false;

    /** @var bool show the name of the recipient of an answer, also without an error */
    public $showRecipient = false;

    /** @var bool the text comes from a message that was recalled */
    public $isRecalled = false;

    /** @var bool */
    public $isSystem = false;

    /** @var int reason why the form is shown again, see getErrorText(). 0 for a new form, 1 to show the list of all users */
    public $error = 0;

    /** @var string name that caused the error, when there are more recipients */
    public $rejectedRecipient = '';

    /** @var MessageReference|null the item that a new message is about */
    public $about = null;

    /** @var string page to show after sending */
    public $returnUrl = '';

    protected $config;
    private $userId;
    protected $itemId;

    public function __construct(object $config, int $userId, int $itemId)
    {
        $this->config = $config;
        $this->userId = $userId;
        $this->itemId = $itemId;
    }

    public function render(): string
    {
        $this->keepSession();
        $this->checkSession();

        return \uddeIMrenderLayout('compose.form', $this->prepare(), $this->config);
    }

    private function prepare(): array
    {
        $config = $this->config;
        $days   = \uddeIMgetWaitingDays($this->userId, $config->usergid, $config);

        if ($days > 0) {
            return ['wait' => _UDDEIM_WAITDAYS1 . ($days >= 1
                ? sprintf('%0.1f', $days) . _UDDEIM_WAITDAYS2
                : sprintf('%0.1f', $days * 24) . _UDDEIM_WAITDAYS2H)];
        }

        $rules = new GroupRules($config, $this->userId, $config->usergid);
        $left  = $this->isSystem ? null : $rules->getRemaining();

        // Do not let the user write a message that cannot be sent. After an error the form keeps the text.
        if ($left === 0 && !$this->error && !$this->isRecalled) {
            return ['wait' => $this->escape(\uddeIMgetDayLimitText($this->userId, $config))];
        }

        // An answer to a guest is mailed at once, so it cannot wait for approval.
        $isMailed = $this->isReply && !(int) $this->recipient;

        if ($isMailed && !$this->error && \uddeIMgetEMNmoderated($this->userId)) {
            return ['wait' => $this->escape(Text::_('COM_UDDEIM_GUEST_NEEDSAPPROVAL'))];
        }

        // The scripts are loaded in the order of the fields.
        return [
            'wait'       => '',
            'action'     => \uddeIMsefRelToAbs(
                'index.php?option=com_uddeim&task=' . ($this->isSystem ? 'savesysgm' : 'save') . $this->getFlagsParam() . '&Itemid=' . $this->itemId
            ),
            'isSystem'   => $this->isSystem,
            'isReply'    => $this->isReply,
            'moderated'  => !$this->isSystem && !$isMailed && \uddeIMgetEMNmoderated($this->userId),
            'dayNote'    => !$left ? '' : $this->escape(Text::sprintf('COM_UDDEIM_DAYLIMIT_LEFT', $left)),
            'returnUrl'  => !$this->error && $this->returnUrl ? base64_encode($this->returnUrl) : '',
            'error'      => $this->getErrorText(),
            'messageId'  => (int) $this->messageId,
            'groups'     => $this->isSystem ? $this->getGroups() : [],
            'groupList'  => (bool) $config->showgroups,
            'system'     => $this->isSystem ? $this->getSystemChoices() : [],
            'codeHelp'   => $config->allowbb < 2,
            'recipient'  => $this->isSystem || $this->isReply ? null : $this->prepareRecipient(),
            'replyTo'    => $this->isReply ? $this->escape($this->recipient) : '',
            'replyName'  => $this->isReply && ($this->error || $this->showRecipient) && $this->recipient
                ? $this->escape(\uddeIMgetRecipientNameFromID((int) $this->recipient, $config)) : '',
            'about'      => $this->about ? [
                'value' => $this->escape($this->about->reference),
                'label' => sprintf(_UDDEIM_QUICK_ABOUT, $this->escape($this->about->title)),
            ] : null,
            'quote'      => $this->about && $this->about->quote !== '' ? [
                'value' => $this->escape($this->about->quote),
                'label' => $this->escape(_UDDEIM_QUICK_QUOTE),
            ] : null,
            'toolbar'    => $this->renderToolbar(),
            // the text can contain entities already
            'text'       => $this->escape($this->text, false),
            'textError'  => $this->error === self::EMPTY_TEXT ? $this->escape(_UDDEIM_PM_EMPTYMESSAGE) : '',
            'textMarked' => in_array($this->error, [self::EMPTY_TEXT, self::BAD_WORD], true),
            'rows'       => (int) $config->rows,
            'cols'       => (int) $config->cols,
            'width'      => (int) $config->width,
            'maxLength'  => $config->showtextcounter ? (int) $config->maxlength : 0,
            // the answer to a guest is sent by e-mail, without attachments
            'upload'     => $config->enableattachment && !$isMailed && \uddeIMisAttachmentAllowed($config->usergid, $config)
                ? $this->capture('uddeIMshowUploadButtons', $config) : '',
            'password'   => $this->hasPassword(),
            'passwordNote' => $this->needsPasswordAgain() ? $this->escape(Text::_('COM_UDDEIM_PASSWORDAGAIN')) : '',
            'captcha'    => $this->capture('uddeIMshowCAPTCHA', $config->usergid, $config, $this->error),
            'options'    => $this->getOptions(),
        ];
    }

    /** After an error the form must look the same as before: without the lists, or with a fixed recipient. */
    protected function getFlagsParam(): string
    {
        return $this->config->flags ? '&nouserlist=' . (int) $this->config->flags : '';
    }

    /** Values for the field, see layouts/compose/form/recipient.php. */
    private function prepareRecipient(): array
    {
        $config = $this->config;
        $title  = _UDDEIM_TODP_TITLE;

        if ($config->allowmultipleuser) {
            $title = _UDDEIM_TODP_TITLE_CC . ($config->separator ? _UDDEIM_TODP_TITLE_CC1 : _UDDEIM_TODP_TITLE_CC0);
        }

        $showUsers = !($config->flags & 0x01) && in_array($config->modeshowallusers, [1, 2])
            && $this->isAllowed((int) $config->restrictallusers + 1);
        $userLink  = $showUsers && $config->modeshowallusers == 1 && !$this->error;

        return [
            'title'        => $title,
            'value'        => $this->escape($this->recipient),
            'marked'       => in_array($this->error, self::RECIPIENT_ERRORS, true),
            'readonly'     => (bool) ($config->flags & 0x04),
            'rejected'     => $this->escape($this->rejectedRecipient),
            'autocomplete' => $config->useautocomplete ? $this->capture('uddeIMdoAutocomplete', $config, $this->userId) : '',
            'userLink'     => $userLink,
            'users'        => $showUsers && !$userLink
                ? $this->capture('uddeIMdoShowAllUsers', $this->userId, $config->usergid, $config, 1) : '',
            'contacts'     => !($config->flags & 0x02) && ($config->showconnex || $this->isAllowed((int) $config->enablelists))
                ? $this->capture('uddeIMdoShowConnections', $this->userId, $config->usergid, $config) : '',
        ];
    }

    /** The values of the settings: 1 = all users, 2 = special users and administrators, 3 = administrators. */
    private function isAllowed(int $level): bool
    {
        $config = $this->config;
        $groups = $config->usergid;

        return $level === 1
            || ($level === 2 && (\uddeIMisSpecial($groups) || \uddeIMisSpecial2($groups, $config)))
            || ($level === 3 && (\uddeIMisAdmin($groups) || \uddeIMisAdmin2($groups, $config)));
    }

    /** Groups that can get a system message: value and label. */
    private function getGroups(): array
    {
        $groups = [
            'sysgm_toall'        => _UDDEIM_SEND_TOALL,
            'sysgm_toallspecial' => _UDDEIM_SEND_TOALLSPECIAL,
            'sysgm_toalladmins'  => _UDDEIM_SEND_TOALLADMINS,
            'sysgm_toalllogged'  => _UDDEIM_SEND_TOALLLOGGED,
        ];

        if ($this->config->showgroups) {
            foreach (\uddeIMselectAROgroups() as $group) {
                $groups[$group->id] = $this->escape($group->name, false);
            }
        }

        return $groups;
    }

    /** Choices for a system message: group, asSystem and hours (escaped). After an error the form keeps the choices of the user. */
    private function getSystemChoices(): array
    {
        if (!$this->error) {
            return ['group' => $this->config->showgroups ? 'sysgm_toall' : 'sysgm_toalladmins', 'asSystem' => true, 'hours' => ''];
        }

        $post = Factory::getApplication()->getInput()->post;

        return [
            'group'    => (string) \uddeIMinputString($post, 'sysgm_universe'),
            'asSystem' => (bool) $post->getInt('sysgm_sys'),
            'hours'    => $this->escape($post->getInt('sysgm_validfor') ?: ''),
        ];
    }

    protected function getErrorText(): string
    {
        return match ($this->error) {
            2 => _UDDEIM_NOTTOYOURSELF,
            3 => _UDDEIM_NOSUCHUSER,
            5 => _UDDEIM_ENTERNAME,
            6 => _UDDEIM_TOOMANYRECIPIENTS,
            self::WRONG_CAPTCHA => _UDDEIM_WRONGCAPTCHA,
            9 => _UDDEIM_ONEUSERBLOCKS,
            10 => _UDDEIM_GROUPBLOCKED,
            11 => _UDDEIM_NOSUCHLIST,
            14 => _UDDEIM_YOUHAVETOWAIT,
            17 => _UDDEIM_USERBANNED,
            18 => _UDDEIM_FILEUPLOAD_FAILED,
            19 => _UDDEIM_FILESIZE_EXCEEDED,
            20 => _UDDEIM_FILETYPE_NOTALLOWED,
            26 => Text::_('COM_UDDEIM_ATTACHMENT_EMPTY'),
            27 => Text::sprintf('COM_UDDEIM_ATTACHMENT_TOO_MANY', (int) $this->config->maxattachments),
            self::BAD_WORD => _UDDEIM_BADWORD,
            22 => _UDDEIM_AMBIGUOUSNAME,
            GroupRules::MAXIMUM => \uddeIMgetDayLimitText($this->userId, $this->config),
            GroupRules::TOO_MANY => Text::sprintf('COM_UDDEIM_DAYLIMIT_RECIPIENTS', (new GroupRules($this->config, $this->userId))->getRemaining()),
            23 => _UDDEIM_HELDPASSWORD,
            self::NEEDS_APPROVAL => Text::_('COM_UDDEIM_GUEST_NEEDSAPPROVAL'),
            self::EXPIRED => _UDDEIM_EXPIRED_MESSAGE,
            default => '',
        };
    }

    /** A session that ends while the user is writing would lose the text. */
    protected function keepSession(): void
    {
        HTMLHelper::_('behavior.keepalive');
    }

    /** The session can still end, for example on another tab or when the computer sleeps. Then the form is not sent. */
    private function checkSession(): void
    {
        Text::script('COM_UDDEIM_LOGGEDOUT');
        // Without the menu item: Joomla would send a visitor to the login page.
        Factory::getApplication()->getDocument()->addScriptOptions('com_uddeim.sessioncheck', [
            'url'    => Uri::root(true) . '/index.php?option=com_uddeim&task=ajaxGetNewMessages&format=raw',
            'answer' => trim(_UDDEIM_NOTLOGGEDIN),
        ]);
        \uddeIMaddScript(\uddeIMgetPath('live_site') . '/components/com_uddeim/js/sessioncheck.js');
    }

    /** Buttons for BB code, smileys and emoji. */
    protected function renderToolbar(): string
    {
        $config = $this->config;
        $path   = \uddeIMgetPath('live_site') . '/components/com_uddeim/js/';
        $html   = '';

        \uddeIMaddScript($path . 'sendonce.js');

        if (($config->showtextcounter && $config->maxlength) || $this->hasPassword()) {
            \uddeIMaddScript($path . 'uddeimtools.js');
        }
        if ($config->allowbb || $config->allowsmile) {
            \uddeIMaddScript($path . 'bbsmile.js');
            $html = $this->capture(static function () use ($config) {
                $extra = \uddeIMdoSmileysEx($config);
                \uddeIMdoBB($config);
                \uddeIMdoSmileys($config, $extra);
            });
        }
        if ((int) ($config->allowemoji ?? 0) === 1) {
            require_once \uddeIMgetPath('user') . '/emoji-picker.php';
            $html .= $this->capture(['UddeimEmojiPicker', 'render'], $config);
        }

        return $html;
    }

    /**
     * The password of the user is not sent back to the browser. Without a warning the message would be sent without one,
     * when the form is shown again after an error or for a recalled message.
     */
    private function needsPasswordAgain(): bool
    {
        $password = \uddeIMinputString(Factory::getApplication()->getInput()->post, 'cryptpass');

        return $this->hasPassword() && ($this->error || $this->isRecalled) && (string) $password !== '';
    }

    protected function hasPassword(): bool
    {
        return in_array($this->config->cryptmode, [2, 4]);
    }

    /** Names of the options the user can choose, and if they are checked. */
    private function getOptions(): array
    {
        $config  = $this->config;
        $options = [];
        $post    = Factory::getApplication()->getInput()->post;

        if ($config->trashoriginal && $this->isReply) {
            // after an error the box keeps the choice of the user
            $options['tobedeleted'] = !$this->error
                || Factory::getApplication()->getInput()->post->getInt('tobedeleted');
        }
        if ($config->trashoriginalsent && !$this->isSystem) {
            $options['tobedeletedsent'] = $this->error && $post->getInt('tobedeletedsent');
        }
        if ($config->allowcopytome && !$this->isSystem) {
            $options['copytome'] = $this->error && $post->getInt('copytome');
        }
        if ($config->addccline && $config->allowmultipleuser && !$this->isSystem) {
            $options['addccinfo'] = !$this->error || $post->getInt('addccinfo');
        }
        if ($config->allowemailnotify && $config->emailwithmessage == 2 && $this->isAllowed(3)) {
            $options['forceembedded'] = $this->error && $post->getInt('forceembedded');
        }
        if ($config->allowemailnotify && $this->isSystem) {
            $options['sysgm_nonotify'] = $this->error && $post->getInt('sysgm_nonotify');
        }

        return $options;
    }

    protected function escape($value, bool $doubleEncode = true): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, $this->config->charset, $doubleEncode);
    }

    protected function capture(callable $function, ...$arguments): string
    {
        ob_start();

        try {
            $function(...$arguments);
        } finally {
            $output = ob_get_clean();
        }

        return $output;
    }
}
