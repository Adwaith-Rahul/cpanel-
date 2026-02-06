<?php
/**
 * @package   Nicepage Website Builder
 * @author    Nicepage https://www.nicepage.com
 * @copyright Copyright (c) 2016 - 2019 Nicepage
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 or later
 */

namespace NP\Processor;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use NP\Processor\ECommerce\Site\SiteProductListProcessor;
use NP\Processor\ECommerce\Site\SiteProductDetailsProcessor;
use NP\Processor\ECommerce\Vm\VmProductListProcessor;
use NP\Processor\ECommerce\Vm\VmProductListTemplateProcessor;
use NP\Processor\ECommerce\Vm\VmProductDetailsProcessor;
use NP\Processor\ECommerce\Vm\VmProductDetailsTemplateProcessor;

class ProductsProcessor
{
    private $_pageId;
    private $_productName = null;
    private $_templateData;

    private $_productsList = array();
    private $_productsPosition = 0;

    private $_productsOptions = array();

    /**
     * ProductsProcessor constructor.
     *
     * @param string $pageId       Page id
     * @param int    $productName  Product Name
     * @param array  $templateData Template data
     */
    public function __construct($pageId = '', $productName = null, $templateData = null)
    {
        $this->_pageId = $pageId;
        $this->_productName = $productName;
        $this->_templateData = $templateData;
    }

    /**
     * Process products
     *
     * @param string $content Content
     *
     * @return string|string[]|null
     */
    public function process($content) {
        $position = Factory::getApplication()->input->get('position', '');
        if ($position && ($this->_productName === 'product-list' || is_array($this->_templateData))) {
            header('Content-Type: text/html');
            ob_clean();
            exit($this->processProductsByAjaxLoad($content));
        } else {
            $content = preg_replace_callback('/<\!--products-->([\s\S]+?)<\!--\/products-->/', array(&$this, '_processProductList'), $content);
            $content = preg_replace_callback('/<\!--product-->([\s\S]+?)<\!--\/product-->/', array(&$this, '_processProductDetails'), $content);
        }

        if (strpos($content, 'none-post-image') !== false) {
            $content = str_replace('u-products-item', 'u-products-item u-invisible', $content);
        }

        return $this->fixers($content);
    }

    /**
     * Process one products
     *
     * @param string $content Page content
     *
     * @return int
     */
    public function processProductsByAjaxLoad($content) {
        preg_replace_callback('/<\!--products-->([\s\S]+?)<\!--\/products-->/', array(&$this, '_processProductList'), $content);
        $position = Factory::getApplication()->input->get('position', 1);
        $result = array_slice($this->_productsList, $position - 1, 1);
        return $this->fixers(count($result) > 0 ? $result[0] : '');
    }

    /**
     * Process products
     *
     * @param array $productsMatch Matches
     *
     * @return string|string[]|null
     */
    private function _processProductList($productsMatch) {
        $html = $productsMatch[1];
        $this->_productsPosition += 1;
        $this->_productsOptions = array(
            'product' => null,
            'showSecondImage' => strpos($html, 'u-show-second-image') !== false ? true : false,
            'isShop' => strpos($html, 'data-products-datasource="site"') !== false && !$this->_templateData ? true : false,
            'pageId' => $this->_pageId,
            'productsPosition' => $this->_productsPosition,
            'productName' => $this->_productName,
            'templateData' => $this->_templateData,
        );

        $processor = $this->_getProductListProcessor($html, $this->_productsOptions);
        $processor->build();
        $result = $processor->getResult();
        array_push($this->_productsList, $result);

        return $result;
    }

    /**
     * Get product list processor
     * VmProductListTemplateProcessor - product list template from Plugin with Virtuemart Products;
     * VmProductListProcessor         - product list on Plugin page with Virtuemart Products;
     * SiteProductListProcessor       - product list on Plugin page with Plugin Products and
     * product list template from Plugin with Plugin Products
     *
     * @param string $html    Product details template
     * @param array  $options Processing options
     *
     * @return SiteProductListProcessor|VmProductListProcessor|VmProductListTemplateProcessor
     */
    private function _getProductListProcessor($html, $options) {
        if ($options['templateData']) {
            $templateData = $options['templateData'];
            return isset($templateData['products'])
                ? new VmProductListTemplateProcessor($html, $options)
                : new VmProductListProcessor($html, $options); // products control in product details template
        } else if ($options['isShop'] || $options['productName']) {
            return new SiteProductListProcessor($html, $options);
        } else {
            return new VmProductListProcessor($html, $options);
        }
    }

    /**
     * Process product
     *
     * @param array $productMatch Matches
     *
     * @return string|string[]|null
     */
    private function _processProductDetails($productMatch) {
        $html = $productMatch[1];
        $this->_productsOptions = array(
            'isShop' => strpos($html, 'data-products-datasource="site"') !== false ? true: false,
            'pageId' => $this->_pageId,
            'productName' => $this->_productName,
            'templateData' => $this->_templateData,
        );

        $processor = $this->_getProductDetailsProcessor($html, $this->_productsOptions);
        $processor->build();
        return $processor->getResult();
    }

    /**
     * Get product details processor
     * VmProductDetailsTemplateProcessor - product details template from Plugin with Virtuemart Product;
     * VmProductDetailsProcessor         - product details on Plugin page with Virtuemart Product;
     * SiteProductDetailsProcessor       - product details on Plugin page with Plugin Product and
     * product details template from Plugin with Plugin Product
     *
     * @param string $html    Product details template
     * @param array  $options Processing options
     *
     * @return SiteProductDetailsProcessor|VmProductDetailsProcessor|VmProductDetailsTemplateProcessor
     */
    private function _getProductDetailsProcessor($html, $options) {
        if ($options['templateData']) {
            return new VmProductDetailsTemplateProcessor($html, $options);
        } else if ($options['isShop'] || $options['productName']) {
            return new SiteProductDetailsProcessor($html, $options);
        } else {
            return new VmProductDetailsProcessor($html, $options);
        }
    }

    /**
     * @param string $content Content
     *
     * @return array|string|string[]
     */
    public function fixers($content) {
        $content = $this->_fixVmScripts($content);
        $content = $this->_fixDollarSymbol($content);
        $content = $this->_fixPageId($content);
        return $content;
    }

    /**
     * @param string $content Content
     *
     * @return array|string|string[]
     */
    private function _fixDollarSymbol($content)
    {
        return str_replace('_dollar_symbol_', '$', $content);
    }

    /**
     * @param string $content Content
     *
     * @return array|string|string[]
     */
    private function _fixPageId($content) {
        return str_replace('[[pageId]]', $this->_pageId, $content);
    }

    /**
     * Fix virtuemart scripts
     *
     * @param string $content Content
     *
     * @return mixed
     */
    private function _fixVmScripts($content)
    {
        $document = Factory::getDocument();
        $scripts = $document->_scripts;
        $index = 0;
        foreach ($scripts as $filePath => $script) {
            $index++;
            if (preg_match('/com\_virtuemart.+vmprices\.js/', $filePath)) {
                $before = array_slice($scripts, 0, $index - 1);
                $after = array_slice($scripts, $index);
                $newFilePath = str_replace('com_virtuemart', 'com_nicepage', $filePath);
                $new = array($newFilePath => $script);
                $scripts = array_merge($before, $new, $after);
            }
        }
        $document->_scripts = $scripts;

        $content = str_replace('Virtuemart.product($("form.product"));', 'Virtuemart.product($(".product"));', $content);
        return $content;
    }
}
