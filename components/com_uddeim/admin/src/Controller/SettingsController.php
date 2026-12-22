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

        // Read every field unfiltered: Joomla 6 ignores a default filter in getArray() and would
        // use each submitted value as its own filter name. DatabaseConfigWriter validates.
        $post = [];
        foreach (array_keys($this->input->post->getArray()) as $name) {
            $post[$name] = $this->input->post->get($name, null, 'raw');
        }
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
            foreach (['cols', 'rows', 'showonline', 'allowpopup', 'popupdefault', 'inboxlimit', 'showinboxlimit', 'allowemailnotify', 'notifydefault', 'emailwithmessage', 'ReadMessagesLifespan', 'ReadMessagesLifespanNote', 'UnreadMessagesLifespan', 'UnreadMessagesLifespanNote', 'SentMessagesLifespan', 'SentMessagesLifespanNote', 'TrashLifespan', 'TrashLifespanNote', 'autocompleter', 'autocompletestart', 'autoresponder', 'autoforward', 'emn_sendername', 'encodeheader', 'dontsefmsglink', 'waitdays', 'datumsformat', 'ldatumsformat', 'emn_sendermail', 'maxarchive', 'sysm_username', 'connex_listbox', 'avatarw', 'avatarh', 'postboxfull', 'postboxavatars', 'showlistattachment', 'maxsizeattachment', 'rsslimit', 'showigoogle', 'languagecharset', 'stime', 'gravatard', 'gravatarr', 'restrictcon', 'hideallusers', 'restrictallusers', 'modeshowallusers', 'searchinstring', 'useautocomplete', 'width', 'firstwordsinbox', 'perpage', 'enablesort', 'enablereply', 'allowflagged', 'showhelp', 'bottomlineicons', 'actionicons', 'showmenucount', 'enablefilter', 'showmenuicons', 'restrictrem', 'allowmultiplerecipients', 'maxrecipients', 'allowmultipleuser', 'enablelists', 'maxonlists', 'replytext', 'separator', 'realnames', 'allowbb', 'addccline', 'allowforwards', 'allowcopytome', 'trashoriginalsent', 'trashoriginal', 'showtextcounter', 'replytruncate', 'maxlength', 'showtitle', 'showsettingslink', 'allowemoji', 'allowsmile', 'animated', 'animatedex', 'longwaitingdays'] as $key) {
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
     * Labels for server-side validation feedback, keyed by configuration name:
     * the translated label of the field in forms/settings.xml.
     */
    private static function feedbackLabels(): array
    {
        $labels = [];
        $xml    = simplexml_load_file(JPATH_ADMINISTRATOR . '/components/com_uddeim/forms/settings.xml', \SimpleXMLElement::class, LIBXML_NONET);

        foreach ($xml ? $xml->xpath('//field[@label]') : [] as $field) {
            $labels[substr((string) $field['name'], 7)] = Text::_((string) $field['label']);
        }

        return $labels;
    }
}
