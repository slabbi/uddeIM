<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Field;

defined('_JEXEC') or die;

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;

/**
 * A list field whose option texts are uddeIM language constants
 * (for example _UDDEADM_USERSET_YES). uddeIM still keeps most administrator
 * texts as PHP constants; this field shows them until they move to INI files.
 *
 * With letters="true" the options a ... z are added after the XML options.
 */
class ConstantlistField extends ListField
{
    protected $type = 'Constantlist';

    protected function getOptions()
    {
        $options = [];

        foreach ($this->element->xpath('option') as $option) {
            $text = trim((string) $option);
            $options[] = HTMLHelper::_('select.option', (string) $option['value'], self::text($text));
        }

        if ((string) $this->element['letters'] === 'true') {
            foreach (range('a', 'z') as $letter) {
                $options[] = HTMLHelper::_('select.option', $letter, $letter . '...');
            }
        }

        return $options;
    }

    protected function getLayoutData()
    {
        $data = parent::getLayoutData();

        if (!empty($this->element['label'])) {
            $data['label'] = self::text((string) $this->element['label']);
        }

        return $data;
    }

    /** The constant's value when it is defined, otherwise the text as a language key. */
    private static function text(string $text): string
    {
        if (preg_match('/^_UDDE[A-Z0-9_]+$/D', $text) && \defined($text)) {
            return (string) \constant($text);
        }

        return \Joomla\CMS\Language\Text::_($text);
    }
}
