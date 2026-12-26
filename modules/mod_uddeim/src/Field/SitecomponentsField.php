<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Module\Uddeim\Site\Field;

defined('_JEXEC') or die;

use Joomla\CMS\Form\Field\ComponentsField;

/** The components with pages on the site, without uddeIM: the notification never appears there. */
class SitecomponentsField extends ComponentsField
{
    protected $type = 'Sitecomponents';

    protected function getOptions()
    {
        return array_values(array_filter(
            parent::getOptions(),
            static fn (object $option): bool => !\in_array($option->value, ['com_uddeim', 'com_ajax'], true)
                && is_dir(JPATH_SITE . '/components/' . $option->value)
        ));
    }
}
