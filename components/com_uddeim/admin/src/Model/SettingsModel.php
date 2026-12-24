<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\FormModel;
use Uddeim\Component\Uddeim\Administrator\Helper\ReturnUrl;

/**
 * Global settings form.
 *
 * The form is forms/settings.xml with one fieldset per tab; labels and
 * descriptions are language keys (COM_UDDEIM_SETTING_*). Saving stays in
 * SettingsController with DatabaseConfigWriter, which validates and stores
 * every value.
 */
class SettingsModel extends FormModel
{
    /** Tabs in page order: the fieldsets of forms/settings.xml. */
    public const TABS = ['messages', 'display', 'deletion', 'integration', 'email', 'blocking', 'archive', 'datetime', 'public', 'system'];

    /**
     * The bare form definition, without values.
     *
     * @param   array    $data      Not used.
     * @param   boolean  $loadData  Not used: values are bound by getSettingsForm().
     */
    public function getForm($data = [], $loadData = false)
    {
        require_once JPATH_ADMINISTRATOR . '/components/com_uddeim/DatabaseConfigWriter.php';
        require_once JPATH_ADMINISTRATOR . '/components/com_uddeim/ConfigForm.php';

        return $this->loadForm('com_uddeim.settings', 'settings', ['control' => false, 'load_data' => false]);
    }

    /**
     * The settings form with options and the stored values.
     *
     * @param   object  $config         Configuration to show (stored values for editable fields)
     * @param   bool    $publicPlugin   Public frontend installed: show its tab and group list
     * @param   bool    $attachPlugin   Attachments installed: show the attachment group list
     */
    public function getSettingsForm(object $config, bool $publicPlugin, bool $attachPlugin): Form
    {
        $form = $this->getForm();

        // Settings of features that are not installed are not shown, and so not sent:
        // the writer keeps their stored values. Same as the former page.
        if (!$publicPlugin) {
            foreach ($form->getFieldset('public') as $field) {
                $form->removeField($field->fieldname);
            }
            $form->removeField('config_pubblockgroups');
        }

        if (!$attachPlugin) {
            $form->removeField('config_attachmentgroups');
        }

        return \UddeimConfigForm::prepare($form, $config, $this->optionLabels(), $this->units(), $this->siteDescriptions($config));
    }

