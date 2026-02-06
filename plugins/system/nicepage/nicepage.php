<?php
/**
 * @package   Nicepage Website Builder
 * @author    Nicepage https://www.nicepage.com
 * @copyright Copyright (c) 2016 - 2019 Nicepage
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 or later
 */
defined('_JEXEC') or die;

use NP\Plugins\SystemPlugin;

/**
 * Class PlgContentNicepage
 */
class PlgSystemNicepage extends SystemPlugin
{
    /**
     * @param HTMLView $event   Event object
     * @param string   $context Context
     *
     * @return void
     */
    public function onBeforeDisplay($event, $context)
    {
        parent::onBeforeDisplayEvent($event, $context);
    }
}
