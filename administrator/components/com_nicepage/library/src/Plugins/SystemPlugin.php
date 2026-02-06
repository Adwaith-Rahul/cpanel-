<?php

/**
 * @package   Nicepage Website Builder
 * @author    Nicepage https://www.nicepage.com
 * @copyright Copyright (c) 2016 - 2019 Nicepage
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 or later
 */

namespace NP\Plugins;

defined('_JEXEC') or die;

require_once JPATH_ADMINISTRATOR . '/components/com_nicepage/helpers/nicepage.php';

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Factory;
use Joomla\CMS\WebAsset\WebAssetManager;
use Joomla\Filesystem\Path;
use NP\Factory as NpFactory;

class SystemPlugin extends CMSPlugin {
    /**
     * Process component content
     */

    private $_page = null;

    /**
     * Before respond
     *
     * @return void
     * @throws Exception
     */
    public function onBeforeRespond() {
        $app = Factory::getApplication();
        $document = $app->getDocument();

        $webAssetManager = new WebAssetManager(\Joomla\CMS\Factory::getContainer()->get('webassetregistry'));
        $document->setWebAssetManager($webAssetManager);

        if ($document->getType() !== 'error') {
            return;
        }

        if ($app->isClient('administrator') || ($app->get('offline') && !Factory::getUser()->authorise('core.login.offline'))) {
            return;
        }

        $config = \NicepageHelpersNicepage::getConfig();
        if (!isset($config['pluginSettings']) || $config['pluginSettings'] === '0') {
            return;
        }

        if (($page = NpFactory::getTemplate('404')) !== null) {
            $this->buildErrorPage($page);
        }
    }

    /**
     * Build error page
     *
     * @param object $page Template page
     *
     * @return void
     */
    public function buildErrorPage($page) {
        $app = Factory::getApplication();
        $page->setTemplateData(array('errorComponent' => $app->getDocument()));
        $page->buildPageElements();
        $html = $page->getHtml();
        $html = preg_replace('/<\!--np\_template_id-->([\s\S]+?)<\!--\/np\_template_id-->/', '', $html);
        $themeBody = $app->getBody();
        $themeBody = preg_replace('/<link[^>]+?(default|template|media).css[^>]+?\/>/', '', $themeBody);
        $themeBody = preg_replace('/<script[^>]+?scripts\/(script|jquery).js[^>]+?>[\s\S]*?<\/script>/', '', $themeBody);
        $themeBody = preg_replace('/<style>[\s\S]+?u\-(header|footer|section)[\s\S]+?<\/style>/', '', $themeBody);
        $themeBody = preg_replace('/(<body[^>]*?>)([\s\S]+?)(<\/body>)/', '$1' . $html . '$3', $themeBody);
        $html = $page->get($themeBody);
        $app->setBody($html);
    }

    /**
     *  Before display content event
     *
     * @param HTMLView $subject Event object
     * @param string   $context Context
     *
     * @return void
     */
    public function onBeforeDisplayEvent($subject, $context)
    {
        $app = Factory::getApplication();

        if ($app->isClient('administrator') || ($app->get('offline') && !Factory::getUser()->authorise('core.login.offline'))) {
            return;
        }

        $config = \NicepageHelpersNicepage::getConfig();
        if (!isset($config['pluginSettings']) || $config['pluginSettings'] === '0') {
            return;
        }

        $viewPath = '';
        switch($context) {
        case 'com_content.category':
        case 'com_content.featured':
            if (NpFactory::getTemplate('blog')) {
                $viewPath = str_replace('.', '/', $context);
            }
            break;
        case 'com_content.article':
            if (NpFactory::getTemplate('post')) {
                $viewPath = 'com_content/article';
            }
            break;
        case 'com_virtuemart.category':
            if (NpFactory::getTemplate('products')) {
                $viewPath = 'com_virtuemart/category';
            }
            break;
        case 'com_virtuemart.productdetails':
            if (NpFactory::getTemplate('product')) {
                $viewPath = 'com_virtuemart/productdetails';
            }
            break;
        case 'com_virtuemart.cart':
            $layout = $app->getInput()->get('layout', 'default');
            if ($layout === 'orderdone' && NpFactory::getTemplate('ThankYou')) {
                $viewPath = 'com_virtuemart/cart';
            } else if (NpFactory::getTemplate('cart')) {
                $viewPath = 'com_virtuemart/cart';
            }
            break;
        case 'com_virtuemart.user':
            if (NpFactory::getTemplate('checkout')) {
                $viewPath = 'com_virtuemart/user';
            }
            break;
        case 'com_users.login':
        case 'com_users.registration':
        case 'com_users.remind':
        case 'com_users.reset':
            if (NpFactory::getTemplate('login')) {
                $viewPath = str_replace('.', '/', $context);
            }
            break;
        case 'com_finder.search':
            if (NpFactory::getTemplate('search')) {
                $viewPath = 'com_finder/search';
            }
            break;
        }
        if ($viewPath) {
            $subject->addTemplatePath(Path::clean(JPATH_SITE . '/components/com_nicepage/views/html/' . $viewPath));
        }
    }