    /** Move all archived messages back to the inbox, after archiving was switched off. */
    public function moveArchivedToInbox(): void
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__uddeim'))
            ->set($db->quoteName('archived') . ' = 0')
            ->where($db->quoteName('archived') . ' = 1');
        $db->setQuery($query)->execute();
    }

    /**
     * Description parts that depend on the site, added after the translated description.
     */
    private function siteDescriptions(object $config): array
    {
        // The pruning actions are on the Maintenance page.
        $url         = ReturnUrl::from('index.php?option=com_uddeim&view=maintenance', 'index.php?option=com_uddeim&view=settings');
        $maintenance = '<br><a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">';

        $extra = [
            'adminignitiononly'     => $maintenance . Text::_('COM_UDDEIM_SETTING_PRUNE_LINK') . '</a>',
            'fileadminignitiononly' => $maintenance . Text::_('COM_UDDEIM_SETTING_FILEPRUNE_LINK') . '</a>',
            'overwriteitemid'       => ' ' . Text::_('COM_UDDEIM_SETTING_ITEMID_CURRENT') . htmlspecialchars((string) uddeIMgetItemidComponent('com_uddeim', $config), ENT_QUOTES, 'UTF-8'),
        ];

        // Warning when the Joomla mailer is used (mosMail).
        if ($config->mailsystem == 1) {
            $extra['emn_sendermail'] = Text::_('COM_UDDEIM_SETTING_EMN_SENDERMAIL_WARNING');
        }

        // Where the key file is, or that it is missing.
        if ($config->cryptmode == 5) {
            $extra['cryptmode'] = ' ' . Text::sprintf(uddeIMsiteKey() !== null ? 'COM_UDDEIM_SETTING_CRYPTMODE_KEYFILE' : 'COM_UDDEIM_SETTING_CRYPTMODE_KEYFILE_MISSING',
                htmlspecialchars(basename(uddeIMsiteKeyFile()), ENT_QUOTES, 'UTF-8'));
        }

        return $extra;
    }

    /** Option texts per list setting. */
    private function optionLabels(): array
    {
        $templateNames = \DatabaseConfigWriter::policy()['templatedir']['values'];

        return [
            'cryptmode' => ['5'=>Text::_('COM_UDDEIM_CRYPTMODE_SITEKEY'), '4'=>_UDDEADM_CRYPT4, '3'=>_UDDEADM_CRYPT3, '2'=>_UDDEADM_CRYPT2, '1'=>_UDDEADM_CRYPT1, '0'=>_UDDEADM_CRYPT0],
            'mailsystem' => ['1'=>_UDDEADM_MAILSYSTEM_MOSMAIL, '0'=>_UDDEADM_MAILSYSTEM_PHPMAIL, '4'=>'php mail - force \r\n [header]'],
            'captchatype' => ['0'=>_UDDEADM_CAPTCHA_INTERNAL, '1'=>_UDDEADM_CAPTCHA_NUM, '2'=>_UDDEADM_CAPTCHA_RECAPTCHA2],
            'usecaptcha' => ['4'=>_UDDEADM_CAPTCHAF4, '3'=>_UDDEADM_CAPTCHAF3, '2'=>_UDDEADM_CAPTCHAF2, '1'=>_UDDEADM_CAPTCHAF1, '0'=>_UDDEADM_CAPTCHAF0],
            'fileadminignitiononly' => ['1' => _UDDEADM_FILEADMINIGNITIONONLY_YES, '0' => _UDDEADM_FILEADMINIGNITIONONLY_NO, '2' => _UDDEADM_FILEADMINIGNITIONONLY_MANUALLY, '3' => Text::_('COM_UDDEIM_SETTING_IGNITION_TASK')],
            'adminignitiononly' => ['1' => _UDDEADM_ADMINIGNITIONONLY_YES, '0' => _UDDEADM_ADMINIGNITIONONLY_NO, '2' => _UDDEADM_ADMINIGNITIONONLY_MANUALLY, '3' => Text::_('COM_UDDEIM_SETTING_IGNITION_TASK')],
            'emailtrafficenabled' => ['0' => _UDDEADM_YES, '1' => _UDDEADM_NO],
            'pubrealnames' => ['1' => _UDDEADM_REALNAMES, '0' => _UDDEADM_USERNAMES],
            'pubmodeshowallusers' => ['2' => _UDDEADM_MODESHOWALLUSERS_2, '1' => _UDDEADM_MODESHOWALLUSERS_1, '0' => _UDDEADM_MODESHOWALLUSERS_0],
            'pubhideallusers' => ['3' => _UDDEADM_HIDEALLUSERS_3, '2' => _UDDEADM_HIDEALLUSERS_2, '1' => _UDDEADM_HIDEALLUSERS_1, '0' => _UDDEADM_HIDEALLUSERS_0],
            'pubfrontenddefault' => ['1' => _UDDEADM_PUBDEF1, '0' => _UDDEADM_PUBDEF0],
            'trashrestriction' => ['0' => _UDDEADM_NOTRASHACCESS_0, '1' => _UDDEADM_NOTRASHACCESS_1, '2' => _UDDEADM_NOTRASHACCESS_2],
            'allowsysgm' => ['2' => _UDDEADM_ALLOWTOALL2_2, '1' => _UDDEADM_ALLOWTOALL2_1, '0' => _UDDEADM_ALLOWTOALL2_0],
            'gravatarr' => ['g' => _UDDEADM_GRG, 'pg' => _UDDEADM_GRPG, 'r' => _UDDEADM_GRR, 'x' => _UDDEADM_GRX],
            'gravatard' => ['404' => _UDDEADM_GR404, 'mm' => _UDDEADM_GRMM, 'identicon' => _UDDEADM_GRIDENTICON, 'monsterid' => _UDDEADM_GRMONSTERID, 'wavatar' => _UDDEADM_GRWAVATAR, 'retro' => _UDDEADM_GRRETRO, '' => _UDDEADM_GRDEFAULT],
            'postboxfull' => ['2' => _UDDEADM_POSTBOXFULL_2, '1' => _UDDEADM_POSTBOXFULL_1, '0' => _UDDEADM_POSTBOXFULL_0],
            'connex_listbox' => [1 => _UDDEADM_LISTBOX, 0 => _UDDEADM_TABLE],
            'ldatumsformat' => ['j M, H:i' => '5 Aug, 22:40', 'j. M H:i' => '5. Aug 22:40', 'j. M, H:i' => '5. Aug, 22:40', 'j F, H:i' => '5 August, 22:40', 'j. F H:i' => '5. August 22:40', 'j. F, H:i' => '5. August, 22:40', 'd.M. Y, H:i' => '05.Aug. 2007, 22:40', 'j F Y, H:i' => '5 August 2007, 22:40', 'j. F Y H:i' => '5. August 2007 22:40', 'j. F Y, H:i' => '5. August 2007, 22:40', 'M j, H:i' => 'Aug 5, 22:40', 'M j, h:i a' => 'Aug 5, 10:40 pm', 'F j, Y - H:i' => 'August 5, 2007 - 22:40', 'F j, Y - h:i a' => 'August 5, 2007 - 10:40 pm', 'Y-m-d H:i' => '2007-08-05 22:40', 'm/d/y h:i a' => '08/05/07 10:40 pm', 'D, j M - H:i' => 'Tue, 5 Aug - 22:40', 'D, j. M - H:i' => 'Tue, 5. Aug - 22:40', 'D, M j - H:i' => 'Tue, Aug 5 - 22:40', 'D, M j - h:i a' => 'Tue, Aug 5 - 10:40 pm', 'l, j. F - H:i' => 'Tuesday, 5. August - 22:40', 'l, j. F - h:i a' => 'Tuesday, 5. August - 10:40 pm', 'l, j. F Y - H:i' => 'Tuesday, 5. August 2007 - 22:40', 'l, F j - H:i' => 'Tuesday, August 5 - 22:40', 'l, F j - h:i a' => 'Tuesday, August 5 - 10:40 pm', 'l, F j, Y - H:i' => 'Tuesday, August 5, 2005 - 22:40', 'l, \d\e\n j F Y, H:i' => 'Tuesday, den 5 August 2007, 22:40', 'l, \d\e\n j. F Y, H:i' => 'Tuesday, den 5. August 2007, 22:40'],
            'datumsformat' => ['j. n. H:i' => '5. 8. 22:40', 'd.m. H:i' => '05.08. 22:40', 'j.m.y H:i' => '5.08.07 22:40', 'd.m.y H:i' => '05.08.07 22:40', 'd.m.Y, H:i' => '05.08.2007, 22:40', 'j M, H:i' => '5 Aug, 22:40', 'j. M H:i' => '5. Aug 22:40', 'j. M, H:i' => '5. Aug, 22:40', 'j M y, H:i' => '5 Aug 07, 22:40', 'j. M y H:i' => '5. Aug 07 22:40', 'j. M y, H:i' => '5. Aug 07, 22:40', 'M j, H:i' => 'Aug 5, 22:40', 'M j, h:i a' => 'Aug 5, 10:40 pm', 'Y-m-d H:i' => '2007-08-05 22:40', 'm/d/y h:i a' => '08/05/07 10:40 pm'],
            'autoforward' => [2 => _UDDEADM_ADMINSONLY, 3 => _UDDEADM_AUTOFORWARD_SPECIAL, 1 => _UDDEADM_YES, 0 => _UDDEADM_NO],
            'autoresponder' => [2 => _UDDEADM_ADMINSONLY, 1 => _UDDEADM_YES, 0 => _UDDEADM_NO],
            'apiread' => [0 => _UDDEADM_NO, 1 => Text::_('COM_UDDEIM_APIREAD_OWN'), 2 => Text::_('COM_UDDEIM_APIREAD_ALL')],
            'autocompletestart' => [1 => 1, 2 => 2, 3 => 3],
            'autocompleter' => [1 => _UDDEADM_AUTOCOMPLETER_1, 2 => _UDDEADM_AUTOCOMPLETER_2],
            'emailwithmessage' => [2 => _UDDEADM_ADDEMAIL_ADMIN, 1 => _UDDEADM_YES, 0 => _UDDEADM_NO],
            'notifydefault' => [2 => _UDDEADM_NOTIFYDEF_2, 1 => _UDDEADM_NOTIFYDEF_1, 0 => _UDDEADM_NOTIFYDEF_0],
            'allowemailnotify' => [2 => _UDDEADM_ADMINSONLY, 1 => _UDDEADM_YES, 0 => _UDDEADM_NO],
            'templatedir' => array_combine($templateNames, $templateNames),
            'hideallusers' => [0 => _UDDEADM_HIDEALLUSERS_0, 1 => _UDDEADM_HIDEALLUSERS_1, 2 => _UDDEADM_HIDEALLUSERS_2, 3 => _UDDEADM_HIDEALLUSERS_3],
            'restrictallusers' => [0 => _UDDEADM_RESTRALLUSERS_0, 1 => _UDDEADM_RESTRALLUSERS_1, 2 => _UDDEADM_RESTRALLUSERS_2],
            'modeshowallusers' => [0 => _UDDEADM_MODESHOWALLUSERS_0, 1 => _UDDEADM_MODESHOWALLUSERS_1, 2 => _UDDEADM_MODESHOWALLUSERS_2],
            'enablefilter' => [0 => _UDDEADM_FILTER_P0, 1 => _UDDEADM_FILTER_P1, 2 => _UDDEADM_FILTER_P2, 3 => _UDDEADM_FILTER_P3],
            'showmenuicons' => [1 => _UDDEIM_MENUICONS_P1, 2 => _UDDEIM_MENUICONS_P2, 3 => _UDDEIM_MENUICONS_P3, 0 => _UDDEIM_MENUICONS_P0],
            'restrictcon' => [3 => _UDDEADM_RESTRICTCON3, 2 => _UDDEADM_RESTRICTCON2, 1 => _UDDEADM_RESTRICTCON1, 0 => _UDDEADM_RESTRICTCON0],
            'enablelists' => [3 => _UDDEADM_ENABLELISTS_3, 2 => _UDDEADM_ENABLELISTS_2, 1 => _UDDEADM_ENABLELISTS_1, 0 => _UDDEADM_ENABLELISTS_0],
            'separator' => [1 => _UDDEADM_SEPARATOR_P1, 0 => _UDDEADM_SEPARATOR_P0],
            'realnames' => [1 => _UDDEADM_REALNAMES, 0 => _UDDEADM_USERNAMES],
            'allowbb' => [2 => _UDDEADM_YES, 1 => _UDDEADM_FONTFORMATONLY, 0 => _UDDEADM_NO],
            'showsettingslink' => [2 => _UDDEADM_SHOWSETTINGS_ATBOTTOM, 1 => _UDDEADM_YES, 0 => _UDDEADM_NO],
        ];
    }

    /** Units, shown after the label. */
    private function units(): array
    {
        $days = Text::_('COM_UDDEIM_SETTING_UNIT_DAYS');

        return [
            'maxlength' => Text::_('COM_UDDEIM_SETTING_UNIT_CHARS'), 'width' => 'px', 'longwaitingdays' => $days,
            'ReadMessagesLifespan' => $days, 'UnreadMessagesLifespan' => $days,
            'SentMessagesLifespan' => $days, 'TrashLifespan' => $days,
            'timezone' => Text::_('COM_UDDEIM_SETTING_UNIT_HOURS'), 'pubhideusers' => 'ID',
            'timedelay' => Text::_('COM_UDDEIM_SETTING_UNIT_SECONDS'), 'useitemid' => 'ID uddeIM', 'maxsizeattachment' => 'bytes',
        ];
    }
}
