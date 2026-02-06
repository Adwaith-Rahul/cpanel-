<?php

defined('_JEXEC') or die;

use NP\Plugins\EditorXtdPlugin;

/**
 * Support joomla version < 4.4
 */
class PlgButtonNicepage extends EditorXtdPlugin {

    /**
     * Display plugin
     *
     * @param string $name Plugin name
     *
     * @return void
     */
    public function onDisplay($name)
    {
        parent::onDisplay($name);
    }
}
