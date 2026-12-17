<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;

/**
 * Global settings: save, cancel and the archive choice.
 *
 * DatabaseConfigWriter stays authoritative for validation and storage; the
 * settings page is the native view=settings.
 */
class SettingsController extends BaseController
{
    private const SETTINGS_URL = 'index.php?option=com_uddeim&view=settings';

    /**
     * Save configuration fields; omitted values remain unchanged.
     */
    public function save(): void
    {
        $this->setRedirect(self::SETTINGS_URL);

        if (!$this->checkToken('post', false) || !$this->app->getIdentity()->authorise('core.admin', 'com_uddeim')) {
            $this->app->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_SAVE_REFUSED'), 'warning');

            return;
        }

        // Libraries, premium plugins, $config and the legacy language constants.
        require JPATH_ADMINISTRATOR . '/components/com_uddeim/admin.bootstrap.php';

        if ($config->version != $configversion) {
            // The settings page converts an outdated configuration first.
            $this->app->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_SAVE_STALE'), 'warning');

            return;
        }

        $post = $this->input->post->getArray([], null, 'raw');
        $this->app->setUserState('com_uddeim.edit.settings.data', null);
        require_once $pathtoadmin.'/DatabaseConfigWriter.php';
        try {
            $reader = new \DatabaseConfigReader(uddeIMgetDatabase(), $config);
            $archiveDisabled = (new \DatabaseConfigWriter(uddeIMgetDatabase(), $reader))->save($post, (string)$this->app->get('secret'));
            if ($archiveDisabled) $this->app->getSession()->set('com_uddeim.archive_decision', true);
            elseif (($post['config_allowarchive'] ?? null) === '1') $this->app->getSession()->set('com_uddeim.archive_decision', false);
            $this->app->enqueueMessage(_UDDEADM_SETTINGSSAVED, 'message');
        } catch (\StaleConfigFormException $e) {
            $this->app->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_SAVE_STALE'), 'warning');
        } catch (\UnknownConfigFormFieldException $e) {
            $this->app->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_SAVE_UNKNOWN_FIELD'), 'warning');
        } catch (\ConfigFieldValidationException $e) {
            $app = $this->app;
            $labels = self::feedbackLabels();
            $feedback = [];
            foreach (\UddeimValidationMessages::translate($e->errors, $app->getLanguage()) as $field => $message) {
                $feedback[$field] = ['label' => $labels[$field] ?? $field, 'message' => $message];
            }
            // Only reviewed, non-sensitive migrated fields; never persist arbitrary POST data.
            $draft = [];
            foreach (['cols', 'rows', 'showonline', 'allowpopup', 'popupdefault', 'inboxlimit', 'showinboxlimit', 'allowemailnotify', 'notifydefault', 'emailwithmessage', 'ReadMessagesLifespan', 'ReadMessagesLifespanNote', 'UnreadMessagesLifespan', 'UnreadMessagesLifespanNote', 'SentMessagesLifespan', 'SentMessagesLifespanNote', 'TrashLifespan', 'TrashLifespanNote', 'autocompleter', 'autocompletestart', 'autoresponder', 'autoforward', 'emn_sendername', 'encodeheader', 'dontsefmsglink', 'waitdays', 'datumsformat', 'ldatumsformat', 'emn_sendermail', 'maxarchive', 'sysm_username', 'connex_listbox', 'avatarw', 'avatarh', 'postboxfull', 'postboxavatars', 'showlistattachment', 'maxsizeattachment', 'rsslimit', 'showigoogle', 'languagecharset', 'stime', 'gravatard', 'gravatarr', 'restrictcon', 'hideallusers', 'restrictallusers', 'modeshowallusers', 'searchinstring', 'useautocomplete', 'width', 'firstwordsinbox', 'perpage', 'enablesort', 'enablereply', 'allowflagged', 'showhelp', 'showabout', 'bottomlineicons', 'actionicons', 'showmenucount', 'enablefilter', 'showmenuicons', 'restrictrem', 'allowmultiplerecipients', 'maxrecipients', 'allowmultipleuser', 'enablelists', 'maxonlists', 'replytext', 'separator', 'realnames', 'allowbb', 'addccline', 'allowforwards', 'allowcopytome', 'trashoriginalsent', 'trashoriginal', 'showtextcounter', 'replytruncate', 'maxlength', 'showtitle', 'showsettingslink', 'allowemoji', 'allowsmile', 'animated', 'animatedex', 'longwaitingdays'] as $key) {
                $value = $post['config_' . $key] ?? null;
                if (is_string($value) && strlen($value) <= 1000 && preg_match('//u', $value) && !preg_match('/[\x00-\x1f\x7f]/', $value)) {
                    $draft[$key] = $value;
                }
            }
            $app->setUserState('com_uddeim.edit.settings.data', ['stamp' => $post['settings_stamp'], 'values' => $draft, 'feedback' => $feedback]);
        } catch (\DomainException|\JsonException $e) {
            $this->app->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_SAVE_INVALID'), 'warning');
        }
    }

