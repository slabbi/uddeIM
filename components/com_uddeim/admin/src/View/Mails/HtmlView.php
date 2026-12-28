<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\View\Mails;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Uri\Uri;
use Uddeim\Component\Uddeim\Administrator\View\LegacyHtmlView;
use Uddeim\Component\Uddeim\Site\Service\MailLayout;
use Uddeim\Component\Uddeim\Site\Service\MailTexts;

/** Look and texts of the e-mails, with a live example. Saving is handled by MailsController. */
class HtmlView extends LegacyHtmlView
{
    /** @var array<string, mixed> The settings of this page */
    public $values;

    /** @var string Form stamp: Save is refused when the settings changed in between */
    public $stamp;

    /** @var array<string, string> Languages of the site: tag => name */
    public $languages;

    /** @var string */
    public $language;

    /** @var string */
    public $type;

    /** @var array{name: string, colour: string, logo: string} */
    public $siteStyle;

    /** @var Form With the field to choose an own logo */
    public $logoForm;

    protected function prepare(array $legacy): void
    {
        $app    = Factory::getApplication();
        $stored = $legacy['storedContext'];
        $draft  = $app->getUserState('com_uddeim.mails.data', []);
        $app->setUserState('com_uddeim.mails.data', null);

        foreach (['mailhtml', 'mailcolour', 'mailback', 'mailcorners', 'mailfont', 'maillogo', 'mailtexts'] as $name) {
            $value = $draft['config_' . $name] ?? $stored->$name;
            $this->values[$name] = \is_string($value) ? $value : (string) $stored->$name;
        }

        $this->stamp     = (new \DatabaseConfigReader(uddeIMgetDatabase(), $stored))->formStamp($stored, (string) $app->get('secret'));
        $this->languages = MailTexts::languages();
        $this->siteStyle = MailLayout::siteStyle();

        $language       = (string) $app->getUserState('com_uddeim.mails.lang', '');
        $language       = $language !== '' ? $language : \Joomla\CMS\Component\ComponentHelper::getParams('com_languages')->get('site', 'en-GB');
        $this->language = isset($this->languages[$language]) ? $language : (string) array_key_first($this->languages);
        $type           = (string) $app->getUserState('com_uddeim.mails.type', '');
        $this->type     = isset(MailTexts::TYPES[$type]) ? $type : 'message';

        $this->logoForm = Factory::getContainer()->get(FormFactoryInterface::class)->createForm('com_uddeim.maillogo');
        $this->logoForm->load('<form><field name="maillogo_image" type="media" types="images" label="COM_UDDEIM_MAILS_LOGO_CHOOSE" description="COM_UDDEIM_MAILS_LOGO_DESC" /></form>');

        if (!\in_array($this->values['maillogo'], ['', 'site'], true)) {
            $this->logoForm->bind(['maillogo_image' => $this->values['maillogo']]);
        }

        $this->addScripts();
    }

    private function addScripts(): void
    {
        $document = Factory::getApplication()->getDocument();
        $texts    = [];
        $tags     = [];

        foreach (array_keys($this->languages) as $language) {
            foreach (MailTexts::TYPES as $type => $rule) {
                $texts[$language][$type] = MailTexts::defaults($type, $language) + ['plainSubject' => MailTexts::plainSubject($type, $language)];
            }
        }

        foreach (MailTexts::TYPES as $type => $rule) {
            foreach ($rule['tags'] as $tag) {
                $tags[$type]['%' . $tag . '%'] = Text::_('COM_UDDEIM_MAILS_TAG_' . strtoupper($tag));
            }

            // Only the complete text of an e-mail without layout has these.
            $tags[$type . '.text'] = $tags[$type]
                + (\in_array($type, ['message', 'guest'], true) ? ['%pmessage%' => Text::_('COM_UDDEIM_MAILS_TAG_PMESSAGE')] : [])
                + (\in_array($type, ['message', 'notice', 'reminder'], true) ? ['%msglink%' => Text::_('COM_UDDEIM_MAILS_TAG_MSGLINK')] : [])
                + ['%livesite%' => Text::_('COM_UDDEIM_MAILS_TAG_LIVESITE')];
        }

        $labels = [];

        foreach (['subject', 'heading', 'intro', 'introquote', 'outro', 'button', 'text', 'empty', 'changed', 'error'] as $name) {
            $labels[$name] = Text::_('COM_UDDEIM_MAILS_' . strtoupper($name));
        }

        $document->addScriptOptions('uddeim.mails', [
            'url'      => Uri::base(true) . '/index.php?option=com_uddeim&format=raw',
            'defaults' => $texts,
            'own'      => json_decode($this->values['mailtexts'], true) ?: new \stdClass(),
            'tags'     => $tags,
            'labels'   => $labels,
        ]);
        $wa = $document->getWebAssetManager();
        $wa->getRegistry()->addExtensionRegistryFile('com_uddeim');
        $wa->useStyle('com_uddeim.admin-mails')->useScript('com_uddeim.admin-mails');
    }

    protected function pageTitle(): string
    {
        return Text::_('COM_UDDEIM_DASHBOARD_MAILS');
    }

    protected function addToolbar(): void
    {
        ToolbarHelper::title(Text::_('COM_UDDEIM_ADM_UDDEIM') . ': ' . $this->pageTitle(), $this->pageIcon());
        ToolbarHelper::save('mails.save', Text::_('COM_UDDEIM_TOOLBAR_SAVE'));
        ToolbarHelper::cancel('mails.cancel', 'JTOOLBAR_CLOSE');
        ToolbarHelper::custom('mails.test', 'envelope', '', Text::_('COM_UDDEIM_CONFIG_TESTMAIL'), false);
    }
}
