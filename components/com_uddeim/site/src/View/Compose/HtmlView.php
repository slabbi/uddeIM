<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\Compose;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\Service\MessageForm;
use Uddeim\Component\Uddeim\Site\View\MailboxHtmlView;

/** The page to write a message or a system message, also after an error and after a message is recalled. */
class HtmlView extends MailboxHtmlView
{
    /** @var MessageForm values of the form */
    public $messageForm;

    /** @var string HTML of the form, empty when there are too many messages */
    public $form = '';

    /** @var bool a new message, so not a system message, after an error or after a message is recalled */
    public $isNew = false;

    /** @var string text above the form, can be empty */
    public $notice = '';

    /** @var string warning that there are too many messages, shown instead of the form */
    public $limitWarning = '';

    /** @var string address of the page to write a system message, empty when the user may not send one */
    public $systemUrl = '';

    public function display($tpl = null)
    {
        $config     = $this->config;
        $this->menu = $this->capture('uddeIMprintMenu', $this->userId, 'new', $this->itemId, $config);
        $limit      = $this->isNew ? $this->describeFullMailbox() : '';

        if ($limit) {
            $this->limitWarning = $limit . ' ' . _UDDEIM_INBOX_LIMIT_4;
        } else {
            $this->form = $this->messageForm->render();
            if ($this->isNew && \uddeIMcanSendSystemMessage($config)) {
                $this->systemUrl = $this->link('sysgm');
            }
        }

        $this->footer = $this->prepareFooter($limit ?: 'none');

        parent::display($tpl);
    }
}
