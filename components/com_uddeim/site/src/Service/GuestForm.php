<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/**
 * The form for guests, visitors who are not logged in. It is for one user. Its HTML is in tmpl/guestcompose.
 */
class GuestForm extends MessageForm
{
    private const BAD_NAME = 12;
    private const BAD_EMAIL = 13;
    private const MAXIMUM = 23;
    public const ROBOT = 24;
    public const BAD_RECIPIENT = 31;

    /** Nobody writes a message in less time, a robot does. */
    private const MIN_SECONDS = 5;

    /** @var string name of the guest */
    public $senderName = '';

    /** @var string e-mail address of the guest */
    public $senderEmail = '';

    /** @var int when the guest opened the form. It stays the same when the form is shown again after an error */
    private $startTime;

    /** @var bool */
    private $isRobot = false;

    /**
     * @param string $userName user name in the address of the page, empty if the address has the id. Guests only see a name
     *                         that they know already, otherwise they could try ids to find the names of the users
     */
    public function __construct(
        object $config,
        int $itemId,
        private int $recipientId,
        private string $userName = '',
        private ?ContactPage $contact = null
    ) {
        parent::__construct($config, 0, $itemId);
        $this->recipient = $contact ? $contact->getLabel() : ($userName !== '' ? $userName : Text::_('COM_UDDEIM_CHOSENUSER'));
        $this->startTime = time();
    }

    /**
     * Look for signs that a robot filled in the form: text in the hidden field, or a form that was sent too soon.
     */
    public function checkRobot(string $hiddenField, string $startCode): void
    {
        $startTime = (int) $startCode;
        $known     = hash_equals($this->getStartCode($startTime), $startCode);

        if ($known) {
            $this->startTime = $startTime;
        }

        $this->isRobot = $hiddenField !== '' || !$known || time() - $startTime < self::MIN_SECONDS;
    }

    public function isContactPage(): bool
    {
        return $this->contact !== null;
    }

    public function isRobot(): bool
    {
        return $this->isRobot;
    }

    /** The time with a signature, so that a robot cannot make one. In the form and not in the session, because Joomla can cache the page. */
    private function getStartCode(int $time): string
    {
        return $time . '-' . hash_hmac('sha256', 'uddeim-guestform:' . $time, (string) Factory::getApplication()->get('secret'));
    }

    /** The values for the template, ready for output. They are explained in tmpl/guestcompose/default_form.php. */
    public function getValues(): object
    {
        $config = $this->config;
        // The menu item of a contact form knows the recipient.
        $recipient = $this->contact ? 'view=contact' : ($this->userName !== '' ? 'runame=' . rawurlencode($this->userName) : 'recip=' . $this->recipientId);

        $this->keepSession();

        // The scripts are loaded in the order of the fields.
        return (object) [
            'action'       => \uddeIMsefRelToAbs('index.php?option=com_uddeim&task=publicsave&' . $recipient . '&Itemid=' . $this->itemId),
            'startCode'    => $this->getStartCode($this->startTime),
            'returnUrl'    => !$this->error && $this->returnUrl ? base64_encode($this->returnUrl) : '',
            'name'         => $this->escape($this->senderName),
            'nameMarked'   => $this->error === self::BAD_NAME,
            'email'        => $this->escape($this->senderEmail),
            'emailMarked'  => $this->error === self::BAD_EMAIL,
            'emailRequired' => (bool) $config->pubemail,
            'canReceiveReply' => (bool) $config->pubreplies,
            'recipient'    => $this->escape($this->recipient),
            'recipients'   => array_map(fn (string $label): string => $this->escape($label), $this->contact?->getChoices() ?? []),
            'recipientCode' => Factory::getApplication()->getInput()->getCmd(ContactPage::FIELD, ''),
            'recipientMarked' => $this->error === self::BAD_RECIPIENT,
            'error'        => $this->getErrorText(),
            'toolbar'      => $this->renderToolbar(),
            // the text can contain entities already
            'text'         => $this->escape($this->text, false),
            'textMarked'   => in_array($this->error, [self::EMPTY_TEXT, self::BAD_WORD], true),
            'rows'         => (int) $config->rows,
            'cols'         => (int) $config->cols,
            'width'        => (int) $config->width,
            'maxLength'    => $config->showtextcounter ? (int) $config->maxlength : 0,
            'captcha'      => $config->usecaptcha >= 1 ? $this->capture('uddeIMprintCaptcha', $config, $this->error) : '',
            'captchaMarked' => $this->error === self::WRONG_CAPTCHA,
        ];
    }

    protected function getErrorText(): string
    {
        return match ($this->error) {
            self::BAD_NAME => _UDDEIM_ERRORINFROMNAME,
            self::BAD_EMAIL => _UDDEIM_ERRORINEMAIL,
            self::MAXIMUM => _UDDEIM_MAXIMUMREACHED,
            self::ROBOT => _UDDEIM_ROBOTSUSPECTED,
            self::BAD_RECIPIENT => Text::_('COM_UDDEIM_CONTACT_CHOOSE'),
            self::EMPTY_TEXT => _UDDEIM_PM_EMPTYMESSAGE,
            default => parent::getErrorText(),
        };
    }

    /** Guests cannot encrypt a message with a password. */
    protected function hasPassword(): bool
    {
        return false;
    }
}
