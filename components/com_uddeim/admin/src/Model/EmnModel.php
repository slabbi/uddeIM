<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Uddeim\Component\Uddeim\Administrator\Helper\LegacyBootstrap;

/**
 * Autoresponder and autoforward of one user (one #__uddeim_emn row).
 * Rows are only created by "Create settings" in the list, never here.
 */
class EmnModel extends AdminModel
{
    public $typeAlias = 'com_uddeim.emn';

    /** Only these columns are changed by the edit form. */
    private const EDIT_FIELDS = ['id', 'autoresponder', 'autorespondertext', 'autoforward', 'autoforwardid'];

    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm('com_uddeim.emn', 'emn', ['control' => 'jform', 'load_data' => $loadData]);

        return $form ?: false;
    }

    protected function loadFormData()
    {
        $data = Factory::getApplication()->getUserState('com_uddeim.edit.emn.data', []);

        if (empty($data)) {
            $data = $this->getItem();

            if (!$data || !$data->id) {
                return [];
            }

            // As before: an empty autoresponder text shows the default text.
            if ($data && trim((string) $data->autorespondertext) === '') {
                LegacyBootstrap::load();
                $data->autorespondertext = Text::_('COM_UDDEIM_AUTORESPONDER_DEFAULT');
            }
        }

        $this->preprocessData('com_uddeim.emn', $data);

        return $data;
    }

    public function save($data)
    {
        $id = (int) ($data['id'] ?? 0);

        // Editing only: the row must exist and belong to an existing user.
        if ($id <= 0 || !$this->rowExists($id)) {
            $this->setError(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'));

            return false;
        }

        $data = array_intersect_key($data, array_flip(self::EDIT_FIELDS));
        $item = $this->getItem($id);

        // As before: switching a feature off keeps the stored text or forward target.
        if (empty($data['autoresponder'])) {
            $data['autorespondertext'] = (string) $item->autorespondertext;
        } else {
            $legacy = LegacyBootstrap::load();
            $config = $legacy['config'];
            $text   = strip_tags((string) ($data['autorespondertext'] ?? ''));

            if ((int) $config->maxlength > 0) {
                $text = uddeIM_utf8_substr($config->languagecharset, $text, 0, (int) $config->maxlength);
            }

            $data['autorespondertext'] = uddeIMcolumnText($text, '#__uddeim_emn', 'autorespondertext');
        }

        if (empty($data['autoforward'])) {
            $data['autoforwardid'] = (int) $item->autoforwardid;
        }

        return parent::save($data);
    }

    /** True when the settings row exists and its user still exists. */
    public function rowExists(int $id): bool
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__uddeim_emn', 'e'))
            ->join('INNER', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('e.userid'))
            ->where($db->quoteName('e.id') . ' = :id')
            ->bind(':id', $id, \Joomla\Database\ParameterType::INTEGER);

        return (int) $db->setQuery($query)->loadResult() === 1;
    }

    /** The user this row belongs to, for the page heading. */
    public function getOwner(int $id): ?object
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['u.name', 'u.username']))
            ->from($db->quoteName('#__uddeim_emn', 'e'))
            ->join('INNER', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('e.userid'))
            ->where($db->quoteName('e.id') . ' = :id')
            ->bind(':id', $id, \Joomla\Database\ParameterType::INTEGER);

        return $db->setQuery($query)->loadObject() ?: null;
    }
}
