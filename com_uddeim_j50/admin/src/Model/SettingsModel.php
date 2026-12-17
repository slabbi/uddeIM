<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\FormModel;

/**
 * Global settings form.
 *
 * The form is forms/settings.xml with one fieldset per tab. Labels and
 * descriptions still come from the legacy language constants, so they are
 * set here at runtime. Saving stays in SettingsController with
 * DatabaseConfigWriter, which validates and stores every value.
 */
class SettingsModel extends FormModel
{
    /** Tabs in page order: fieldset name => legacy language constant of the tab title. */
    public const TABS = [
        'messages'    => '_UDDEADM_MESSAGES',
        'display'     => '_UDDEADM_DISPLAY',
        'deletion'    => '_UDDEADM_DELETIONS',
        'integration' => '_UDDEADM_INTEGRATION',
        'email'       => '_UDDEADM_EMAIL',
        'blocking'    => '_UDDEADM_BLOCK',
        'archive'     => '_UDDEADM_ARCHIVE',
        'datetime'    => '_UDDEADM_DATESETTINGS',
        'public'      => '_UDDEADM_PUBLIC',
        'system'      => '_UDDEADM_SYSTEM',
    ];

    /**
     * The bare form definition, without labels or values.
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
     * The settings form with labels, options and the stored values.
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

        $labels = array_filter($this->labels($config), static fn(string $key): bool => $form->getField('config_' . $key) !== false, ARRAY_FILTER_USE_KEY);

        return \UddeimConfigForm::prepare($form, $config, $labels, $this->optionLabels(), $this->units());
    }

    /**
     * [label, description] per setting.
     */
    private function labels(object $config): array
    {
        $labels = ['maxlength' => [_UDDEADM_MAXLENGTH_HEAD, _UDDEADM_MAXLENGTH_EXP], 'allowemoji' => [Text::_('COM_UDDEIM_EMOJI_ENABLE'), Text::_('COM_UDDEIM_EMOJI_ENABLE_DESC')]];
        $labels += ['allowsmile' => [_UDDEADM_ALLOWSMILE_HEAD, _UDDEADM_ALLOWSMILE_EXP], 'animated' => [_UDDEADM_ANIMATED_HEAD, _UDDEADM_ANIMATED_EXP], 'animatedex' => [_UDDEADM_ANIMATEDEX_HEAD, _UDDEADM_ANIMATEDEX_EXP]];
        $labels['longwaitingdays'] = [_UDDEADM_LONGWAITINGDAYS_HEAD, _UDDEADM_LONGWAITINGDAYS_EXP];
        $labels['showtitle'] = [_UDDEADM_SHOWTITLE_HEAD, _UDDEADM_SHOWTITLE_EXP];
        $labels['showsettingslink'] = [_UDDEADM_SHOWSETTINGSLINK_HEAD, _UDDEADM_SHOWSETTINGSLINK_EXP];
        $labels['replytext'] = [_UDDEADM_REPLYTEXT_HEAD, _UDDEADM_REPLYTEXT_EXP];
        $labels['replytruncate'] = [_UDDEADM_TRUNCATE_HEAD, _UDDEADM_TRUNCATE_EXP];
        $labels['showtextcounter'] = [_UDDEADM_SHOWTEXTCOUNTER_HEAD, _UDDEADM_SHOWTEXTCOUNTER_EXP];
        $labels['trashoriginal'] = [_UDDEADM_TRASHORIGINAL_HEAD, _UDDEADM_TRASHORIGINAL_EXP];
        $labels['trashoriginalsent'] = [_UDDEADM_TRASHORIGINALSENT_HEAD, _UDDEADM_TRASHORIGINALSENT_EXP];
        $labels['allowcopytome'] = [_UDDEADM_COPYTOME_HEAD, _UDDEADM_COPYTOME_EXP];
        $labels['allowforwards'] = [_UDDEADM_ALLOWFORWARDS_HEAD, _UDDEADM_ALLOWFORWARDS_EXP];
        $labels['addccline'] = [_UDDEADM_CC_HEAD, _UDDEADM_CC_EXP];
        $labels['allowbb'] = [_UDDEADM_ALLOWBB_HEAD, _UDDEADM_ALLOWBB_EXP];
        $labels['realnames'] = [_UDDEADM_NAMESTEXT, _UDDEADM_NAMESDESC];
        $labels['separator'] = [_UDDEADM_SEPARATOR_HEAD, _UDDEADM_SEPARATOR_EXP];
        $labels['allowmultiplerecipients'] = [_UDDEADM_ALLOWMULTIPLERECIPIENTS_HEAD, _UDDEADM_ALLOWMULTIPLERECIPIENTS_EXP];
        $labels['maxrecipients'] = [_UDDEADM_MAXRECIPIENTS_HEAD, _UDDEADM_MAXRECIPIENTS_EXP];
        $labels['allowmultipleuser'] = [_UDDEADM_ALLOWMULTIPLEUSER_HEAD, _UDDEADM_ALLOWMULTIPLEUSER_EXP];
        $labels['enablelists'] = [_UDDEADM_ENABLELISTS_HEAD, _UDDEADM_ENABLELISTS_EXP];
        $labels['maxonlists'] = [_UDDEADM_MAXONLISTS_HEAD, _UDDEADM_MAXONLISTS_EXP];
        $labels['restrictcon'] = [_UDDEADM_RESTRICTCON_HEAD, _UDDEADM_RESTRICTCON_EXP];
        $labels['restrictrem'] = [_UDDEADM_RESTRICTREM_HEAD, _UDDEADM_RESTRICTREM_EXP];
        $labels['showmenuicons'] = [_UDDEADM_SHOWMENUICONS1_HEAD, _UDDEADM_SHOWMENUICONS1_EXP];
        $labels['enablefilter'] = [_UDDEADM_FILTER_HEAD, _UDDEADM_FILTER_EXP];
        $labels['showmenucount'] = [_UDDEADM_SHOWMENUCOUNT_HEAD, _UDDEADM_SHOWMENUCOUNT_EXP];
        $labels['actionicons'] = [_UDDEADM_SHOWACTIONICONS_HEAD, _UDDEADM_SHOWACTIONICONS_EXP];
        $labels['bottomlineicons'] = [_UDDEADM_SHOWBOTTOMICONS_HEAD, _UDDEADM_SHOWBOTTOMICONS_EXP];
        $labels['showabout'] = [_UDDEADM_SHOWABOUT_HEAD, _UDDEADM_SHOWABOUT_EXP];
        $labels['showhelp'] = [_UDDEADM_SHOWHELP_HEAD, _UDDEADM_SHOWHELP_EXP];
        $labels['allowflagged'] = [_UDDEADM_ALLOWFLAGGED_HEAD, _UDDEADM_ALLOWFLAGGED_EXP];
        $labels['enablereply'] = [_UDDEADM_PMNAV_HEAD, _UDDEADM_PMNAV_EXP];
        $labels['enablesort'] = [_UDDEADM_ENABLESORT_HEAD, _UDDEADM_ENABLESORT_EXP];
        $labels['perpage'] = [_UDDEADM_PERPAGE_HEAD, _UDDEADM_PERPAGE_EXP];
        $labels['firstwordsinbox'] = [_UDDEADM_FIRSTWORDSINBOX_HEAD, _UDDEADM_FIRSTWORDSINBOX_EXP];
        $labels['width'] = [_UDDEADM_WIDTH_HEAD, _UDDEADM_WIDTH_EXP];
        $labels['useautocomplete'] = [_UDDEADM_USEAUTOCOMPLETE_HEAD, _UDDEADM_USEAUTOCOMPLETE_EXP];
        $labels['searchinstring'] = [_UDDEADM_SEARCHINSTRING_HEAD, _UDDEADM_SEARCHINSTRING_EXP];
        $labels['modeshowallusers'] = [_UDDEADM_MODESHOWALLUSERS_HEAD, _UDDEADM_MODESHOWALLUSERS_EXP];
        $labels['restrictallusers'] = [_UDDEADM_RESTRALLUSERS_HEAD, _UDDEADM_RESTRALLUSERS_EXP];
        $labels['hideallusers'] = [_UDDEADM_HIDEALLUSERS_HEAD, _UDDEADM_HIDEALLUSERS_EXP];
        $labels['templatedir'] = [_UDDEADM_TEMPLATEDIR_HEAD, _UDDEADM_TEMPLATEDIR_EXP];
                $labels['cols'] = [Text::_('COM_UDDEIM_CONFIG_COLS'), ''];
        $labels['showonline'] = [_UDDEADM_SHOWONLINE_HEAD, _UDDEADM_SHOWONLINE_EXP];
        $labels['allowpopup'] = [_UDDEADM_POPUP_HEAD, _UDDEADM_POPUP_EXP];
        $labels['popupdefault'] = [_UDDEADM_POPUPDEFAULT_HEAD, _UDDEADM_POPUPDEFAULT_EXP];
        $labels['inboxlimit'] = [_UDDEADM_INBOXLIMIT_HEAD, _UDDEADM_INBOXLIMIT_EXP];
        $labels['showinboxlimit'] = [_UDDEADM_SHOWINBOXLIMIT_HEAD, _UDDEADM_SHOWINBOXLIMIT_EXP];
        $labels['allowemailnotify'] = [_UDDEADM_ALLOWEMAILNOTIFY_HEAD, _UDDEADM_ALLOWEMAILNOTIFY_EXP];
        $labels['notifydefault'] = [_UDDEADM_NOTIFYDEFAULT_HEAD, _UDDEADM_NOTIFYDEFAULT_EXP];
        $labels['emailwithmessage'] = [_UDDEADM_EMAILWITHMESSAGE_HEAD, _UDDEADM_EMAILWITHMESSAGE_EXP];
        $labels['ReadMessagesLifespan'] = [_UDDEADM_DELETEREADAFTER_HEAD, _UDDEADM_DELETEREADAFTER_EXP];
        $labels['ReadMessagesLifespanNote'] = [_UDDEADM_DELETEREADAFTERNOTE_HEAD, _UDDEADM_DELETEREADAFTERNOTE_EXP];
        $labels['UnreadMessagesLifespan'] = [_UDDEADM_DELETEUNREADAFTER_HEAD, _UDDEADM_DELETEUNREADAFTER_EXP];
        $labels['UnreadMessagesLifespanNote'] = [_UDDEADM_DELETEUNREADAFTERNOTE_HEAD, _UDDEADM_DELETEUNREADAFTERNOTE_EXP];
        $labels['SentMessagesLifespan'] = [_UDDEADM_DELETESENTAFTER_HEAD, _UDDEADM_DELETESENTAFTER_EXP];
        $labels['SentMessagesLifespanNote'] = [_UDDEADM_DELETESENTAFTERNOTE_HEAD, _UDDEADM_DELETESENTAFTERNOTE_EXP];
        $labels['TrashLifespan'] = [_UDDEADM_DELETETRASHAFTER_HEAD, _UDDEADM_DELETETRASHAFTER_EXP];
        $labels['TrashLifespanNote'] = [_UDDEADM_DELETETRASHAFTERNOTE_HEAD, _UDDEADM_DELETETRASHAFTERNOTE_EXP];
        $labels['autocompleter'] = [_UDDEADM_AUTOCOMPLETER_HEAD, _UDDEADM_AUTOCOMPLETER_EXP];
        $labels['autocompletestart'] = [_UDDEADM_AUTOCOMPLETESTART_HEAD, _UDDEADM_AUTOCOMPLETESTART_EXP];
        $labels['autoresponder'] = [_UDDEADM_AUTORESPONDER_HEAD, _UDDEADM_AUTORESPONDER_EXP];
        $labels['autoforward'] = [_UDDEADM_AUTOFORWARD_HEAD, _UDDEADM_AUTOFORWARD_EXP];
        $labels['emn_sendername'] = [_UDDEADM_EMN_SENDERNAME_HEAD, _UDDEADM_EMN_SENDERNAME_EXP];
        $labels['encodeheader'] = [_UDDEADM_ENCODEHEADER_HEAD, _UDDEADM_ENCODEHEADER_EXP];
        $labels['dontsefmsglink'] = [_UDDEADM_DONTSEFMSGLINK_HEAD, _UDDEADM_DONTSEFMSGLINK_EXP];
        $labels['waitdays'] = [_UDDEADM_WAITDAYS_HEAD, _UDDEADM_WAITDAYS_EXP];
        $labels['datumsformat'] = [_UDDEADM_DATEFORMAT_HEAD, _UDDEADM_DATEFORMAT_EXP];
        $labels['ldatumsformat'] = [_UDDEADM_LDATEFORMAT_HEAD, _UDDEADM_LDATEFORMAT_EXP];
        // Warning when the Joomla mailer is used (mosMail).
        $labels['emn_sendermail'] = [_UDDEADM_EMN_SENDERMAIL_HEAD, _UDDEADM_EMN_SENDERMAIL_EXP . ($config->mailsystem == 1 ? _UDDEADM_EMN_SENDERMAIL_WARNING : '')];
        $labels['maxarchive'] = [_UDDEADM_MAXARCHIVE_HEAD, _UDDEADM_MAXARCHIVE_EXP];
        $labels['sysm_username'] = [_UDDEADM_SYSM_USERNAME_HEAD, _UDDEADM_SYSM_USERNAME_EXP];
        $labels['connex_listbox'] = [_UDDEADM_CONLISTBOX, _UDDEADM_CONLISTBOXDESC];
        $labels['postboxfull'] = [_UDDEADM_POSTBOXFULL_HEAD, _UDDEADM_POSTBOXFULL_EXP];
        $labels['postboxavatars'] = [_UDDEADM_POSTBOXAVATARS_HEAD, _UDDEADM_POSTBOXAVATARS_EXP];
        $labels['showlistattachment'] = [_UDDEADM_SHOWLISTATTACHMENT_HEAD, _UDDEADM_SHOWLISTATTACHMENT_EXP];
        $labels['maxsizeattachment'] = [_UDDEADM_MAXSIZEATTACHMENT_HEAD, _UDDEADM_MAXSIZEATTACHMENT_EXP];
        $labels['rsslimit'] = [_UDDEADM_RSSLIMIT_HEAD, _UDDEADM_RSSLIMIT_EXP];
        $labels['showigoogle'] = [_UDDEADM_SHOWIGOOGLE_HEAD, _UDDEADM_SHOWIGOOGLE_EXP];
        $labels['languagecharset'] = [_UDDEADM_LANGUAGECHARSET_HEAD, _UDDEADM_LANGUAGECHARSET_EXP];
        $labels['stime'] = [_UDDEADM_STIME_HEAD, _UDDEADM_STIME_EXP];
        $labels['gravatard'] = [_UDDEADM_GRAVATARD_HEAD, _UDDEADM_GRAVATARD_EXP];
        $labels['gravatarr'] = [_UDDEADM_GRAVATARR_HEAD, _UDDEADM_GRAVATARR_EXP];
        $labels['badwords'] = [_UDDEADM_BADWORDS_HEAD, _UDDEADM_BADWORDS_EXP];
        $labels['showgroups'] = [_UDDEADM_SHOWGROUPS_HEAD, _UDDEADM_SHOWGROUPS_EXP];
        $labels['allowsysgm'] = [_UDDEADM_ALLOWTOALL2_HEAD, _UDDEADM_ALLOWTOALL2_EXP];
        $labels['blockalert'] = [_UDDEADM_BLOCKALERT_HEAD, _UDDEADM_BLOCKALERT_EXP];
        $labels['blocksystem'] = [_UDDEADM_BLOCKSYSTEM_HEAD, _UDDEADM_BLOCKSYSTEM_EXP];
        $labels['checkbanned'] = [_UDDEADM_CBBANNED_HEAD, _UDDEADM_CBBANNED_EXP];
        $labels['timedelay'] = [_UDDEADM_TIMEDELAY_HEAD, _UDDEADM_TIMEDELAY_EXP];
        $labels['useitemid'] = [_UDDEADM_USEITEMID_HEAD, _UDDEADM_USEITEMID_EXP];
        $labels['timezone'] = [_UDDEADM_TIMEZONE_HEAD, _UDDEADM_TIMEZONE_EXP];
        $labels['trashrestriction'] = [_UDDEADM_NOTRASHACCESS_HEAD, _UDDEADM_NOTRASHACCESS_EXP];
        $labels['pubemail'] = [_UDDEADM_PUBEMAIL_HEAD, _UDDEADM_PUBEMAIL_EXP];
        $labels['pubfrontenddefault'] = [_UDDEADM_PUBFRONTENDDEF_HEAD, _UDDEADM_PUBFRONTENDDEF_EXP];
        $labels['pubhideallusers'] = [_UDDEADM_PUBHIDEALLUSERS_HEAD, _UDDEADM_PUBHIDEALLUSERS_EXP];
        $labels['pubmodeshowallusers'] = [_UDDEADM_PUBMODESHOWALLUSERS_HEAD, _UDDEADM_PUBMODESHOWALLUSERS_EXP];
        $labels['pubrealnames'] = [_UDDEADM_PUBNAMESTEXT, _UDDEADM_PUBNAMESDESC];
        $labels['pubreplies'] = [_UDDEADM_PUBREPLYS_HEAD, _UDDEADM_PUBREPLYS_EXP];
        $labels['pubsearchinstring'] = [_UDDEADM_SEARCHINSTRING_HEAD, _UDDEADM_SEARCHINSTRING_EXP];
        $labels['pubuseautocomplete'] = [_UDDEADM_USEAUTOCOMPLETE_HEAD, _UDDEADM_USEAUTOCOMPLETE_EXP];
        $labels['emailtrafficenabled'] = [_UDDEADM_STOPALLEMAIL_HEAD, _UDDEADM_STOPALLEMAIL_EXP];
        $labels['charset'] = [_UDDEADM_CHARSET_HEAD, _UDDEADM_CHARSET_EXP];
        $labels['mailcharset'] = [_UDDEADM_MAILCHARSET_HEAD, _UDDEADM_MAILCHARSET_EXP];
        $labels['overwriteitemid'] = [_UDDEADM_OVERWRITEITEMID_HEAD, _UDDEADM_OVERWRITEITEMID_EXP];
        $labels['adminignitiononly'] = [_UDDEADM_ADMINIGNITIONONLY_HEAD, _UDDEADM_ADMINIGNITIONONLY_EXP];
        $labels['fileadminignitiononly'] = [_UDDEADM_FILEADMINIGNITIONONLY_HEAD, _UDDEADM_FILEADMINIGNITIONONLY_EXP];
        $labels['allowurltext'] = [_UDDEADM_ALLOWURLTEXT_HEAD, _UDDEADM_ALLOWURLTEXT_EXP];
        $labels['maxattachments'] = [_UDDEADM_MAXATTACHMENTS_HEAD, _UDDEADM_MAXATTACHMENTS_EXP];
        $labels['usecaptcha'] = [_UDDEADM_USECAPTCHA_HEAD, _UDDEADM_USECAPTCHA_EXP];
        $labels['captchatype'] = [_UDDEADM_CAPTCHATYPE_HEAD, _UDDEADM_CAPTCHATYPE_EXP];
        $labels['captchalen'] = [_UDDEADM_CAPTCHALEN_HEAD, _UDDEADM_CAPTCHALEN_EXP];
        $labels['hideusers'] = [_UDDEADM_HIDEUSERS_HEAD, _UDDEADM_HIDEUSERS_EXP];
        $labels['pubhideusers'] = [_UDDEADM_PUBHIDEUSERS_HEAD, _UDDEADM_PUBHIDEUSERS_EXP];
        $labels['allowedextensions'] = [_UDDEADM_ALLOWEDEXTENSIONS_HEAD, _UDDEADM_ALLOWEDEXTENSIONS_EXP];
        $labels['unblockCBconnections'] = [_UDDEADM_UNBLOCKCB_HEAD, _UDDEADM_UNBLOCKCB_EXP];
        $labels['unprotectdownloads'] = [_UDDEADM_UNPROTECTATTACHMENT_HEAD, _UDDEADM_UNPROTECTATTACHMENT_EXP];
        $labels['csrfprotection'] = [_UDDEADM_CSRFPROTECTION_HEAD, _UDDEADM_CSRFPROTECTION_EXP];
        $labels['recaptchapub'] = [_UDDEADM_RECAPTCHAPUB_HEAD, _UDDEADM_RECAPTCHAPUB_EXP];
        $labels['recaptchaprv'] = [_UDDEADM_RECAPTCHAPRV_HEAD, _UDDEADM_RECAPTCHAPRV_EXP];
        $labels['cryptmode'] = [_UDDEADM_USEENCRYPTION, _UDDEADM_USEENCRYPTIONDESC];
        $labels['mailsystem'] = [_UDDEADM_MAILSYSTEM_HEAD, _UDDEADM_MAILSYSTEM_EXP];
        $labels['groupsadmin'] = [_UDDEADM_GROUPSADMIN_HEAD, _UDDEADM_GROUPSADMIN_EXP];
        $labels['groupsspecial'] = [_UDDEADM_GROUPSSPECIAL_HEAD, _UDDEADM_GROUPSSPECIAL_EXP];
        $labels['allowarchive'] = [_UDDEADM_ALLOWARCHIVE_HEAD, _UDDEADM_ALLOWARCHIVE_EXP];
        $labels['enabledownload'] = [_UDDEADM_ENABLEDOWNLOAD_HEAD, _UDDEADM_ENABLEDOWNLOAD_EXP];
        $labels['longwaitingemail'] = [_UDDEADM_LONGWAITINGEMAIL_HEAD, _UDDEADM_LONGWAITINGEMAIL_EXP];
        $labels['CBgallery'] = [_UDDEADM_CBGALLERY_HEAD, _UDDEADM_CBGALLERY_EXP];
        $labels['connexallowmultipleuser'] = [_UDDEADM_CBALLOWMULTIPLEUSER_HEAD, _UDDEADM_CBALLOWMULTIPLEUSER_EXP];
        $labels['getpiclink'] = [_UDDEADM_THUMBLISTS_HEAD, _UDDEADM_THUMBLISTS_EXP];
        $labels['gravatar'] = [_UDDEADM_GRAVATAR_HEAD, _UDDEADM_GRAVATAR_EXP];
        $labels['showconnex'] = [_UDDEADM_SHOWCONNEX_HEAD, _UDDEADM_SHOWCONNEX_EXP];
        $labels['enableattachment'] = [_UDDEADM_ENABLEATTACHMENT_HEAD, _UDDEADM_ENABLEATTACHMENT_EXP];
        $labels['enablepostbox'] = [_UDDEADM_POSTBOX_HEAD, _UDDEADM_POSTBOX_EXP];
        $labels['reportspam'] = [_UDDEADM_REPORTSPAM_HEAD, _UDDEADM_REPORTSPAM_EXP];
        $labels['modnewusers'] = [_UDDEADM_MODNEWUSERS_HEAD, _UDDEADM_MODNEWUSERS_EXP];
        $labels['modpubusers'] = [_UDDEADM_MODPUBUSERS_HEAD, _UDDEADM_MODNEWUSERS_EXP];
        $labels['pubfrontend'] = [_UDDEADM_PUBFRONTEND_HEAD, _UDDEADM_PUBFRONTEND_EXP];
        $labels['enablerss'] = [_UDDEADM_ENABLERSS_HEAD, _UDDEADM_ENABLERSS_EXP];
        $labels['cols'] = [_UDDEADM_COLSROWS_HEAD . ': ' . Text::_('COM_UDDEIM_CONFIG_COLS'), _UDDEADM_COLSROWS_EXP];
        $labels['rows'] = [_UDDEADM_COLSROWS_HEAD . ': ' . Text::_('COM_UDDEIM_CONFIG_ROWS'), ''];
        $labels['avatarw'] = [_UDDEADM_AVATARWH_HEAD . ': ' . Text::_('COM_UDDEIM_CONFIG_AVATAR_WIDTH'), _UDDEADM_AVATARWH_EXP];
        $labels['avatarh'] = [_UDDEADM_AVATARWH_HEAD . ': ' . Text::_('COM_UDDEIM_CONFIG_AVATAR_HEIGHT'), ''];
        $labels['cryptkey'] = [_UDDEADM_OBFUSCATING_HEAD, _UDDEADM_OBFUSCATING_EXP];
        $labels['showcblink'] = [_UDDEADM_SHOWLINK_HEAD, _UDDEADM_SHOWLINK_EXP];
        $labels['showmenulink'] = [_UDDEADM_SHOWMENULINK_HEAD, _UDDEADM_SHOWMENULINK_EXP];
        $labels['showcbpic'] = [_UDDEADM_SHOWPIC_HEAD, _UDDEADM_SHOWPIC_EXP];
        $labels['blockgroups'] = [_UDDEADM_BLOCKGROUPS_HEAD, _UDDEADM_BLOCKGROUPS_EXP];
        $labels['pubblockgroups'] = [_UDDEADM_PUBBLOCKGROUPS_HEAD, _UDDEADM_PUBBLOCKGROUPS_EXP];
        $labels['attachmentgroups'] = [_UDDEADM_ATTACHMENTGROUPS_HEAD, _UDDEADM_ATTACHMENTGROUPS_EXP];

        // The pruning actions are on the Maintenance page.
        $maintenance = '<br><a href="index.php?option=com_uddeim&amp;view=maintenance">';
        $labels['adminignitiononly'][1] .= $maintenance . _UDDEADM_MAINTENANCE_PRUNE . '</a>';
        $labels['fileadminignitiononly'][1] .= $maintenance . _UDDEADM_FILEMAINTENANCE_PRUNE . '</a>';
        $labels['overwriteitemid'][1] .= ' ' . _UDDEADM_OVERWRITEITEMID_CURRENT . htmlspecialchars((string) uddeIMgetItemidComponent('com_uddeim', $config), ENT_QUOTES, 'UTF-8');

        return $labels;
    }

