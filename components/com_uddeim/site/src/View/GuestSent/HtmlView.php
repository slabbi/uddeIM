<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\GuestSent;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\View\MailboxHtmlView;

/** The page after a guest has sent a message. */
class HtmlView extends MailboxHtmlView
{
    public function display($tpl = null)
    {
        $this->menu = $this->capture('uddeIMprintPublicMenu', $this->itemId, $this->config);

        parent::display($tpl);
    }
}
