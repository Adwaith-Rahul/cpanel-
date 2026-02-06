<?php

/**
 * @package   Nicepage Website Builder
 * @author    Nicepage https://www.nicepage.com
 * @copyright Copyright (c) 2016 - 2019 Nicepage
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 or later
 */

\defined('_JEXEC') or die;

require_once JPATH_ADMINISTRATOR . '/components/com_nicepage/library/loader.php';

if (version_compare(JVERSION, '4.4', 'lt')) {
    return;
}

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;
use Joomla\Plugin\System\Nicepage\Extension\Nicepage;

return new class () implements ServiceProviderInterface {
    /**
     * Registers the service provider with a DI container.
     *
     * @param Container $container The DI container.
     *
     * @return void
     */
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            function (Container $container) {
                $config = (array) PluginHelper::getPlugin('system', 'nicepage');
                if (version_compare(JVERSION, '6', 'lt')) {
                    $dispatcher = $container->get(DispatcherInterface::class);
                    $plugin = new Nicepage($dispatcher, $config);
                } else {
                    $plugin = new Nicepage($config);
                }
                if (property_exists($plugin, 'setApplication')) {
                    $plugin->setApplication(Factory::getApplication());
                }

                return $plugin;
            }
        );
    }
};