    /**
     * After archiving was switched off: leave the archived messages, or move them
     * back to the inbox. Asked once on the settings page, never done by Save itself.
     */
    public function archive(): void
    {
        $this->setRedirect(self::SETTINGS_URL);

        $session  = $this->app->getSession();
        $decision = $this->input->post->getCmd('archive_decision', '');

        if (!$this->checkToken('post', false) || !$this->app->getIdentity()->authorise('core.admin', 'com_uddeim')
            || !$session->get('com_uddeim.archive_decision') || !\in_array($decision, ['leave', 'inbox'], true)) {
            $this->app->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_ARCHIVE_REFUSED'), 'warning');

            return;
        }

        require JPATH_ADMINISTRATOR . '/components/com_uddeim/admin.bootstrap.php';

        // Only while archiving is still switched off.
        if ($storedContext->allowarchive !== 0) {
            $this->app->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_ARCHIVE_REFUSED'), 'warning');

            return;
        }

        if ($decision === 'inbox') {
            // Same update as the original archive choice.
            $db = uddeIMgetDatabase();
            $db->setQuery(
                $db->getQuery(true)
                    ->update($db->quoteName('#__uddeim'))
                    ->set($db->quoteName('archived') . ' = 0')
                    ->where($db->quoteName('archived') . ' = 1')
            )->execute();
        }

        $session->set('com_uddeim.archive_decision', false);
        $this->app->enqueueMessage(Text::_('COM_UDDEIM_CONFIG_ARCHIVE_COMPLETED'), 'message');
    }

    /**
     * Leave the settings without saving.
     */
    public function cancel(): void
    {
        $this->checkToken();
        $this->app->setUserState('com_uddeim.edit.settings.data', null);
        $this->setRedirect('index.php?option=com_uddeim');
    }

