<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\GuestCompose;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\Service\ContactPage;
use Uddeim\Component\Uddeim\Site\Service\GuestForm;
use Uddeim\Component\Uddeim\Site\View\MailboxHtmlView;

/** The page where a guest writes a message, also after an error. */
class HtmlView extends MailboxHtmlView
{
    /** @var ContactPage|null the menu item "Contact form" of this page */
    public $contact;

    /** @var GuestForm */
    public $guestForm;

    /** @var object values of the form, see tmpl/guestcompose/default_form.php */
    public $form;

    public function display($tpl = null)
    {
        $this->menu = $this->renderGuestMenu($this->contact?->title);
        $this->form = $this->guestForm->getValues();

        parent::display($tpl);
    }
}
