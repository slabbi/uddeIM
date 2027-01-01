<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\FormModel;
use Uddeim\Component\Uddeim\Administrator\Helper\LegacyBootstrap;
use Uddeim\Component\Uddeim\Administrator\Helper\MailboxLimit;
use Uddeim\Component\Uddeim\Administrator\Table\EmnTable;

/** The settings of one user (one #__uddeim_emn row). */
class EmnModel extends FormModel
{
    /** User state with what was typed when saving failed. */
    public const TYPED = 'com_uddeim.edit.emn.data';

    /** Only these columns are changed by the form. */
    private const FIELDS = ['status', 'popup', 'public', 'moderated', 'locked', 'mailboxlimit', 'autoresponder', 'autorespondertext', 'autoforward', 'autoforwardid'];

    public function getForm($data = [], $loadData = true)
    {
        return $this->loadForm('com_uddeim.emn', 'emn', ['control' => 'jform', 'load_data' => false]);
    }

    /** The form with the settings of a user; without settings of their own these are the defaults of the site. */
    public function getUserForm(int $userId): Form
    {
        $app   = Factory::getApplication();
        $form  = $this->getForm();
        $typed = (array) $app->getUserState(self::TYPED, []);
        $app->setUserState(self::TYPED, null);

        // An empty field shows the limit that applies then.
        $form->setFieldAttribute('mailboxlimit', 'hint', (string) MailboxLimit::findInherited($userId, LegacyBootstrap::load()['config'], uddeIMgetGID($userId))[0]);

        if ((int) ($typed['userid'] ?? 0) === $userId) {
            $form->bind($typed);

            return $form;
        }

        $row  = $this->loadRow($userId);
        $data = $row ? array_intersect_key(get_object_vars($row), array_flip(self::FIELDS)) : $this->defaults($userId);

        // As on the site: an empty text shows the default text.
        if (trim((string) $data['autorespondertext']) === '') {
            $data['autorespondertext'] = Text::_('COM_UDDEIM_AUTORESPONDER_DEFAULT');
        }

        $form->bind($data);

        return $form;
    }

    /**
     * Save the settings of an existing user. Without a row of their own, the user gets one.
     *
     * @param array $data The posted form; getErrors() tells what is wrong with it
     */
    public function saveUser(int $userId, array $data): bool
    {
        if ($userId <= 0 || !$this->userExists($userId)) {
            $this->setError(Text::_('JERROR_ALERTNOAUTHOR'));

            return false;
        }

        $data = $this->validate($this->getForm(), $data);

        if ($data === false) {
            return false;
        }

        $config = LegacyBootstrap::load()['config'];
        $row    = $this->loadRow($userId);
        $isNew  = $row === null;

        if ($isNew) {
            uddeIMinsertEMNdefaults($userId, $config);
            $row = $this->loadRow($userId);
        }

        $data = array_intersect_key($data, array_flip(self::FIELDS));

        // Switching a feature off keeps the stored text or forward target.
        if (empty($data['autoresponder'])) {
            unset($data['autorespondertext']);
        } else {
            $text = uddeIMcleanText((string) ($data['autorespondertext'] ?? ''));

            if ((int) $config->maxlength > 0) {
                $text = uddeIM_utf8_substr($config->languagecharset, $text, 0, (int) $config->maxlength);
            }

            $data['autorespondertext'] = uddeIMcolumnText($text, '#__uddeim_emn', 'autorespondertext');
        }

        if (empty($data['autoforward'])) {
            unset($data['autoforwardid']);
        }

        if ($row->save($data)) {
            return true;
        }

        $this->setError($row->getError());

        if ($isNew) {
            $row->delete($row->id);
        }

        return false;
    }

    /** The oldest row, the one that uddeIM reads; null when the user has no settings. */
    private function loadRow(int $userId): ?EmnTable
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('MIN(' . $db->quoteName('id') . ')')
            ->from($db->quoteName('#__uddeim_emn'))
            ->where($db->quoteName('userid') . ' = ' . $userId);
        $id = (int) $db->setQuery($query)->loadResult();

        /** @var EmnTable $row */
        $row = $this->getTable('Emn');

        return $id && $row->load($id) ? $row : null;
    }

    /** What applies to a user without settings, the same as in uddeIMinsertEMNdefaults(). */
    private function defaults(int $userId): array
    {
        $config = LegacyBootstrap::load()['config'];

        return [
            'status'            => (int) $config->notifydefault,
            'popup'             => (int) $config->popupdefault,
            'public'            => (int) $config->pubfrontenddefault,
            'moderated'         => uddeIMisReggedOnly(uddeIMgetGID($userId), $config) ? (int) $config->modnewusers : 0,
            'locked'            => 0,
            'mailboxlimit'      => null,
            'autoresponder'     => 0,
            'autorespondertext' => '',
            'autoforward'       => 0,
            'autoforwardid'     => 0,
        ];
    }

    private function userExists(int $userId): bool
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__users'))->where($db->quoteName('id') . ' = ' . $userId);

        return (int) $db->setQuery($query)->loadResult() === 1;
    }
}
