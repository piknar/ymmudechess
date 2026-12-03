<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Ymmude\Plugin\Content\Ymmudechess\Extension\Ymmudechess;

return new class implements ServiceProviderInterface
{
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            $container->lazy(
                Ymmudechess::class,
                function (Container $container) {
                    $config = (array) PluginHelper::getPlugin('content', 'ymmudechess');
                    $app = Factory::getApplication();
                    $plugin = new Ymmudechess($config);
                    $plugin->setApplication($app);

                    return $plugin;
                }
            )
        );
    }
};
