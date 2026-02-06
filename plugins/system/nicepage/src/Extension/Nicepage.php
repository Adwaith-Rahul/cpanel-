<?php

/**
 * @package   Nicepage Website Builder
 * @author    Nicepage https://www.nicepage.com
 * @copyright Copyright (c) 2016 - 2019 Nicepage
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 or later
 */

namespace Joomla\Plugin\System\Nicepage\Extension;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\Event\SubscriberInterface;
use NP\Plugins\SystemPlugin;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Plugin class for logout redirect handling.
 */
final class Nicepage extends SystemPlugin implements SubscriberInterface
{
    /**
     * Returns an array of events this subscriber will listen to.
     *
     * @return array
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onBeforeRespond' => 'onBeforeRespond',
            'onBeforeDisplay' => 'onBeforeDisplay',
            'onAfterDispatch' => 'onAfterDispatch',
            'onAfterRender' => 'onAfterRender',
        ];
    }

    /**
     *  Before display content event
     *
     * @param HTMLView $event object
     *
     * @return void
     */
    public function onBeforeDisplay($event)
    {
        $subject = $event->getArgument('subject');
        $context = $event->getArgument('extension');
        parent::onBeforeDisplayEvent($subject, $context);
    }
}
