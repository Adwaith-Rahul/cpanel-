<?php
/**
 * @package   Nicepage Website Builder
 * @author    Nicepage https://www.nicepage.com
 * @copyright Copyright (c) 2016 - 2019 Nicepage
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 or later
 */

namespace NP;

use NP\Items\TemplateFromSettings;
use NP\Items\Template;
use NP\Items\Page;
use NP\Items\Config;

defined('_JEXEC') or die;

\JLoader::register('NicepageHelpersNicepage', JPATH_ADMINISTRATOR . '/components/com_nicepage/helpers/nicepage.php');

/**
 * Class Factory
 */
abstract class Factory
{
    public static $page = null;
    public static $template = null;
    public static $config = null;

    /**
     * Get page object
     *
     * @param null   $pageId  Page id
     * @param string $context Component context
     * @param null   $row     Component row
     * @param null   $params  Component params
     *
     * @return Page|null
     */
    public static function getPage($pageId = -1, $context = '', &$row = null, &$params = null)
    {
        if (!self::$page) {
            self::$page = Page::getInstance($pageId, $context, $row, $params);
        }

        return self::$page;
    }

    /**
     * Get template object
     *
     * @param null $templateKey Template key
     *
     * @return Template|null
     */
    public static function getTemplate($templateKey)
    {
        $config = self::getConfig();
        $pluginSettings = $config->get('pluginSettings', '0');

        if (!self::$template && $pluginSettings === '1') {
            self::$template = Template::getInstance($templateKey);
        }

        if (!self::$template) {
            self::$template = TemplateFromSettings::getInstance($templateKey);
        }

        return self::$template;
    }

    /**
     * Get component plugin
     *
     * @return Config|null
     */
    public static function getConfig()
    {
        if (!self::$config) {
            self::$config = Config::getInstance();
        }

        return self::$config;
    }
}