    /** Option texts per list setting. */
    private function optionLabels(): array
    {
        $templateNames = \DatabaseConfigWriter::policy()['templatedir']['values'];

        return [
            'cryptmode' => ['4'=>_UDDEADM_CRYPT4, '3'=>_UDDEADM_CRYPT3, '2'=>_UDDEADM_CRYPT2, '1'=>_UDDEADM_CRYPT1, '0'=>_UDDEADM_CRYPT0],
            'mailsystem' => ['1'=>_UDDEADM_MAILSYSTEM_MOSMAIL, '0'=>_UDDEADM_MAILSYSTEM_PHPMAIL, '4'=>'php mail - force \r\n [header]'],
            'captchatype' => ['0'=>_UDDEADM_CAPTCHA_INTERNAL, '1'=>_UDDEADM_CAPTCHA_NUM, '2'=>_UDDEADM_CAPTCHA_RECAPTCHA2],
            'usecaptcha' => ['4'=>_UDDEADM_CAPTCHAF4, '3'=>_UDDEADM_CAPTCHAF3, '2'=>_UDDEADM_CAPTCHAF2, '1'=>_UDDEADM_CAPTCHAF1, '0'=>_UDDEADM_CAPTCHAF0],
            'fileadminignitiononly' => ['1' => _UDDEADM_FILEADMINIGNITIONONLY_YES, '0' => _UDDEADM_FILEADMINIGNITIONONLY_NO, '2' => _UDDEADM_FILEADMINIGNITIONONLY_MANUALLY],
            'adminignitiononly' => ['1' => _UDDEADM_ADMINIGNITIONONLY_YES, '0' => _UDDEADM_ADMINIGNITIONONLY_NO, '2' => _UDDEADM_ADMINIGNITIONONLY_MANUALLY],
            'emailtrafficenabled' => ['0' => _UDDEADM_YES, '1' => _UDDEADM_NO],
            'pubrealnames' => ['1' => _UDDEADM_REALNAMES, '0' => _UDDEADM_USERNAMES],
            'pubmodeshowallusers' => ['2' => _UDDEADM_MODESHOWALLUSERS_2, '1' => _UDDEADM_MODESHOWALLUSERS_1, '0' => _UDDEADM_MODESHOWALLUSERS_0],
            'pubhideallusers' => ['3' => _UDDEADM_HIDEALLUSERS_3, '2' => _UDDEADM_HIDEALLUSERS_2, '1' => _UDDEADM_HIDEALLUSERS_1, '0' => _UDDEADM_HIDEALLUSERS_0],
            'pubfrontenddefault' => ['1' => _UDDEADM_PUBDEF1, '0' => _UDDEADM_PUBDEF0],
            'trashrestriction' => ['0' => _UDDEADM_NOTRASHACCESS_0, '1' => _UDDEADM_NOTRASHACCESS_1, '2' => _UDDEADM_NOTRASHACCESS_2],
            'allowsysgm' => ['2' => _UDDEADM_ALLOWTOALL2_2, '1' => _UDDEADM_ALLOWTOALL2_1, '0' => _UDDEADM_ALLOWTOALL2_0],
            'gravatarr' => ['g' => _UDDEADM_GRG, 'pg' => _UDDEADM_GRPG, 'r' => _UDDEADM_GRR, 'x' => _UDDEADM_GRX],
            'gravatard' => ['404' => _UDDEADM_GR404, 'mm' => _UDDEADM_GRMM, 'identicon' => _UDDEADM_GRIDENTICON, 'monsterid' => _UDDEADM_GRMONSTERID, 'wavatar' => _UDDEADM_GRWAVATAR, 'retro' => _UDDEADM_GRRETRO, '' => _UDDEADM_GRDEFAULT],
            'languagecharset' => ['1' => _UDDEADM_LANGUAGECHARSET_UTF8, '0' => _UDDEADM_LANGUAGECHARSET_DEFAULT],
            'postboxfull' => ['2' => _UDDEADM_POSTBOXFULL_2, '1' => _UDDEADM_POSTBOXFULL_1, '0' => _UDDEADM_POSTBOXFULL_0],
            'connex_listbox' => [1 => _UDDEADM_LISTBOX, 0 => _UDDEADM_TABLE],
            'ldatumsformat' => ['j M, H:i' => '5 Aug, 22:40', 'j. M H:i' => '5. Aug 22:40', 'j. M, H:i' => '5. Aug, 22:40', 'j F, H:i' => '5 August, 22:40', 'j. F H:i' => '5. August 22:40', 'j. F, H:i' => '5. August, 22:40', 'd.M. Y, H:i' => '05.Aug. 2007, 22:40', 'j F Y, H:i' => '5 August 2007, 22:40', 'j. F Y H:i' => '5. August 2007 22:40', 'j. F Y, H:i' => '5. August 2007, 22:40', 'M j, H:i' => 'Aug 5, 22:40', 'M j, h:i a' => 'Aug 5, 10:40 pm', 'F j, Y - H:i' => 'August 5, 2007 - 22:40', 'F j, Y - h:i a' => 'August 5, 2007 - 10:40 pm', 'Y-m-d H:i' => '2007-08-05 22:40', 'm/d/y h:i a' => '08/05/07 10:40 pm', 'D, j M - H:i' => 'Tue, 5 Aug - 22:40', 'D, j. M - H:i' => 'Tue, 5. Aug - 22:40', 'D, M j - H:i' => 'Tue, Aug 5 - 22:40', 'D, M j - h:i a' => 'Tue, Aug 5 - 10:40 pm', 'l, j. F - H:i' => 'Tuesday, 5. August - 22:40', 'l, j. F - h:i a' => 'Tuesday, 5. August - 10:40 pm', 'l, j. F Y - H:i' => 'Tuesday, 5. August 2007 - 22:40', 'l, F j - H:i' => 'Tuesday, August 5 - 22:40', 'l, F j - h:i a' => 'Tuesday, August 5 - 10:40 pm', 'l, F j, Y - H:i' => 'Tuesday, August 5, 2005 - 22:40', 'l, \d\e\n j F Y, H:i' => 'Tuesday, den 5 August 2007, 22:40', 'l, \d\e\n j. F Y, H:i' => 'Tuesday, den 5. August 2007, 22:40'],
            'datumsformat' => ['j. n. H:i' => '5. 8. 22:40', 'd.m. H:i' => '05.08. 22:40', 'j.m.y H:i' => '5.08.07 22:40', 'd.m.y H:i' => '05.08.07 22:40', 'd.m.Y, H:i' => '05.08.2007, 22:40', 'j M, H:i' => '5 Aug, 22:40', 'j. M H:i' => '5. Aug 22:40', 'j. M, H:i' => '5. Aug, 22:40', 'j M y, H:i' => '5 Aug 07, 22:40', 'j. M y H:i' => '5. Aug 07 22:40', 'j. M y, H:i' => '5. Aug 07, 22:40', 'M j, H:i' => 'Aug 5, 22:40', 'M j, h:i a' => 'Aug 5, 10:40 pm', 'Y-m-d H:i' => '2007-08-05 22:40', 'm/d/y h:i a' => '08/05/07 10:40 pm'],
            'autoforward' => [2 => _UDDEADM_ADMINSONLY, 3 => _UDDEADM_AUTOFORWARD_SPECIAL, 1 => _UDDEADM_YES, 0 => _UDDEADM_NO],
            'autoresponder' => [2 => _UDDEADM_ADMINSONLY, 1 => _UDDEADM_YES, 0 => _UDDEADM_NO],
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
        return [
            'maxlength' => _UDDEIM_CHARS, 'width' => 'px', 'longwaitingdays' => _UDDEADM_DAYS,
            'ReadMessagesLifespan' => _UDDEADM_DAYS, 'UnreadMessagesLifespan' => _UDDEADM_DAYS,
            'SentMessagesLifespan' => _UDDEADM_DAYS, 'TrashLifespan' => _UDDEADM_DAYS,
            'timezone' => _UDDEADM_HOURS, 'pubhideusers' => 'ID', 'timedelay' => _UDDEADM_SECONDS,
            'useitemid' => 'ID uddeIM', 'maxsizeattachment' => 'bytes',
        ];
    }
}