    /**
     * Labels for server-side validation feedback, keyed by configuration name.
     */
    private static function feedbackLabels(): array
    {
        return [
                'restrictcon' => _UDDEADM_RESTRICTCON_HEAD,
                'restrictrem' => _UDDEADM_RESTRICTREM_HEAD,
                'allowmultiplerecipients' => _UDDEADM_ALLOWMULTIPLERECIPIENTS_HEAD,
                'maxrecipients' => _UDDEADM_MAXRECIPIENTS_HEAD,
                'allowmultipleuser' => _UDDEADM_ALLOWMULTIPLEUSER_HEAD,
                'enablelists' => _UDDEADM_ENABLELISTS_HEAD,
                'maxonlists' => _UDDEADM_MAXONLISTS_HEAD,
                'replytext' => _UDDEADM_REPLYTEXT_HEAD,
                'replytruncate' => _UDDEADM_TRUNCATE_HEAD,
                'showtextcounter' => _UDDEADM_SHOWTEXTCOUNTER_HEAD,
                'trashoriginal' => _UDDEADM_TRASHORIGINAL_HEAD,
                'trashoriginalsent' => _UDDEADM_TRASHORIGINALSENT_HEAD,
                'allowcopytome' => _UDDEADM_COPYTOME_HEAD,
                'allowforwards' => _UDDEADM_ALLOWFORWARDS_HEAD,
                'addccline' => _UDDEADM_CC_HEAD,
                'allowbb' => _UDDEADM_ALLOWBB_HEAD,
                'realnames' => _UDDEADM_NAMESTEXT,
                'separator' => _UDDEADM_SEPARATOR_HEAD,
                'showmenuicons' => _UDDEADM_SHOWMENUICONS1_HEAD,
                'enablefilter' => _UDDEADM_FILTER_HEAD,
                'showmenucount' => _UDDEADM_SHOWMENUCOUNT_HEAD,
                'actionicons' => _UDDEADM_SHOWACTIONICONS_HEAD,
                'bottomlineicons' => _UDDEADM_SHOWBOTTOMICONS_HEAD,
                'showabout' => _UDDEADM_SHOWABOUT_HEAD,
                'showhelp' => _UDDEADM_SHOWHELP_HEAD,
                'allowflagged' => _UDDEADM_ALLOWFLAGGED_HEAD,
                'enablereply' => _UDDEADM_PMNAV_HEAD,
                'enablesort' => _UDDEADM_ENABLESORT_HEAD,
                'perpage' => _UDDEADM_PERPAGE_HEAD,
                'firstwordsinbox' => _UDDEADM_FIRSTWORDSINBOX_HEAD,
                'width' => _UDDEADM_WIDTH_HEAD,
                'useautocomplete' => _UDDEADM_USEAUTOCOMPLETE_HEAD,
                'searchinstring' => _UDDEADM_SEARCHINSTRING_HEAD,
                'modeshowallusers' => _UDDEADM_MODESHOWALLUSERS_HEAD,
                'restrictallusers' => _UDDEADM_RESTRALLUSERS_HEAD,
                'hideallusers' => _UDDEADM_HIDEALLUSERS_HEAD,
                'templatedir' => _UDDEADM_TEMPLATEDIR_HEAD,
                'cols' => Text::_('COM_UDDEIM_CONFIG_COLS'),
                'rows' => Text::_('COM_UDDEIM_CONFIG_ROWS'),
                'showonline' => _UDDEADM_SHOWONLINE_HEAD,
                'allowpopup' => _UDDEADM_POPUP_HEAD,
                'popupdefault' => _UDDEADM_POPUPDEFAULT_HEAD,
                'inboxlimit' => _UDDEADM_INBOXLIMIT_HEAD,
                'showinboxlimit' => _UDDEADM_SHOWINBOXLIMIT_HEAD,
                'allowemailnotify' => _UDDEADM_ALLOWEMAILNOTIFY_HEAD,
                'notifydefault' => _UDDEADM_NOTIFYDEFAULT_HEAD,
                'emailwithmessage' => _UDDEADM_EMAILWITHMESSAGE_HEAD,
                'ReadMessagesLifespan' => _UDDEADM_DELETEREADAFTER_HEAD,
                'ReadMessagesLifespanNote' => _UDDEADM_DELETEREADAFTERNOTE_HEAD,
                'UnreadMessagesLifespan' => _UDDEADM_DELETEUNREADAFTER_HEAD,
                'UnreadMessagesLifespanNote' => _UDDEADM_DELETEUNREADAFTERNOTE_HEAD,
                'SentMessagesLifespan' => _UDDEADM_DELETESENTAFTER_HEAD,
                'SentMessagesLifespanNote' => _UDDEADM_DELETESENTAFTERNOTE_HEAD,
                'TrashLifespan' => _UDDEADM_DELETETRASHAFTER_HEAD,
                'TrashLifespanNote' => _UDDEADM_DELETETRASHAFTERNOTE_HEAD,
                'autocompleter' => _UDDEADM_AUTOCOMPLETER_HEAD,
                'autocompletestart' => _UDDEADM_AUTOCOMPLETESTART_HEAD,
                'autoresponder' => _UDDEADM_AUTORESPONDER_HEAD,
                'autoforward' => _UDDEADM_AUTOFORWARD_HEAD,
                'emn_sendername' => _UDDEADM_EMN_SENDERNAME_HEAD,
                'encodeheader' => _UDDEADM_ENCODEHEADER_HEAD,
                'dontsefmsglink' => _UDDEADM_DONTSEFMSGLINK_HEAD,
                'waitdays' => _UDDEADM_WAITDAYS_HEAD,
                'datumsformat' => _UDDEADM_DATEFORMAT_HEAD,
                'ldatumsformat' => _UDDEADM_LDATEFORMAT_HEAD,
                'emn_sendermail' => _UDDEADM_EMN_SENDERMAIL_HEAD,
                'maxarchive' => _UDDEADM_MAXARCHIVE_HEAD,
                'sysm_username' => _UDDEADM_SYSM_USERNAME_HEAD,
                'connex_listbox' => _UDDEADM_CONLISTBOX,
                'avatarw' => Text::_('COM_UDDEIM_CONFIG_AVATAR_WIDTH'),
                'avatarh' => Text::_('COM_UDDEIM_CONFIG_AVATAR_HEIGHT'),
                'postboxfull' => _UDDEADM_POSTBOXFULL_HEAD,
                'postboxavatars' => _UDDEADM_POSTBOXAVATARS_HEAD,
                'showlistattachment' => _UDDEADM_SHOWLISTATTACHMENT_HEAD,
                'maxsizeattachment' => _UDDEADM_MAXSIZEATTACHMENT_HEAD,
                'rsslimit' => _UDDEADM_RSSLIMIT_HEAD,
                'showigoogle' => _UDDEADM_SHOWIGOOGLE_HEAD,
                'languagecharset' => _UDDEADM_LANGUAGECHARSET_HEAD,
                'stime' => _UDDEADM_STIME_HEAD,
                'gravatard' => _UDDEADM_GRAVATARD_HEAD,
                'gravatarr' => _UDDEADM_GRAVATARR_HEAD,
                'badwords' => _UDDEADM_BADWORDS_HEAD,
                'showgroups' => _UDDEADM_SHOWGROUPS_HEAD,
                'allowsysgm' => _UDDEADM_ALLOWTOALL2_HEAD,
                'blockalert' => _UDDEADM_BLOCKALERT_HEAD,
                'blocksystem' => _UDDEADM_BLOCKSYSTEM_HEAD,
                'checkbanned' => _UDDEADM_CBBANNED_HEAD,
                'timedelay' => _UDDEADM_TIMEDELAY_HEAD,
                'useitemid' => _UDDEADM_USEITEMID_HEAD,
                'timezone' => _UDDEADM_TIMEZONE_HEAD,
                'trashrestriction' => _UDDEADM_NOTRASHACCESS_HEAD,
                'pubemail' => _UDDEADM_PUBEMAIL_HEAD,
                'pubfrontenddefault' => _UDDEADM_PUBFRONTENDDEF_HEAD,
                'pubhideallusers' => _UDDEADM_PUBHIDEALLUSERS_HEAD,
                'pubmodeshowallusers' => _UDDEADM_PUBMODESHOWALLUSERS_HEAD,
                'pubrealnames' => _UDDEADM_PUBNAMESTEXT,
                'pubreplies' => _UDDEADM_PUBREPLYS_HEAD,
                'pubsearchinstring' => _UDDEADM_SEARCHINSTRING_HEAD,
                'pubuseautocomplete' => _UDDEADM_USEAUTOCOMPLETE_HEAD,
                'emailtrafficenabled' => _UDDEADM_STOPALLEMAIL_HEAD,
                'charset' => _UDDEADM_CHARSET_HEAD,
                'mailcharset' => _UDDEADM_MAILCHARSET_HEAD,
                'overwriteitemid' => _UDDEADM_OVERWRITEITEMID_HEAD,
                'adminignitiononly' => _UDDEADM_ADMINIGNITIONONLY_HEAD,
                'fileadminignitiononly' => _UDDEADM_FILEADMINIGNITIONONLY_HEAD,
                'allowurltext' => _UDDEADM_ALLOWURLTEXT_HEAD,
                'maxattachments' => _UDDEADM_MAXATTACHMENTS_HEAD,
                'maxlength' => _UDDEADM_MAXLENGTH_HEAD,
                'showtitle' => _UDDEADM_SHOWTITLE_HEAD,
                'longwaitingdays' => _UDDEADM_LONGWAITINGDAYS_HEAD,
                'showsettingslink' => _UDDEADM_SHOWSETTINGSLINK_HEAD,
                'allowemoji' => Text::_('COM_UDDEIM_EMOJI_ENABLE'),
        ];
    }
}
