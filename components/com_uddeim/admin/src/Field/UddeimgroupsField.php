<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Field;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\CheckboxesField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\Database\DatabaseInterface;

/**
 * Joomla user groups as checkboxes, for the group settings (blockgroups,
 * pubblockgroups, attachmentgroups). The stored value is a comma-separated
 * list of group ids.
 *
 * A hidden "<name>_present" marker is sent with the checkboxes, so that the
 * settings writer can tell "nothing selected" apart from "field not shown".
 */
class UddeimgroupsField extends CheckboxesField
{
    protected $type = 'Uddeimgroups';

    protected function getOptions()
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select([$db->quoteName('id'), $db->quoteName('title')])
            ->from($db->quoteName('#__usergroups'))
            ->order($db->quoteName('id'));

        $options = [];

        foreach ($db->setQuery($query)->loadObjectList() as $group) {
            $option          = HTMLHelper::_('select.option', (string) $group->id, $group->title);
            $option->checked = false;
            $options[]       = $option;
        }

        return $options;
    }

    protected function getInput()
    {
        // Same value format as stored: "1,2,8" or an empty string.
        if (!\is_array($this->value)) {
            $this->value = $this->value === '' || $this->value === null ? [] : explode(',', (string) $this->value);
        }

        return parent::getInput()
            . '<input type="hidden" name="' . htmlspecialchars($this->fieldname . '_present', ENT_QUOTES, 'UTF-8') . '" value="1">';
    }
}
