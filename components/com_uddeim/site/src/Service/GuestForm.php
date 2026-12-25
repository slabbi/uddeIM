<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service;

defined('_JEXEC') or die;

/**
 * The form for guests, visitors who are not logged in. Its HTML is in tmpl/guestcompose.
 */
class GuestForm extends MessageForm
{
    private const NO_GUESTS = 8;
    private const BAD_NAME = 12;
    private const BAD_EMAIL = 13;
    private const MAXIMUM = 23;

    /** @var string name of the guest */
    public $senderName = '';

    /** @var string e-mail address of the guest */
    public $senderEmail = '';

    public function __construct(object $config, int $itemId)
    {
        parent::__construct($config, 0, $itemId);
    }

    /** The values for the template, ready for output. They are explained in tmpl/guestcompose/default_form.php. */
    public function getValues(): object
    {
        $config    = $this->config;
        $showUsers = !($config->flags & 0x01) && in_array($config->pubmodeshowallusers, [1, 2]);
        $userLink  = $showUsers && $config->pubmodeshowallusers == 1 && !$this->error;

        $this->keepSession();

        // The scripts are loaded in the order of the fields.
        return (object) [
            'action'       => \uddeIMsefRelToAbs('index.php?option=com_uddeim&task=publicsave&Itemid=' . $this->itemId),
            'returnUrl'    => !$this->error && $this->returnUrl ? base64_encode($this->returnUrl) : '',
            'name'         => $this->escape($this->senderName),
            'nameMarked'   => $this->error === self::BAD_NAME,
            'email'        => $this->escape($this->senderEmail),
            'emailMarked'  => $this->error === self::BAD_EMAIL,
            'recipient'    => $this->escape($this->recipient),
            'marked'       => $this->error === self::NO_GUESTS || in_array($this->error, self::RECIPIENT_ERRORS, true),
            'readonly'     => (bool) ($config->flags & 0x04),
            'autocomplete' => $config->pubuseautocomplete ? $this->capture('uddeIMdoAutocomplete', $config, 0) : '',
            'userLink'     => $userLink,
            'users'        => $showUsers && !$userLink
                ? array_map(fn ($name) => $this->escape($name), \uddeIMgetPublicUserNames($config)) : [],
            'error'        => $this->getErrorText(),
            'errorStyle'   => $this->error !== self::WRONG_CAPTCHA ? ''
                : 'font-weight: bold;' . ($config->captchatype ? ' background-color: #ff0000;' : ''),
            'toolbar'      => $this->renderToolbar(),
            // the text can contain entities already
            'text'         => $this->escape($this->text, false),
            'textMarked'   => in_array($this->error, [self::EMPTY_TEXT, self::BAD_WORD], true),
            'rows'         => (int) $config->rows,
            'cols'         => (int) $config->cols,
            'width'        => (int) $config->width,
            'maxLength'    => $config->showtextcounter ? (int) $config->maxlength : 0,
            'captcha'      => $config->usecaptcha >= 1 ? $this->capture('uddeIMprintCaptcha', $config, $this->error) : '',
        ];
    }

    protected function getErrorText(): string
    {
        return match ($this->error) {
            self::NO_GUESTS => _UDDEIM_NOPUBLICMSG,
            self::BAD_NAME => _UDDEIM_ERRORINFROMNAME,
            self::BAD_EMAIL => _UDDEIM_ERRORINEMAIL,
            self::MAXIMUM => _UDDEIM_MAXIMUMREACHED,
            default => parent::getErrorText(),
        };
    }

    /** Guests cannot encrypt a message with a password. */
    protected function hasPassword(): bool
    {
        return false;
    }
}
