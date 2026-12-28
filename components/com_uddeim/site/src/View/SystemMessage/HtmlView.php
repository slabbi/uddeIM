<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\View\SystemMessage;

defined('_JEXEC') or die;

use Uddeim\Component\Uddeim\Site\View\MailboxHtmlView;

/** Shows a system message before it is sent, and asks to confirm it. */
class HtmlView extends MailboxHtmlView
{
    /** @var array values to send, see uddeIMsaveSysgm() */
    public $data = [];

    /** @var string[] HTML of the lines about the recipients, the sender and the options */
    public $details = [];

    /** @var string HTML of the message */
    public $body = '';

    /** @var bool the message contains a link, that must be checked */
    public $hasLink = false;

    /** @var string address the message is sent to */
    public $formAction = '';

    /** @var string[] hidden fields of the form, name => value */
    public $fields = [];

    /** @var string text of the message for the form */
    public $text = '';

    public function display($tpl = null)
    {
        $config = $this->config;
        $data   = $this->data;
        $text   = \uddeIMstripTags($data['text']);

        $this->menu       = $this->renderMenu('new');
        $this->details    = $this->describe();
        $this->body       = nl2br((string) \uddeIMsmile_replace(\uddeIMbbcode_replace($text, $config, true), $config));
        $this->hasLink    = stripos($text, '[url') !== false;
        $this->formAction = $this->link('savesysgm');
        $this->text       = $this->escapeValue($text);
        $this->fields     = [
            'sysgm_sys'      => $this->escapeValue($data['system']),
            'sysgm_universe' => $this->escapeValue($data['group']),
            'sysgm_validfor' => (int) $data['hours'],
            'sysgm_really'   => 1,
            'forceembedded'  => (int) $data['embedded'],
            'sysgm_nonotify' => (int) $data['quiet'],
            'cryptpass'      => $this->escapeValue($data['password']),
        ];
        foreach ($data['files'] as $key => $file) {
            $this->fields['uploadfile_id[' . (int) $key . ']'] = $this->escapeValue($file);
        }
        $this->footer = $this->renderFooter();

        parent::display($tpl);
    }

    private function describe(): array
    {
        $data    = $this->data;
        $details = [$data['recipients'], _UDDEIM_SYSGM_WILLSENDAS_1 . htmlspecialchars((string) $data['sender'], ENT_QUOTES, 'UTF-8', false) . _UDDEIM_SYSGM_WILLSENDAS_2];

        if ($data['system']) {
            $details[] = _UDDEIM_SYSGM_WILLDISABLEREPLY;
        }
        if ($data['quiet']) {
            $details[] = _UDDEIM_SYSGM_NONOTIFY;
        } elseif ($data['embedded']) {
            $details[] = _UDDEIM_SYSGM_FORCEEMBEDDED;
        }
        if ($data['hours'] > 0) {
            $details[] = _UDDEIM_SYSGM_WILLEXPIRE . ' '
                . \uddeIMlocalDate(\uddetime($this->config->timezone) + $data['hours'] * 3600, $this->config)->format('Y-m-d H:i');
        }

        return $details;
    }

    private function escapeValue($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, $this->config->charset);
    }
}
