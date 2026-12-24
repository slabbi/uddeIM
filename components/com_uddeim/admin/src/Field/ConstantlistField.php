<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Field;

defined('_JEXEC') or die;

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;

/**
 * A list field for the filters of the administrator pages.
 *
 * With letters="true" the options a ... z are added after the XML options.
 */
class ConstantlistField extends ListField
{
    protected $type = 'Constantlist';

    protected function getOptions()
    {
        $options = parent::getOptions();

        if ((string) $this->element['letters'] === 'true') {
            foreach (range('a', 'z') as $letter) {
                $options[] = HTMLHelper::_('select.option', $letter, $letter . '...');
            }
        }

        return $options;
    }
}
