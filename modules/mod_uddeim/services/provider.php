<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

defined('_JEXEC') or die;

use Joomla\CMS\Extension\Service\Provider\HelperFactory;
use Joomla\CMS\Extension\Service\Provider\Module;
use Joomla\CMS\Extension\Service\Provider\ModuleDispatcherFactory;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new ModuleDispatcherFactory('\\Uddeim\\Module\\Uddeim'));
        $container->registerServiceProvider(new HelperFactory('\\Uddeim\\Module\\Uddeim\\Site\\Helper'));
        $container->registerServiceProvider(new Module());
    }
};
