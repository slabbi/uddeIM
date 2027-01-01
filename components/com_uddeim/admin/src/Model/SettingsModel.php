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
 * The form is forms/settings.xml; labels and descriptions are language keys
 * (COM_UDDEIM_SETTING_*). Helper\SettingsLayout tells where each setting is on
 * the page. Saving stays in
 * SettingsController with DatabaseConfigWriter, which validates and stores
 * every value.
 */
class SettingsModel extends FormModel
{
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
     * @param   bool    $publicPlugin   Public frontend installed: show its settings and group list
     * @param   bool    $attachPlugin   Attachments installed: show the attachment group list
     */
    public function getSettingsForm(object $config, bool $publicPlugin, bool $attachPlugin): Form
    {
        $form = $this->getForm();

        // These have their own page.
        foreach ($form->getFieldset('mails') as $field) {
            $form->removeField($field->fieldname);
        }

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

        return \UddeimConfigForm::prepare($form, $config, $this->optionLabels(), $this->siteDescriptions($config));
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
        $lines         = [3 => Text::sprintf('COM_UDDEIM_ADM_OVERVIEW_LINES', 3), 5 => Text::sprintf('COM_UDDEIM_ADM_OVERVIEW_LINES', 5), 10 => Text::sprintf('COM_UDDEIM_ADM_OVERVIEW_LINES', 10)];
        $off           = [0 => Text::_('COM_UDDEIM_ADM_OVERVIEW_OFF')];

        return [
            'cryptmode' => ['5'=>Text::_('COM_UDDEIM_CRYPTMODE_SITEKEY'), '4'=>Text::_('COM_UDDEIM_ADM_CRYPT4'), '3'=>Text::_('COM_UDDEIM_ADM_CRYPT3'), '2'=>Text::_('COM_UDDEIM_ADM_CRYPT2'), '1'=>Text::_('COM_UDDEIM_ADM_CRYPT1'), '0'=>Text::_('COM_UDDEIM_ADM_CRYPT0')],
            'mailsystem' => ['1'=>Text::_('COM_UDDEIM_ADM_MAILSYSTEM_MOSMAIL'), '0'=>Text::_('COM_UDDEIM_ADM_MAILSYSTEM_PHPMAIL'), '4'=>'php mail - force \r\n [header]'],
            'downloadcheck' => ['0'=>Text::_('COM_UDDEIM_ADM_DOWNLOADCHECK_NONE'), '1'=>Text::_('COM_UDDEIM_ADM_DOWNLOADCHECK_PASSWORD'), '2'=>Text::_('COM_UDDEIM_ADM_DOWNLOADCHECK_CODE')],
            'captchatype' => ['0'=>Text::_('COM_UDDEIM_ADM_CAPTCHA_INTERNAL'), '1'=>Text::_('COM_UDDEIM_ADM_CAPTCHA_NUM'), '2'=>Text::_('COM_UDDEIM_ADM_CAPTCHA_RECAPTCHA2')],
            'usecaptcha' => ['4'=>Text::_('COM_UDDEIM_ADM_CAPTCHAF4'), '3'=>Text::_('COM_UDDEIM_ADM_CAPTCHAF3'), '2'=>Text::_('COM_UDDEIM_ADM_CAPTCHAF2'), '1'=>Text::_('COM_UDDEIM_ADM_CAPTCHAF1'), '0'=>Text::_('COM_UDDEIM_ADM_CAPTCHAF0')],
            'fileadminignitiononly' => ['1' => Text::_('COM_UDDEIM_ADM_FILEADMINIGNITIONONLY_YES'), '0' => Text::_('COM_UDDEIM_ADM_FILEADMINIGNITIONONLY_NO'), '2' => Text::_('COM_UDDEIM_ADM_FILEADMINIGNITIONONLY_MANUALLY'), '3' => Text::_('COM_UDDEIM_SETTING_IGNITION_TASK')],
            'adminignitiononly' => ['1' => Text::_('COM_UDDEIM_ADM_ADMINIGNITIONONLY_YES'), '0' => Text::_('COM_UDDEIM_ADM_ADMINIGNITIONONLY_NO'), '2' => Text::_('COM_UDDEIM_ADM_ADMINIGNITIONONLY_MANUALLY'), '3' => Text::_('COM_UDDEIM_SETTING_IGNITION_TASK')],
            'pubfrontenddefault' => ['1' => Text::_('COM_UDDEIM_ADM_PUBDEF1'), '0' => Text::_('COM_UDDEIM_ADM_PUBDEF0')],
            'trashrestriction' => ['0' => Text::_('COM_UDDEIM_ADM_NOTRASHACCESS_0'), '1' => Text::_('COM_UDDEIM_ADM_NOTRASHACCESS_1'), '2' => Text::_('COM_UDDEIM_ADM_NOTRASHACCESS_2')],
            'allowsysgm' => ['2' => Text::_('COM_UDDEIM_ADM_ALLOWTOALL2_2'), '1' => Text::_('COM_UDDEIM_ADM_ALLOWTOALL2_1'), '0' => Text::_('COM_UDDEIM_ADM_ALLOWTOALL2_0')],
            'gravatarr' => ['g' => Text::_('COM_UDDEIM_ADM_GRG'), 'pg' => Text::_('COM_UDDEIM_ADM_GRPG'), 'r' => Text::_('COM_UDDEIM_ADM_GRR'), 'x' => Text::_('COM_UDDEIM_ADM_GRX')],
            'gravatard' => ['404' => Text::_('COM_UDDEIM_ADM_GR404'), 'mm' => Text::_('COM_UDDEIM_ADM_GRMM'), 'identicon' => Text::_('COM_UDDEIM_ADM_GRIDENTICON'), 'monsterid' => Text::_('COM_UDDEIM_ADM_GRMONSTERID'), 'wavatar' => Text::_('COM_UDDEIM_ADM_GRWAVATAR'), 'retro' => Text::_('COM_UDDEIM_ADM_GRRETRO'), '' => Text::_('COM_UDDEIM_ADM_GRDEFAULT')],
            'postboxfull' => ['2' => Text::_('COM_UDDEIM_ADM_POSTBOXFULL_2'), '1' => Text::_('COM_UDDEIM_ADM_POSTBOXFULL_1'), '0' => Text::_('COM_UDDEIM_ADM_POSTBOXFULL_0')],
            'connex_listbox' => [1 => Text::_('COM_UDDEIM_ADM_LISTBOX'), 0 => Text::_('COM_UDDEIM_ADM_TABLE')],
            'ldatumsformat' => ['j M, H:i' => '5 Aug, 22:40', 'j. M H:i' => '5. Aug 22:40', 'j. M, H:i' => '5. Aug, 22:40', 'j F, H:i' => '5 August, 22:40', 'j. F H:i' => '5. August 22:40', 'j. F, H:i' => '5. August, 22:40', 'd.M. Y, H:i' => '05.Aug. 2007, 22:40', 'j F Y, H:i' => '5 August 2007, 22:40', 'j. F Y H:i' => '5. August 2007 22:40', 'j. F Y, H:i' => '5. August 2007, 22:40', 'M j, H:i' => 'Aug 5, 22:40', 'M j, h:i a' => 'Aug 5, 10:40 pm', 'F j, Y - H:i' => 'August 5, 2007 - 22:40', 'F j, Y - h:i a' => 'August 5, 2007 - 10:40 pm', 'Y-m-d H:i' => '2007-08-05 22:40', 'm/d/y h:i a' => '08/05/07 10:40 pm', 'D, j M - H:i' => 'Tue, 5 Aug - 22:40', 'D, j. M - H:i' => 'Tue, 5. Aug - 22:40', 'D, M j - H:i' => 'Tue, Aug 5 - 22:40', 'D, M j - h:i a' => 'Tue, Aug 5 - 10:40 pm', 'l, j. F - H:i' => 'Tuesday, 5. August - 22:40', 'l, j. F - h:i a' => 'Tuesday, 5. August - 10:40 pm', 'l, j. F Y - H:i' => 'Tuesday, 5. August 2007 - 22:40', 'l, F j - H:i' => 'Tuesday, August 5 - 22:40', 'l, F j - h:i a' => 'Tuesday, August 5 - 10:40 pm', 'l, F j, Y - H:i' => 'Tuesday, August 5, 2005 - 22:40', 'l, \d\e\n j F Y, H:i' => 'Tuesday, den 5 August 2007, 22:40', 'l, \d\e\n j. F Y, H:i' => 'Tuesday, den 5. August 2007, 22:40'],
            'datumsformat' => ['j. n. H:i' => '5. 8. 22:40', 'd.m. H:i' => '05.08. 22:40', 'j.m.y H:i' => '5.08.07 22:40', 'd.m.y H:i' => '05.08.07 22:40', 'd.m.Y, H:i' => '05.08.2007, 22:40', 'j M, H:i' => '5 Aug, 22:40', 'j. M H:i' => '5. Aug 22:40', 'j. M, H:i' => '5. Aug, 22:40', 'j M y, H:i' => '5 Aug 07, 22:40', 'j. M y H:i' => '5. Aug 07 22:40', 'j. M y, H:i' => '5. Aug 07, 22:40', 'M j, H:i' => 'Aug 5, 22:40', 'M j, h:i a' => 'Aug 5, 10:40 pm', 'Y-m-d H:i' => '2007-08-05 22:40', 'm/d/y h:i a' => '08/05/07 10:40 pm'],
            'autoforward' => [2 => Text::_('COM_UDDEIM_ADM_ADMINSONLY'), 3 => Text::_('COM_UDDEIM_ADM_AUTOFORWARD_SPECIAL'), 1 => Text::_('COM_UDDEIM_ADM_YES'), 0 => Text::_('COM_UDDEIM_ADM_NO')],
            'autoresponder' => [2 => Text::_('COM_UDDEIM_ADM_ADMINSONLY'), 1 => Text::_('COM_UDDEIM_ADM_YES'), 0 => Text::_('COM_UDDEIM_ADM_NO')],
            'apiread' => [0 => Text::_('COM_UDDEIM_ADM_NO'), 1 => Text::_('COM_UDDEIM_APIREAD_OWN'), 2 => Text::_('COM_UDDEIM_APIREAD_ALL')],
            'autocompletestart' => [1 => 1, 2 => 2, 3 => 3],
            'autocompleter' => [1 => Text::_('COM_UDDEIM_ADM_AUTOCOMPLETER_1'), 2 => Text::_('COM_UDDEIM_ADM_AUTOCOMPLETER_2')],
            'emailwithmessage' => [2 => Text::_('COM_UDDEIM_ADM_ADDEMAIL_ADMIN'), 1 => Text::_('COM_UDDEIM_ADM_YES'), 0 => Text::_('COM_UDDEIM_ADM_NO')],
            'notifydefault' => [2 => Text::_('COM_UDDEIM_ADM_NOTIFYDEF_2'), 1 => Text::_('COM_UDDEIM_ADM_NOTIFYDEF_1'), 0 => Text::_('COM_UDDEIM_ADM_NOTIFYDEF_0')],
            'allowemailnotify' => [2 => Text::_('COM_UDDEIM_ADM_ADMINSONLY'), 1 => Text::_('COM_UDDEIM_ADM_YES'), 0 => Text::_('COM_UDDEIM_ADM_NO')],
            'templatedir' => array_combine($templateNames, $templateNames),
            'hideallusers' => [0 => Text::_('COM_UDDEIM_ADM_HIDEALLUSERS_0'), 1 => Text::_('COM_UDDEIM_ADM_HIDEALLUSERS_1'), 2 => Text::_('COM_UDDEIM_ADM_HIDEALLUSERS_2'), 3 => Text::_('COM_UDDEIM_ADM_HIDEALLUSERS_3')],
            'restrictallusers' => [0 => Text::_('COM_UDDEIM_ADM_RESTRALLUSERS_0'), 1 => Text::_('COM_UDDEIM_ADM_RESTRALLUSERS_1'), 2 => Text::_('COM_UDDEIM_ADM_RESTRALLUSERS_2')],
            'modeshowallusers' => [0 => Text::_('COM_UDDEIM_ADM_MODESHOWALLUSERS_0'), 1 => Text::_('COM_UDDEIM_ADM_MODESHOWALLUSERS_1'), 2 => Text::_('COM_UDDEIM_ADM_MODESHOWALLUSERS_2')],
            'enablefilter' => [0 => Text::_('COM_UDDEIM_ADM_FILTER_P0'), 1 => Text::_('COM_UDDEIM_ADM_FILTER_P1'), 2 => Text::_('COM_UDDEIM_ADM_FILTER_P2'), 3 => Text::_('COM_UDDEIM_ADM_FILTER_P3')],
            'showmenuicons' => [1 => Text::_('COM_UDDEIM_MENUICONS_P1'), 2 => Text::_('COM_UDDEIM_MENUICONS_P2'), 3 => Text::_('COM_UDDEIM_MENUICONS_P3'), 0 => Text::_('COM_UDDEIM_MENUICONS_P0')],
            'restrictcon' => [3 => Text::_('COM_UDDEIM_ADM_RESTRICTCON3'), 2 => Text::_('COM_UDDEIM_ADM_RESTRICTCON2'), 1 => Text::_('COM_UDDEIM_ADM_RESTRICTCON1'), 0 => Text::_('COM_UDDEIM_ADM_RESTRICTCON0')],
            'enablelists' => [3 => Text::_('COM_UDDEIM_ADM_ENABLELISTS_3'), 2 => Text::_('COM_UDDEIM_ADM_ENABLELISTS_2'), 1 => Text::_('COM_UDDEIM_ADM_ENABLELISTS_1'), 0 => Text::_('COM_UDDEIM_ADM_ENABLELISTS_0')],
            'separator' => [1 => Text::_('COM_UDDEIM_ADM_SEPARATOR_P1'), 0 => Text::_('COM_UDDEIM_ADM_SEPARATOR_P0')],
            'realnames' => [1 => Text::_('COM_UDDEIM_ADM_REALNAMES'), 0 => Text::_('COM_UDDEIM_ADM_USERNAMES')],
            'allowbb' => [2 => Text::_('COM_UDDEIM_ADM_YES'), 1 => Text::_('COM_UDDEIM_ADM_FONTFORMATONLY'), 0 => Text::_('COM_UDDEIM_ADM_NO')],
            'listview' => [0 => Text::_('COM_UDDEIM_ADM_LISTVIEW_0'), 1 => Text::_('COM_UDDEIM_ADM_LISTVIEW_1')],
            'overviewmessages' => $lines,
            'overviewnotices' => $off + $lines,
            'overviewflagged' => $off + $lines,
            'overviewforum' => $off + $lines,
            'overviewconnections' => $off + $lines,
            'showsettingslink' => [2 => Text::_('COM_UDDEIM_ADM_SHOWSETTINGS_ATBOTTOM'), 1 => Text::_('COM_UDDEIM_ADM_YES'), 0 => Text::_('COM_UDDEIM_ADM_NO')],
        ];
    }

    /** Units, shown after the field. */
    public function getUnits(): array
    {
        $days = Text::_('COM_UDDEIM_SETTING_UNIT_DAYS');

        return [
            'maxlength' => Text::_('COM_UDDEIM_SETTING_UNIT_CHARS'), 'width' => 'px', 'longwaitingdays' => $days,
            'ReadMessagesLifespan' => $days, 'UnreadMessagesLifespan' => $days,
            'SentMessagesLifespan' => $days, 'TrashLifespan' => $days, 'reportlifespan' => $days, 'noticelifespan' => $days,
            'timezone' => Text::_('COM_UDDEIM_SETTING_UNIT_HOURS'), 'avatarw' => 'px', 'avatarh' => 'px', 'waitdays' => $days,
            'timedelay' => Text::_('COM_UDDEIM_SETTING_UNIT_SECONDS'), 'pubtimedelay' => Text::_('COM_UDDEIM_SETTING_UNIT_SECONDS'), 'maxsizeattachment' => 'bytes',
        ];
    }
}
