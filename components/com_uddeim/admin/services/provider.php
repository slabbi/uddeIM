<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.
// Service provider: lets Joomla 5/6 boot uddeIM as a namespaced MVC component.
// The dispatchers still run the existing legacy entry files (see src/Dispatcher).

defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Uddeim\Component\Uddeim\Administrator\Extension\UddeimComponent;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\Uddeim\\Component\\Uddeim'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Uddeim\\Component\\Uddeim'));

        $container->set(
            ComponentInterface::class,
            static function (Container $container) {
                $component = new UddeimComponent($container->get(ComponentDispatcherFactoryInterface::class));
                $component->setMVCFactory($container->get(MVCFactoryInterface::class));

                return $component;
            }
        );
    }
};
