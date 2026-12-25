<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\GuestCompose;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\Service\GuestForm;
use Uddeim\Component\Uddeim\Site\View\MailboxHtmlView;

/** The page where a guest writes a message, also after an error. */
class HtmlView extends MailboxHtmlView
{
    /** @var GuestForm */
    public $guestForm;

    /** @var object values of the form, see tmpl/guestcompose/default_form.php */
    public $form;

    public function display($tpl = null)
    {
        $this->menu = $this->capture('uddeIMprintPublicMenu', $this->itemId, $this->config);
        $this->form = $this->guestForm->getValues();

        parent::display($tpl);
    }
}