    /**
     * After dispatch event
     */
    public function onAfterDispatch()
    {
        $app = Factory::getApplication();

        if ($app->isClient('administrator') || ($app->get('offline') && !Factory::getUser()->authorise('core.login.offline'))) {
            return;
        }

        $buf = Factory::getDocument()->getBuffer('component');
        if (preg_match('/<\!--np\_(content|landing)-->/', $buf, $matches)) {
            if ($matches[1] === 'landing') {
                $app->set('theme', 'landing');
                $app->set('themes.base', JPATH_ADMINISTRATOR . '/components/com_nicepage/views');
                $app->set('themeFile', 'landing.php');
            }
            if (preg_match('/<\!--np\_(page|template)_id-->([\s\S]+?)<\!--\/np\_(page|template)_id-->/', $buf, $matches2)) {
                $type = $matches2[1];
                if ($type === 'page') {
                    $this->_page = NpFactory::getPage($matches2[2]);
                } else {
                    $this->_page = NpFactory::getTemplate($matches2[2]);
                }
                if ($this->_page) {
                    $this->_page->buildPageElements();
                }
            }
        }
    }

    /**
     *  Proccess page content after rendering
     */
    public function onAfterRender()
    {
        $app = Factory::getApplication();

        $input = $app->input;
        $aid = $input->get('id', '');
        $start = $input->get('start', '0');
        $autostart = $input->get('autostart', '0');
        $option = $input->get('option', '');
        $page = \NicepageHelpersNicepage::getSectionsTable();
        if (($page->load(array('page_id' => $aid)) || $start == '1' || $autostart == '1') && strtolower($option) === 'com_content') {
            $headers = $app->getHeaders();
            foreach ($headers as $id => $headerConfiguration) {
                if (strtolower($headerConfiguration['name']) === 'cross-origin-opener-policy') {
                    $app->setHeader($headerConfiguration['name'], 'same-origin-allow-popups', true);
                }
            }
        }

        $pageContent = $app->getBody();

        // Move dataBridge object initialization at top head tag in admin panel
        if ($app->isClient('administrator') && $this->moveDataBridgeToTop($pageContent)) {
            return;
        }

        if ($app->isClient('administrator') || ($app->get('offline') && !Factory::getUser()->authorise('core.login.offline'))) {
            return;
        }

        //Append page elements to content
        if ($this->_page) {
            $pageContent = $this->_page->get($pageContent);
        }
        // Apply np settings to page
        $config = NpFactory::getConfig();
        $pageContent = $config->applySiteSettings($pageContent, $this->_page);

        //Add id attribute for typography parser
        if ($app->input->get('toEdit', '0') === '1') {
            $pageContent = preg_replace('/class="(item-page|u-page-root)/', ' id="np-test-container" class="$1', $pageContent);
        }

        $app->setBody($pageContent);
    }

    /**
     * Move data bridge to top head
     *
     * @param string $pageContent Page content
     *
     * @return bool
     */
    public function moveDataBridgeToTop($pageContent) {
        if (preg_match('/<\!--np\_databridge_script-->([\s\S]+?)<\!--\/np\_databridge_script-->/', $pageContent, $adminScriptsMatches)) {
            $adminPageScripts = $adminScriptsMatches[1];
            $pageContent = str_replace($adminScriptsMatches[0], '', $pageContent);
            $pageContent = preg_replace('/(<head>)/', '$1[[dataBridgeScript]]', $pageContent, 1);
            $pageContent = str_replace('[[dataBridgeScript]]', $adminPageScripts, $pageContent);
            Factory::getApplication()->setBody($pageContent);
            return true;
        }
        return false;
    }
}
