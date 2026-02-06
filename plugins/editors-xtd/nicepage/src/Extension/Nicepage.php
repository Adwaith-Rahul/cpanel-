<?php

/**
 * @package   Nicepage Website Builder
 * @author    Nicepage https://www.nicepage.com
 * @copyright Copyright (c) 2016 - 2019 Nicepage
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 or later
 */

namespace Joomla\Plugin\EditorsXtd\Nicepage\Extension;

use Joomla\CMS\Event\Editor\EditorButtonsSetupEvent;
use Joomla\Event\SubscriberInterface;
use NP\Plugins\EditorXtdPlugin;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Editor Nicepage button
 */
final class Nicepage extends EditorXtdPlugin implements SubscriberInterface
{
    /**
     * Returns an array of events this subscriber will listen to.
     *
     * @return array
     */
    public static function getSubscribedEvents(): array
    {
        return ['onEditorButtonsSetup' => 'onEditorButtonsSetup'];
    }

    /**
     * @param EditorButtonsSetupEvent $event
     *
     * @return void
     */
    public function onEditorButtonsSetup(EditorButtonsSetupEvent $event): void
    {
        $this->onDisplay($event->getEditorId());
    }
}
