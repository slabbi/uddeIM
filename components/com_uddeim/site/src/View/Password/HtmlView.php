<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\Password;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\View\MailboxHtmlView;

/** Asks for the password of an encrypted message, before the user reads, forwards or recalls it. */
class HtmlView extends MailboxHtmlView
{
    /** @var int */
    public $messageId = 0;

    /** @var string task that needs the password: show, showout, forward, forwardoutbox or recall */
    public $task = '';

    /** @var string address the password is sent to */
    public $formAction = '';

    public function display($tpl = null)
    {
        $this->menu       = $this->capture('uddeIMprintMenu', $this->userId, 'password', $this->itemId, $this->config);
        $this->formAction = $this->link($this->task, '&messageid=' . $this->messageId);
        $this->footer     = $this->prepareFooter('none');

        parent::display($tpl);
    }
}
