<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\Report;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Uddeim\Component\Uddeim\Administrator\Helper\Reports;
use Uddeim\Component\Uddeim\Site\View\MailboxHtmlView;

/** Asks why the user reports a message to the administrator. */
class HtmlView extends MailboxHtmlView
{
    /** @var object row of the message, with the name of the sender in fromname */
    public $message;

    /** @var string parameters for the page to return to: recip, ret, limit and limitstart */
    public $returnQuery = '';

    /** @var string "Message from ..." */
    public $title = '';

    /** @var string */
    public $date = '';

    /** @var string[] reasons: value of the field => text */
    public $reasons = [];

    /** @var string what the administrator can see */
    public $notice = '';

    /** @var string address the reason is sent to */
    public $formAction = '';

    /** @var string address of the message */
    public $cancelUrl = '';

    public function display($tpl = null)
    {
        $row  = $this->message;
        $name = $row->systemflag ? $row->systemmessage : \uddeIMevaluateUsername($row->fromname, $row->fromid, $row->publicname);

        $this->title = $this->labelSender($row) . $this->escapeText($name);
        $this->date  = (string) \uddeLdate($row->datum, $this->config, \uddeIMgetUserTZ());

        foreach (Reports::reasons($this->config) as $value => $text) {
            $this->reasons[$this->escapeText((string) $value)] = $this->escapeText($text);
        }

        $this->notice     = $this->escapeText(Text::_(
            Reports::isReadable($row->cryptmode) ? 'COM_UDDEIM_REPORT_NOTICE' : 'COM_UDDEIM_REPORT_NOTICE_PASSWORD'
        ));
        $this->formAction = $this->link('reportspam', '&messageid=' . $row->id . $this->returnQuery);
        $this->cancelUrl  = $this->link($this->isEncrypted($row) ? 'showpass' : 'show', '&messageid=' . $row->id);
        $this->menu       = $this->renderMenu('report');
        $this->footer     = $this->renderFooter();

        parent::display($tpl);
    }
}
