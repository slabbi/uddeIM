<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Plugin\System\UddeimChat\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** Tells the administrator why there is no chat window on the site. Without a problem there is nothing to see. */
final class WarningField extends FormField
{
    protected $type = 'Warning';

    public function renderField($options = []): string
    {
        $text = $this->findProblem();

        return $text === '' ? '' : '<div class="alert alert-warning">' . $text . '</div>';
    }

    protected function getInput(): string
    {
        return '';
    }

    private function findProblem(): string
    {
        try {
            $component = ComponentHelper::isEnabled('com_uddeim') ? Factory::getApplication()->bootComponent('com_uddeim') : null;
            $api       = $component && method_exists($component, 'getApi') ? $component->getApi() : null;

            if (!$api || $api->version() < 7) {
                return Text::_('PLG_SYSTEM_UDDEIM_CHAT_WARNING_UDDEIM');
            }

            return (int) $api->getConfiguration()->apiread
                ? '' : Text::sprintf('PLG_SYSTEM_UDDEIM_CHAT_WARNING_READ', Route::_('index.php?option=com_uddeim&view=settings'));
        } catch (\Throwable) {
            return Text::_('PLG_SYSTEM_UDDEIM_CHAT_WARNING_UDDEIM');
        }
    }
}
