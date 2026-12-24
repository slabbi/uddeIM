<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;
use Uddeim\Plugin\Task\Uddeim\Extension\Uddeim;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            function (Container $container) {
                // Older versions of Joomla 5 need the dispatcher here.
                $plugin = new Uddeim($container->get(DispatcherInterface::class), (array) PluginHelper::getPlugin('task', 'uddeim'));
                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            }
        );
    }
};
