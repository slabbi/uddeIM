<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;
use Uddeim\Plugin\System\Modern\Extension\Modern;

return new class implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(PluginInterface::class, function (Container $container) {
            $config = (array) PluginHelper::getPlugin('system', 'uddeimmodern');
            // Joomla 5 needs the dispatcher here. Joomla 6 sets it later.
            $plugin = version_compare(JVERSION, '6.0', '<')
                ? new Modern($container->get(DispatcherInterface::class), $config)
                : new Modern($config);
            $plugin->setApplication(Factory::getApplication());

            return $plugin;
        });
    }
};
