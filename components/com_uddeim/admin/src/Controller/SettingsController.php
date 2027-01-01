<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Uddeim\Component\Uddeim\Administrator\Helper\Actions;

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

        if (!$this->checkToken('post', false) || !$this->app->getIdentity()->authorise('core.manage', 'com_uddeim')) {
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
            $writer = new \DatabaseConfigWriter(uddeIMgetDatabase(), $reader);
            $archiveDisabled = $writer->save($post, (string)$this->app->get('secret'));
            if ($archiveDisabled) $this->app->getSession()->set('com_uddeim.archive_decision', true);
            elseif (($post['config_allowarchive'] ?? null) === '1') $this->app->getSession()->set('com_uddeim.archive_decision', false);
            $this->app->enqueueMessage(Text::_('COM_UDDEIM_ADM_SETTINGSSAVED'), 'message');

            if ($writer->changed) {
                // Only the names: a value can be a secret key.
                $labels = self::feedbackLabels();
                Actions::tell('settings.save', [], ['settings' => implode(', ', array_map(static fn (string $name): string => $labels[$name] ?? $name, $writer->changed))]);
            }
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
            $draft = self::draft($post);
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

        if (!$this->checkToken('post', false) || !$this->app->getIdentity()->authorise('core.manage', 'com_uddeim')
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
            $this->getModel('Settings', 'Administrator', ['ignore_request' => true])->moveArchivedToInbox();
            Actions::tell('settings.unarchive');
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
     * What was entered, to show it again after a refused save. The secret keys
     * are left out: they are not stored in the session.
     */
    private static function draft(array $post): array
    {
        $draft = [];

        foreach ($post as $name => $value) {
            if (!preg_match('/^config_(\w+)$/D', (string) $name, $match) || \in_array($match[1], ['cryptkey', 'oldcryptkeys', 'recaptchaprv'], true)) {
                continue;
            }

            if (str_ends_with($match[1], '_present')) {
                // Group checkboxes: nothing selected is also a choice.
                $key    = substr($match[1], 0, -8);
                $groups = $post['config_' . $key] ?? [];

                if (\is_array($groups)) {
                    $draft[$key] = array_values(array_filter($groups, static fn($id): bool => \is_string($id) && ctype_digit($id)));
                }
            } elseif ($match[1] === 'grouprules') {
                foreach (\is_array($value) ? $value : [] as $id => $row) {
                    if (\is_array($row)) {
                        $draft['grouprules'][(int) $id] = [
                            'mode'   => \is_string($row['mode'] ?? null) ? preg_replace('/\W/', '', $row['mode']) : 'parent',
                            'to'     => array_values(array_filter((array) ($row['to'] ?? []), static fn($group): bool => \is_string($group) && ctype_digit($group))),
                            'max'    => \is_string($row['max'] ?? null) ? substr(preg_replace('/[^\d-]/', '', $row['max']), 0, 10) : '',
                            'stored' => \is_string($row['stored'] ?? null) ? substr(preg_replace('/[^\d-]/', '', $row['stored']), 0, 10) : '',
                        ];
                    }
                }
            } elseif (\is_string($value) && \strlen($value) <= 10000 && preg_match('//u', $value) && !preg_match('/[\x00-\x1f\x7f]/', $value)) {
                $draft[$match[1]] = $value;
            }
        }

        return $draft;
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
