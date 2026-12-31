<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\GuestSent;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\Service\ContactPage;
use Uddeim\Component\Uddeim\Site\View\MailboxHtmlView;

/** The page after a guest has sent a message. */
class HtmlView extends MailboxHtmlView
{
    /** @var ContactPage|null the menu item "Contact form" of this page */
    public $contact;

    public function display($tpl = null)
    {
        $this->menu = $this->renderGuestMenu($this->contact?->title);

        parent::display($tpl);
    }
}
