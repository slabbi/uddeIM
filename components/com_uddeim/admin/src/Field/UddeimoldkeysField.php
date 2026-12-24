<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Field;

defined('_JEXEC') or die;

use Joomla\CMS\Form\Field\TextField;
use Joomla\CMS\Language\Text;

/**
 * Adds a message key that was used before, to read the messages stored with it.
 * The field is always empty: the remembered keys are not sent to the browser.
 */
class UddeimoldkeysField extends TextField
{
    protected $type = 'Uddeimoldkeys';

    protected function getInput()
    {
        $this->value        = '';
        $this->autocomplete = 'off';
        $this->spellcheck   = false;
        [$known, $unread]   = $this->getCounts();
        $html               = parent::getInput();

        if ($known) {
            $html .= '<div class="form-text">' . Text::sprintf('COM_UDDEIM_CONFIG_OLDKEYS_KNOWN', $known) . '</div>';
        }

        if ($unread) {
            $html .= '<div class="alert alert-warning mt-2 mb-0">' . Text::sprintf('COM_UDDEIM_CONFIG_OLDKEYS_UNREAD', $unread) . '</div>';
        }

        return $html;
    }

    /** @return int[] The number of remembered keys, and of messages whose key is not known. */
    private function getCounts(): array
    {
        $db     = $this->getDatabase();
        $config = new \uddeimconfigclass();
        $keys   = \UddeimConfigDefaults::readingKeys($config->cryptkey, $config->oldcryptkeys);
        $query  = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__uddeim'))
            ->where($db->quoteName('cryptmode') . ' = 1')
            ->where($db->quoteName('crypthash') . " <> ''")
            ->whereNotIn($db->quoteName('crypthash'), array_keys($keys), \Joomla\Database\ParameterType::STRING);

        return [\count(\UddeimConfigDefaults::oldKeys($config->oldcryptkeys)), (int) $db->setQuery($query)->loadResult()];
    }
}
