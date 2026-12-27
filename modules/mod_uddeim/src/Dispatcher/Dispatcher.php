<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Module\Uddeim\Site\Dispatcher;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;
use Uddeim\Component\Uddeim\Site\Service\Fault;

class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    /** In the colour of the text, so it fits every template. */
    private const ENVELOPE = '<svg class="uddeim-notifier-envelope" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"'
        . ' stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 7 10 7 10-7"/></svg>';

    /** A fault in this module must not replace the whole page by an error page. The reason is in the log of Joomla. */
    public function dispatch()
    {
        // Show nothing when uddeIM is not installed or is disabled.
        if (!ComponentHelper::isEnabled('com_uddeim')) {
            return;
        }

        ob_start();

        try {
            parent::dispatch();
            $output = ob_get_clean();

            // Without text, Joomla also leaves out the title of the module.
            if (trim($output) !== '') {
                echo $output;
            }
        } catch (\Throwable $e) {
            ob_end_clean();

            if (JDEBUG) {
                throw $e;
            }

            if (class_exists(Fault::class)) {
                Fault::log($e, 'mod_uddeim');
            }
        }
    }

    protected function getLayoutData(): array|false
    {
        $data   = parent::getLayoutData();
        $params = $data['params'];
        $helper = $this->getHelperFactory()->getHelper('UddeimHelper');
        $state  = $helper->getState($params);
        $hidden = (bool) $params->get('uddhidenotifier', 0);

        if ($state->notice === null) {
            $helper->addScript($this->module, $params, $state);
        }

        if ($hidden) {
            return false;
        }

        $helper->addStyle();

        // The styles of uddeIM use an id, and an id can be on a page only once. The layout "icon" does not need it.
        static $used = false;
        $data['containerId'] = '';

        if (!$used && !str_ends_with((string) $params->get('layout', ''), ':icon')) {
            $data['containerId'] = $state->count ? 'uddeim-modulenew' : 'uddeim-module';
            $used                = true;
        }

        $data['config']      = $helper->getConfiguration();
        $data['envelope']    = self::ENVELOPE;
        $data['state']       = $state;
        $data['show']        = (int) $params->get('uddshowmsg', 1);
        $data['messages']    = $state->count && \in_array($data['show'], [1, 2], true) ? $helper->getMessages($params, $data['show'] === 1) : [];

        return $data;
    }
}
