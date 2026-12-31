<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\Download;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\View\MailboxHtmlView;

/** Asks for the password or a code before the messages are downloaded. */
class HtmlView extends MailboxHtmlView
{
    /** @var string password, send (only a code is possible, and it is not sent yet), code, or ready when the download can start */
    public $step = 'password';

    /** @var string what is wrong, empty when nothing is */
    public $error = '';

    /** @var bool whether the user can choose the password instead of a code */
    public $allowsPassword = true;

    /** @var string address for a code, partly hidden, empty when that is not possible */
    public $email = '';

    /** @var array<int, array{string, string}> name and value of the hidden fields: the chosen messages and type of file */
    public $fields = [];

    /** @var string address of the form */
    public $formAction = '';

    /** @var string address of the page where the user came from */
    public $backUrl = '';

    public function display($tpl = null)
    {
        $this->menu       = $this->renderMenu('download');
        $this->formAction = $this->link('download');
        $this->backUrl    = $this->link(...(\in_array(['from', 'archive'], $this->fields, true) ? ['archive'] : ['settings', '&part=download']));
        $this->email      = $this->escapeText($this->email);
        $this->error      = $this->escapeText($this->error);
        $this->footer     = $this->renderFooter();

        parent::display($tpl);
    }
}
