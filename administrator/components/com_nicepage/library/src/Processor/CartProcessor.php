<?php
/**
 * @package   Nicepage Website Builder
 * @author    Nicepage https://www.nicepage.com
 * @copyright Copyright (c) 2016 - 2019 Nicepage
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 or later
 */

namespace NP\Processor;

defined('_JEXEC') or die;

use Joomla\CMS\Router\Route;
use Joomla\CMS\HTML\HTMLHelper;
use \VmConfig, \vmJsApi, \vmText, \shopFunctionsF, \vmUri;

class CartProcessor
{
    private $_templateData;
    private $_component = null;
    private $_cart = null;
    private $_headers = array();
    private $_items = array();
    private $_item = null;
    private $_blockOptions = array();
    private $_blockData;

    /**
     * CartProcessor constructor.
     *
     * @param array $templateData Template data
     */
    public function __construct($templateData = null)
    {
        $this->_templateData = $templateData;
        if ($this->_templateData && isset($this->_templateData['cartComponent'])) {
            $this->_component = $this->_templateData['cartComponent'];
            $this->_cart = $this->_component->cart;
            $this->_headers = $this->getProductListHeaders();
            $this->_items = $this->getProductItems();
        }
    }

    /**
     * Process cart template
     *
     * @param string $content Content
     *
     * @return string|string[]|null
     */
    public function process($content) {
        if (!$this->_cart) {
            return $content;
        }
        $content = preg_replace_callback('/<\!--cart_template-->([\s\S]+?)<\!--\/cart_template-->/', array(&$this, '_processCartTemplate'), $content);
        $content = preg_replace_callback('/<\!--cart_continue_shopping-->([\s\S]+?)<\!--\/cart_continue_shopping-->/', array(&$this, '_processCartContinueShopping'), $content);
        $content = preg_replace_callback('/<\!--cart_update-->([\s\S]+?)<\!--\/cart_update-->/', array(&$this, '_processCartUpdate'), $content);
        $content = $this->_processBlocks($content);
        return $this->beginCheckoutForm()
            . $content
            . $this->endCheckoutForm()
            . $this->includeScripts();
    }

    /**
     * Process all block on shopping cart
     *
     * @param string $content Template content
     *
     * @return array|string|string[]|null
     */
    private function _processBlocks($content) {
        $reBlock = '/<\!--cart_block-->([\s\S]+?)<\!--\/cart_block-->/';
        $reTotalBlock = '/<\!--cart_total_block-->([\s\S]+?)<\!--\/cart_total_block-->/';
        $blockHtml = '';
        if (preg_match($reBlock, $content, $blockMatches)) {
            $blockHtml = $blockMatches[1];
            $blockHtml = preg_replace_callback(
                '/<\!--cart_block_content_input-->([\s\S]+?)<\!--\/cart_block_content_input-->/',
                function ($inputMatch) {
                    $this->_blockOptions['inputTemplate'] = $inputMatch[1];
                    if (preg_match('/<input[^>]+?class="([^"]+?)"[^>]+?>/', $inputMatch[1], $matches)) {
                        $this->_blockOptions['inputClass'] = $matches[1];
                    }
                    return '';
                },
                $blockHtml
            );
            $blockHtml = preg_replace_callback(
                '/<\!--cart_block_content_button-->([\s\S]+?)<\!--\/cart_block_content_button-->/',
                function ($buttonMatch) {
                    $this->_blockOptions['buttonTemplate'] = $buttonMatch[1];
                    if (preg_match('/<a[^>]+?class="([^"]+?)"[^>]*?>/', $buttonMatch[1], $matches)) {
                        $this->_blockOptions['buttonClass'] = $matches[1];
                    }
                    return '';
                },
                $blockHtml
            );
        }
        $totalBlockHtml = '';
        if (preg_match($reTotalBlock, $content, $totalBlockMatches)) {
            $totalBlockHtml = $totalBlockMatches[1];
        }
        $cartBlocks = $this->getCartBlocks($this->_blockOptions);
        $result = '';
        foreach ($cartBlocks as $blockName => $cartBlock) {
            if ($blockName !== 'cartTotals') {
                $this->_blockData = $cartBlock;
                $html = preg_replace_callback('/<\!--cart_block_header-->([\s\S]+?)<\!--\/cart_block_header-->/', array(&$this, '_processCartBlockHeader'), $blockHtml);
                $html = preg_replace_callback('/<\!--cart_block_content-->([\s\S]+?)<\!--\/cart_block_content-->/', array(&$this, '_processCartBlockContent'), $html);
                $result .= $html;
            } else {
                $this->_blockData = $cartBlock['content'];
                $html = preg_replace_callback('/<\!--cart_block_header-->([\s\S]+?)<\!--\/cart_block_header-->/', array(&$this, '_processCartBlockHeader'), $totalBlockHtml);
                $html = preg_replace_callback('/<\!--cart_block_content-->([\s\S]+?)<\!--\/cart_block_content-->/', array(&$this, '_processCartBlockContent'), $html);
                $result .= $html . $this->_blockData['checkoutBtn'];
            }
        }
        $content = preg_replace($reBlock, $result, $content, 1);
        $content = preg_replace($reBlock, '', $content);
        $content = preg_replace($reTotalBlock, '', $content);
        return $content;
    }

    /**
     * Process cart block header
     *
     * @param array $blockHeaderMatch Block header match
     *
     * @return array|string|string[]|null
     */
    private function _processCartBlockHeader($blockHeaderMatch) {
        $blockHeaderHtml = $blockHeaderMatch[1];
        return preg_replace_callback(
            '/<\!--cart_block_header_content-->([\s\S]+?)<\!--\/cart_block_header_content-->/',
            function () {
                return $this->_blockData['header'];
            },
            $blockHeaderHtml
        );
    }

    /**
     * Process cart block content
     *
     * @param array $blockContentMatch Block content
     *
     * @return array|string|string[]|null
     */
    private function _processCartBlockContent($blockContentMatch) {
        $blockContentHtml = $blockContentMatch[1];
        $class = '';
        if (preg_match('/<div[^>]+?class="([^"]+?)"[^>]*?>/', $blockContentHtml, $matches)) {
            $class = $matches[1];
        }
        if (!isset($this->_blockData['total'])) {
            return '<div class="' . $class . '">' . $this->_blockData['content'] . '</div>';
        }
        $blockContentHtml = preg_replace_callback('/<\!--cart_sub_total_text-->([\s\S]+?)<\!--\/cart_sub_total_text-->/', array(&$this, '_processSubTotalText'), $blockContentHtml);
        $blockContentHtml = preg_replace_callback('/<\!--cart_sub_total_price-->([\s\S]+?)<\!--\/cart_sub_total_price-->/', array(&$this, '_processSubTotalPrice'), $blockContentHtml);
        $blockContentHtml = preg_replace_callback('/<\!--cart_total_price_text-->([\s\S]+?)<\!--\/cart_total_price_text-->/', array(&$this, '_processTotalText'), $blockContentHtml);
        $blockContentHtml = preg_replace_callback('/<\!--cart_total_price_td-->([\s\S]+?)<\!--\/cart_total_price_td-->/', array(&$this, '_processTotalTd'), $blockContentHtml);
        $blockContentHtml = preg_replace_callback('/<\!--cart_checkout_btn-->([\s\S]+?)<\!--\/cart_checkout_btn-->/', array(&$this, '_processCartCheckoutBtn'), $blockContentHtml);
        return $blockContentHtml;
    }

    /**
     * Process cart checkout button
     *
     * @param array $cartCheckoutBtnMatch Cart checkout
     *
     * @return array|string|string[]|null
     */
    private function _processCartCheckoutBtn($cartCheckoutBtnMatch) {
        $cartCheckoutBtnHtml = $cartCheckoutBtnMatch[1];
        return preg_replace_callback(
            '/<\!--cart_checkout_btn_content-->([\s\S]+?)<\!--\/cart_checkout_btn_content-->/',
            function () {
                return $this->_blockData['checkoutBtnText'];
            },
            $cartCheckoutBtnHtml
        );
    }

    /**
     * Process cart sub total text
     *
     * @param array $subTotalTextMatch Cart sub total text
     *
     * @return array|string|string[]|null
     */
    private function _processSubTotalText($subTotalTextMatch) {
        $subTotalTextHtml = $subTotalTextMatch[1];
        return preg_replace_callback(
            '/<\!--cart_sub_total_text_content-->([\s\S]+?)<\!--\/cart_sub_total_text_content-->/',
            function () {
                return $this->_blockData['subtotalText'];
            },
            $subTotalTextHtml
        );
    }

    /**
     * Process cart subtotal price
     *
     * @param array $subTotalPriceMatch Cart subtotal price
     *
     * @return array|string|string[]|null
     */
    private function _processSubTotalPrice($subTotalPriceMatch) {
        $subTotalPriceHtml = $subTotalPriceMatch[1];
        return preg_replace_callback(
            '/<\!--cart_sub_total_price_content-->([\s\S]+?)<\!--\/cart_sub_total_price_content-->/',
            function () {
                return $this->_blockData['subtotal'];
            },
            $subTotalPriceHtml
        );
    }

    /**
     * Process cart total text
     *
     * @param array $totalTextMatch Cart total text
     *
     * @return array|string|string[]|null
     */
    private function _processTotalText($totalTextMatch) {
        $totalTextHtml = $totalTextMatch[1];
        return preg_replace_callback(
            '/<\!--cart_total_price_text_content-->([\s\S]+?)<\!--\/cart_total_price_text_content-->/',
            function () {
                return $this->_blockData['totalText'];
            },
            $totalTextHtml
        );
    }

    /**
     * Process cart total price
     *
     * @param array $totalPriceMatch Cart total price
     *
     * @return array|string|string[]|null
     */
    private function _processTotalTd($totalPriceMatch) {
        $totalPriceHtml = $totalPriceMatch[1];
        return preg_replace_callback(
            '/<\!--cart_total_price_td_content-->([\s\S]+?)<\!--\/cart_total_price_td_content-->/',
            function () {
                return $this->_blockData['total'];
            },
            $totalPriceHtml
        );
    }

    /**
     * Process cart update
     *
     * @param array $cartContinueShoppingMatch Cart continue button
     *
     * @return array|string|string[]|null
     */
    private function _processCartContinueShopping($cartContinueShoppingMatch) {
        $cartContinueShoppingHtml = $cartContinueShoppingMatch[1];
        $continueLinkProps = $this->continueShopping();
        $link = $continueLinkProps['link'];
        $cartContinueShoppingHtml = preg_replace('/(href=[\'"])([\s\S]+?)([\'"])/', '$1' . $link . '$3', $cartContinueShoppingHtml);
        $content = $continueLinkProps['content'];
        return preg_replace_callback(
            '/<\!--cart_continue_shopping_content-->([\s\S]+?)<\!--\/cart_continue_shopping_content-->/',
            function ($contentMatch) use ($content) {
                if (preg_match('/<span[^>]*>([\s\S]*?)<\/span>/', $contentMatch[1], $matches)) {
                    return $matches[0] . ' ' . $content;
                } else {
                    return $content;
                }
            },
            $cartContinueShoppingHtml
        );
    }

    /**
     * Process cart update button
     *
     * @param array $cartUpdateMatch Cart update
     *
     * @return array|string|string[]|null
     */
    private function _processCartUpdate($cartUpdateMatch) {
        $cartUpdateHtml = $cartUpdateMatch[1];
        return preg_replace_callback(
            '/<\!--cart_update_content-->([\s\S]+?)<\!--\/cart_update_content-->/',
            function ($match) {
                return $match[1];
            },
            $cartUpdateHtml
        );
    }

    /**
     * Process cart template content
     *
     * @param array $cartTemplateMatch Matches
     *
     * @return array|string|string[]|null
     */
    private function _processCartTemplate($cartTemplateMatch) {
        $cartTemplateHtml = $cartTemplateMatch[1];
        $cartTemplateHtml = preg_replace_callback('/<\!--cart_table-->([\s\S]+?)<\!--\/cart_table-->/', array(&$this, '_processCartTable'), $cartTemplateHtml);
        return $cartTemplateHtml;
    }

    /**
     * Process table
     *
     * @param array $cartTableMatch Table
     *
     * @return array|string|string[]|null
     */
    private function _processCartTable($cartTableMatch) {
        $cartTableHtml = $cartTableMatch[1];
        $cartTableHtml = preg_replace_callback('/<\!--cart_th_header-->([\s\S]+?)<\!--\/cart_th_header-->/', array(&$this, '_processCartThHeader'), $cartTableHtml);
        $cartTableHtml = preg_replace_callback('/<\!--cart_products_body-->([\s\S]+?)<\!--\/cart_products_body-->/', array(&$this, '_processCartProductsBody'), $cartTableHtml);
        $cartTableHtml = preg_replace('/<\!--cart_tfoot-->([\s\S]*?)<\!--\/cart_tfoot-->/', '', $cartTableHtml);
        return $cartTableHtml;
    }

    /**
     * Process table body
     *
     * @param array $cartProductsBodyMatch Table body
     *
     * @return array|mixed|string|string[]|null
     */
    private function _processCartProductsBody($cartProductsBodyMatch) {
        $cartProductsBodyHtml = $cartProductsBodyMatch[1];
        $reItem = '/<\!--cart_product_table_item-->([\s\S]+?)<\!--\/cart_product_table_item-->/';
        $reItemAlt = '/<\!--cart_product_table_item_alt-->([\s\S]+?)<\!--\/cart_product_table_item_alt-->/';
        $itemHtml = '';
        if (preg_match($reItem, $cartProductsBodyHtml, $itemMatches)) {
            $itemHtml = $itemMatches[1];
        }
        $itemAltHtml = $itemHtml;
        if (preg_match($reItemAlt, $cartProductsBodyHtml, $itemAltMatches)) {
            $itemAltHtml = $itemAltMatches[1];
        }
        if (!$itemHtml) {
            return $cartProductsBodyHtml;
        }
        $itemsHtml = '';
        foreach ($this->_items as $itemIndex => $item) {
            $html = $itemHtml;
            if ($itemIndex % 2 !== 0) {
                $html = $itemAltHtml;
            }
            $this->_item = $item;
            $html = preg_replace_callback('/<\!--cart_product_table_remove_item-->([\s\S]+?)<\!--\/cart_product_table_remove_item-->/', array(&$this, '_processCartProductTableRemoveItem'), $html);
            $html = preg_replace_callback('/<\!--cart_product_item_image-->([\s\S]+?)<\!--\/cart_product_item_image-->/', array(&$this, '_processCartProductItemImage'), $html);
            $html = preg_replace_callback('/<\!--cart_product_item_title-->([\s\S]+?)<\!--\/cart_product_item_title-->/', array(&$this, '_processCartProductItemTitle'), $html);
            $html = preg_replace_callback('/<\!--cart_product_item_price-->([\s\S]+?)<\!--\/cart_product_item_price-->/', array(&$this, '_processCartProductItemPrice'), $html);
            $html = preg_replace_callback('/<\!--cart_product_item_quantity-->([\s\S]+?)<\!--\/cart_product_item_quantity-->/', array(&$this, '_processCartProductItemQuantity'), $html);
            $html = preg_replace_callback('/<\!--cart_subtotal_price-->([\s\S]+?)<\!--\/cart_subtotal_price-->/', array(&$this, '_processCartSubtotalPrice'), $html);
            $itemsHtml .= $html;
        }
        $cartProductsBodyHtml = preg_replace($reItem, $itemsHtml, $cartProductsBodyHtml, 1);
        $cartProductsBodyHtml = preg_replace($reItem, '', $cartProductsBodyHtml);
        $cartProductsBodyHtml = preg_replace($reItemAlt, '', $cartProductsBodyHtml);
        return $cartProductsBodyHtml;
    }

    /**
     * Process subtotal
     *
     * @param array $cartSubtotalPriceMatch Cart subtotal price
     *
     * @return array|string|string[]|null
     */
    private function _processCartSubtotalPrice($cartSubtotalPriceMatch) {
        $cartSubtotalPriceHtml = $cartSubtotalPriceMatch[1];
        $reOldPrice = '/<\!--cart_subtotal_old_price-->([\s\S]+?)<\!--\/cart_subtotal_old_price-->/';
        $reRegularPrice = '/<\!--cart_subtotal_regular_price-->([\s\S]+?)<\!--\/cart_subtotal_regular_price-->/';
        $cartSubtotalPriceHtml = preg_replace_callback($reOldPrice, array(&$this, '_processCartSubtotalOldPrice'), $cartSubtotalPriceHtml);
        $cartSubtotalPriceHtml = preg_replace_callback($reRegularPrice, array(&$this, '_processCartSubtotalRegularPrice'), $cartSubtotalPriceHtml);
        return $cartSubtotalPriceHtml;
    }

    /**
     * Get empty for old price
     *
     * @return string
     */
    private function _processCartSubtotalOldPrice() {
        return '';
    }

    /**
     * Process regular price
     *
     * @param array $cartSubtotalRegularPriceMatch Cart regular price
     *
     * @return array|string|string[]|null
     */
    private function _processCartSubtotalRegularPrice($cartSubtotalRegularPriceMatch) {
        $cartSubtotalRegularPriceHtml = $cartSubtotalRegularPriceMatch[1];
        $subTotalPrice = $this->_item['total-prices'];
        return preg_replace_callback(
            '/<\!--cart_subtotal_regular_price_content-->([\s\S]+?)<\!--\/cart_subtotal_regular_price_content-->/',
            function () use ($subTotalPrice) {
                return $subTotalPrice;
            },
            $cartSubtotalRegularPriceHtml
        );
    }

    /**
     * Process cart quantity
     *
     * @param array $cartProductItemQuantityMatch Cart quantity
     *
     * @return array|string|string[]|null
     */
    private function _processCartProductItemQuantity($cartProductItemQuantityMatch) {
        $cartProductItemQuantityHtml = $cartProductItemQuantityMatch[1];
        $quantity = $this->_item['quantity'];
        return preg_replace_callback(
            '/<input[^>]+?class="([^"]+?)"[^>]+?>/',
            function ($match) use ($quantity) {
                $quantity = str_replace('js-recalculate', 'js-recalculate ' . $match[1], $quantity);
                $quantity = str_replace('quantity-input', '', $quantity);
                return $quantity;
            },
            $cartProductItemQuantityHtml
        );
    }

    /**
     * Process cart item price
     *
     * @param array $cartProductItemPriceMatch Cart item price
     *
     * @return string
     */
    private function _processCartProductItemPrice($cartProductItemPriceMatch) {
        $cartProductItemPriceHtml = $cartProductItemPriceMatch[1];
        $reOldPrice = '/<\!--cart_product_item_old_price-->([\s\S]+?)<\!--\/cart_product_item_old_price-->/';
        $reRegularPrice = '/<\!--cart_product_item_regular_price-->([\s\S]+?)<\!--\/cart_product_item_regular_price-->/';
        $this->_item['set_tax_price'] = false;
        $price = preg_replace_callback($reOldPrice, array(&$this, '_processCartProductItemOldPrice'), $cartProductItemPriceHtml);
        $price = preg_replace_callback($reRegularPrice, array(&$this, '_processCartProductItemRegularPrice'), $price);
        $tax = '';
        $this->_item['set_tax_price'] = true;
        if (isset($this->_item['tax'])) {
            $tax = preg_replace_callback($reOldPrice, array(&$this, '_processCartProductItemOldPrice'), $cartProductItemPriceHtml);
            $tax = preg_replace_callback($reRegularPrice, array(&$this, '_processCartProductItemRegularPrice'), $tax);
        }
        return $price . $tax;
    }

    /**
     * Get empty item old price
     *
     * @return string
     */
    private function _processCartProductItemOldPrice() {
        return '';
    }

    /**
     * Process item regular price
     *
     * @param array $cartProductItemRegularPriceMatch Item regular price
     *
     * @return array|string|string[]|null
     */
    private function _processCartProductItemRegularPrice($cartProductItemRegularPriceMatch) {
        $cartProductItemRegularPriceHtml = $cartProductItemRegularPriceMatch[1];
        $price = $this->_item['set_tax_price'] ? $this->_item['tax'] : $this->_item['prices'];
        return preg_replace_callback(
            '/<\!--cart_product_item_regular_price_content-->([\s\S]+?)<\!--\/cart_product_item_regular_price_content-->/',
            function () use ($price) {
                return $price;
            },
            $cartProductItemRegularPriceHtml
        );
    }

    /**
     * Process item title
     *
     * @param array $cartProductItemTitleMatch Cart item title
     *
     * @return array|string|string[]|null
     */
    private function _processCartProductItemTitle($cartProductItemTitleMatch) {
        $cartProductItemTitleHtml = $cartProductItemTitleMatch[1];
        $title = $this->_item['name'];
        $link = $this->_item['name-url'];
        $cartProductItemTitleHtml = preg_replace('/(href=[\'"])([\s\S]+?)([\'"])/', '$1' . $link . '$3', $cartProductItemTitleHtml);
        return preg_replace_callback(
            '/<\!--cart_product_item_title_content-->([\s\S]+?)<\!--\/cart_product_item_title_content-->/',
            function () use ($title) {
                return $title;
            },
            $cartProductItemTitleHtml
        );
    }

    /**
     * Process item image
     *
     * @param array $cartProductItemImageMatch Item image
     *
     * @return array|string|string[]|null
     */
    private function _processCartProductItemImage($cartProductItemImageMatch) {
        $cartProductItemImageHtml = $cartProductItemImageMatch[1];
        return preg_replace('/(src=[\'"])([\s\S]+?)([\'"])/', '$1' . $this->_item['image'] . '$3', $cartProductItemImageHtml);
    }

    /**
     * Process remove link
     *
     * @param array $cartProductTableRemoveItemMatch Item remove link
     *
     * @return string
     */
    private function _processCartProductTableRemoveItem($cartProductTableRemoveItemMatch) {
        $cartProductTableRemoveItemHtml = $cartProductTableRemoveItemMatch[1];
        return $cartProductTableRemoveItemHtml . $this->_item['delete-button'] . $this->_item['update-button'] . $this->_item['position'];
    }

    /**
     * Process table header
     *
     * @param array $cartThHeaderMatch Cart table header
     *
     * @return mixed|string
     */
    private function _processCartThHeader($cartThHeaderMatch) {
        $cartThHeadertHtml = $cartThHeaderMatch[1];

        if (count($this->_headers) < 1) {
            return $cartThHeadertHtml;
        }

        $headerList = explode(';', array_shift($this->_headers));
        $result = '';
        foreach ($headerList as $header) {
            $result .= preg_replace_callback(
                '/<\!--cart_th_header_content-->([\s\S]+?)<\!--\/cart_th_header_content-->/',
                function () use ($header) {
                    return $header;
                },
                $cartThHeadertHtml
            );
        }
        return $result;
    }

    /**
     * Get header list
     *
     * @return array
     */
    public function getProductListHeaders()
    {
        $priceHeaders = vmText::_('COM_VIRTUEMART_CART_PRICE');
        if (VmConfig::get('show_tax')) {
            $tax = vmText::_('COM_VIRTUEMART_CART_SUBTOTAL_TAX_AMOUNT');
            if (!empty($this->_cart->cartData['VatTax'])) {
                if (count($this->_cart->cartData['VatTax']) < 2) {
                    reset($this->_cart->cartData['VatTax']);
                    $taxd = current($this->_cart->cartData['VatTax']);
                    $tax = shopFunctionsF::getTaxNameWithValue(vmText::_($taxd['calc_name']), $taxd['calc_value']);
                }
            }
            $priceHeaders .= ';' . $tax;
        }
        return array(
            vmText::_('COM_VIRTUEMART_CART_NAME'),
            $priceHeaders,
            vmText::_('COM_VIRTUEMART_CART_QUANTITY'),
            vmText::_('COM_VIRTUEMART_CART_TOTAL'),
        );
    }

    /**
     * Start cart form
     *
     * @return string
     */
    public function beginCheckoutForm() {
        $action = Route::_('index.php?option=com_virtuemart&view=cart' . '', $this->_component->useXHTML, $this->_component->useSSL);
        return <<<STARTFORM
        <div id="cart-view" class="cart-view">
            <form method="post" id="checkoutForm" name="checkoutForm" action="$action">
STARTFORM;
    }

    /**
     * End cart form
     *
     * @return string
     */
    public function endCheckoutForm() {
        $orderLanguage = $this->_component->order_language;
        return <<<ENDFORM
        <input type='hidden' name='order_language' value='$orderLanguage'/>
		<input type='hidden' name='task' value='updatecart'/>
		<input type='hidden' name='option' value='com_virtuemart'/>
		<input type='hidden' name='view' value='cart'/>
    </form>
</div>
<div style="display: none" class="form-hidden-container"></div>
ENDFORM;
    }

    /**
     * Include cart scripts
     *
     * @return string
     */
    public function includeScripts()
    {
        vmJsApi::vmValidator();

        if (VmConfig::get('oncheckout_ajax', false)) {
            $updDynamicListeners = <<<SCRIPT
if (typeof Virtuemart.containerSelector === 'undefined') { 
    Virtuemart.containerSelector = '#cart-view'; 
}
if (typeof Virtuemart.container === 'undefined') { 
    Virtuemart.container = jQuery(Virtuemart.containerSelector); 
}
jQuery(document).ready(function() {
    if (Virtuemart.container) {
        Virtuemart.updDynFormListeners();
    }
});
SCRIPT;
            vmJsApi::addJScript('updDynamicListeners', $updDynamicListeners);
        }

        $orderDoneLink = Route::_('index.php?option=com_virtuemart&view=cart&task=orderdone');
        $checkoutFormSubmit = <<<SCRIPT
Virtuemart.bCheckoutButton = function(e) {
    e.preventDefault();
    jQuery(this).vm2front('startVmLoading');
    jQuery(this).attr('disabled', 'true');
    jQuery(this).removeClass( 'vm-button-correct' );
    jQuery(this).addClass( 'vm-button' );
    jQuery(this).fadeIn( 400 );
    var name = jQuery(this).attr('name');
    var div = '<input name="' + name + '" value="1" type="hidden">';
    if(name == 'confirm'){
        jQuery('#checkoutForm').attr('action','$orderDoneLink');
    }
    jQuery('#checkoutForm').append(div);
    //Virtuemart.updForm();

    jQuery('#checkoutForm').submit();
}
jQuery(document).ready(function($) {
    jQuery(this).vm2front('stopVmLoading');
    var el = jQuery('#checkoutFormSubmit');
    el.unbind('click dblclick');
    el.on('click dblclick', Virtuemart.bCheckoutButton);
    
    jQuery('.u-cart-remove-item').on('click', function () {
        var deleteSubmitBtn = jQuery(this).next();
        if (deleteSubmitBtn.length) {
            deleteSubmitBtn.click();
        }                
    });
    
    jQuery('.u-cart-update').on('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var updateSubmitBtn = $('.vm2-add_quantity_cart');
        if (updateSubmitBtn.length) {
            updateSubmitBtn[0].click();
        }                
    });
    
    jQuery('.u-cart-checkout-btn').on('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var checkoutSubmitBtn = $('#checkoutFormSubmit');
        if (checkoutSubmitBtn.length) {
            checkoutSubmitBtn.click();
        }
    });            
    
    jQuery('.form-login-button, .shopperform-button').on('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var formContainer = $(this).parents('.com-form-container, .com-shopperform-container');
        if (formContainer.length) {
            var formHtml = formContainer.html().trim();
            formHtml = formHtml.replace(/^<div/, '<form');
            formHtml = formHtml.replace(/div>$/, 'form>');
            formHtml = formHtml.replaceAll('data-name=', 'name=');
            formHtml = formHtml.replaceAll('data-action=', 'action=');
            formHtml = formHtml.replaceAll('data-method=', 'method=');
            var hiddenForm = $(formHtml);
            formContainer.find('*[data-name]').each(function () {
                var userInput = $(this);
                var userInputType = userInput.attr('type');
                var dataName = userInput.attr('data-name');
                var tagName = userInput.prop('tagName');
                if (tagName === 'SELECT') {
                    hiddenForm.find('select[name=\"' + dataName + '\"]').val(userInput.val());
                } else if (userInputType == 'checkbox') {
                    hiddenForm.find('input[name=\"' + dataName + '\"]')[0].setAttribute('checked', userInput.checked);
                } else if (userInputType == 'text' || userInputType == 'password') {
                    hiddenForm.find('input[name=\"' + dataName + '\"]')[0].setAttribute('value', userInput.val());
                }
            });
            $('.form-hidden-container').html('');
            $('.form-hidden-container').append(hiddenForm);                    
            hiddenForm.submit();
        }         
    });     
});
SCRIPT;
        vmJsApi::addJScript('vm-checkoutFormSubmit', $checkoutFormSubmit);

        if (!VmConfig::get('oncheckout_ajax', false)) {
            $STisBT = <<<SCRIPT
jQuery(document).ready(function($) {        
    if ( $('#STsameAsBTjs').is(':checked')) {
        $('#output-shipto-display').hide();
    } else {
        $('#output-shipto-display').show();
    }
    $('#STsameAsBTjs').click(function(event) {
        if($(this).is(':checked')){
            $('#STsameAsBT').val('1') ;
            $('#output-shipto-display').hide();
        } else {
            $('#STsameAsBT').val('0') ;
            $('#output-shipto-display').show();
        }
        var form = jQuery('#checkoutFormSubmit');
        form.submit();
    });
});
SCRIPT;
            vmJsApi::addJScript('vm-STisBT', $STisBT);
        }

        $this->_component->addCheckRequiredJs();
        vmJsApi::addJScript('vmprices');
        $scripts = vmJsApi::writeJS();
        return <<<SCRITPS
<div style="display:none;" id="cart-js">
    $scripts
</div>
SCRITPS;
    }

    /**
     * Get cart product items
     *
     * @return array
     */
    public function getProductItems()
    {
        $productItems = array();
        foreach ($this->_cart->products as $pkey => $prow) {
            $productItem = array();
            $prow->prices = array_merge($prow->prices, $this->_cart->cartPrices[$pkey]);
            $productItem['position'] = '<input type="hidden" name="cartpos[]" value="' . $pkey . '">';
            $imageUrl = '';
            if ($prow->virtuemart_media_id && !empty($prow->images[0])) {
                $imageHtml = $prow->images[0]->displayMediaThumb('', false);
                preg_match('/src=[\'"]([\s\S]+?)[\'"]/', $imageHtml, $matches);
                if (count($matches) > 1) {
                    $imageUrl = $matches[1];
                }
            }
            $productItem['image'] = $imageUrl;
            //$productItem['name'] = HTMLHelper::link ($prow->url, $prow->product_name);
            $productItem['name'] = $prow->product_name;
            $productItem['name-url'] = $prow->url;
            $productItem['customfields'] = $this->_component->customfieldsModel->CustomsFieldCartDisplay($prow);

            $prices = '';
            /*if (VmConfig::get('checkout_show_origprice', 1) && $prow->prices['discountedPriceWithoutTax'] != $prow->prices['priceWithoutTax']) {
                $prices = $this->_component->currencyDisplay->createPriceDiv('basePriceVariant', '', $prow->prices, true) . '<br />';
            }*/
            if ($prow->prices['discountedPriceWithoutTax']) {
                $prices .= $this->_component->currencyDisplay->createPriceDiv('discountedPriceWithoutTax', '', $prow->prices, true);
            } else {
                $prices .= $this->_component->currencyDisplay->createPriceDiv('basePriceVariant', '', $prow->prices, true);
            }

            $productItem['prices'] = $prices;
            if (VmConfig::get('show_tax')) {
                $productItem['tax'] = $this->_component->currencyDisplay->createPriceDiv('taxAmount', '', $prow->prices, true, false, $prow->quantity, true, true);
            }

            if ($prow->step_order_level) {
                $step = $prow->step_order_level;
            } else {
                $step = 1;
            }
            if ($step == 0) {
                $step = 1;
            }
            $wrongAmountAdded =  vmText::_('COM_VIRTUEMART_WRONG_AMOUNT_ADDED', true);
            $cartUpdateText = vmText::_('COM_VIRTUEMART_CART_UPDATE');
            $quantityValue = $prow->quantity;
            $quantity = <<<QUANTITY
<input type="text"
       onblur="Virtuemart.checkQuantity(this, $step,'$wrongAmountAdded');"
       onclick="Virtuemart.checkQuantity(this, $step,'$wrongAmountAdded');"
       onchange="Virtuemart.checkQuantity(this, $step,'$wrongAmountAdded');"
       onsubmit="Virtuemart.checkQuantity(this, $step,'$wrongAmountAdded');"
       title="$cartUpdateText" class="quantity-input js-recalculate" size="3" maxlength="4" name="quantity[$pkey]" value="$quantityValue" />
QUANTITY;
            $productItem['quantity'] = $quantity;
            $productItem['update-button'] = '<button type="submit" style="display:none" class="vmicon vm2-add_quantity_cart" name="updatecart.' . $pkey .'" title="' . vmText::_('COM_VIRTUEMART_CART_UPDATE') . '" data-dynamic-update="1" ></button>';
            $productItem['delete-button'] = '<button type="submit" style="display:none" class="vmicon vm2-remove_from_cart" name="delete.' . $pkey .'" title="' . vmText::_('COM_VIRTUEMART_CART_DELETE') .'" ></button>';

            $totalPrices = '';
            /*if (VmConfig::get('checkout_show_origprice', 1) && !empty($prow->prices['basePriceWithTax']) && $prow->prices['basePriceWithTax'] != $prow->prices['salesPrice']) {
                $totalPrices = $this->_component->currencyDisplay->createPriceDiv('basePriceWithTax', '', $prow->prices, true, false, $prow->quantity) . '<br />';
            } elseif (VmConfig::get('checkout_show_origprice', 1) && empty($prow->prices['basePriceWithTax']) && !empty($prow->prices['basePriceVariant']) && $prow->prices['basePriceVariant'] != $prow->prices['salesPrice']) {
                $totalPrices = $this->_component->currencyDisplay->createPriceDiv('basePriceVariant', '', $prow->prices, true, false, $prow->quantity) . '<br />';
            }*/
            $totalPrices .= $this->_component->currencyDisplay->createPriceDiv('salesPrice', '', $prow->prices, true, false, $prow->quantity);
            $productItem['total-prices'] = $totalPrices;
            array_push($productItems, $productItem);
        }
        return $productItems;
    }

    /**
     * Get continue button options
     *
     * @return array
     */
    public function continueShopping()
    {
        return array('link' => $this->_component->continue_link, 'content' => vmText::_('COM_VIRTUEMART_CONTINUE_SHOPPING'));
    }

    /**
     * Get cart blocks
     *
     * @param array $controlOptions Block options
     *
     * @return array|array[]
     */
    public function getCartBlocks($controlOptions)
    {
        $uri = vmUri::getCurrentUrlBy('get');
        $uri = str_replace(array('?tmpl=component','&tmpl=component'), '', $uri);
        $loginBlockContent = shopFunctionsF::getLoginForm($this->_cart, false, $uri);
        if ($loginBlockContent) {
            $loginBlockContent = str_replace('class="inputbox', 'class="' . $controlOptions['inputClass'] . '"', $loginBlockContent);
            $loginBlockContent = str_replace('class="form-login-button', 'class="form-login-button ' . $controlOptions['buttonClass'] . '"', $loginBlockContent);
            $loginBlockContent = str_replace('name="', 'data-name="', $loginBlockContent);
            $loginBlockContent = str_replace('action="', 'data-action="', $loginBlockContent);
            $loginBlockContent = str_replace('method="', 'data-method="', $loginBlockContent);
            $loginBlockContent = str_replace('<form', '<div', $loginBlockContent);
            $loginBlockContent = str_replace('</form>', '</div>', $loginBlockContent);
            $this->_cartBlocks['login'] = array(
                'header' => 'Login Form',
                'content' => $loginBlockContent
            );
        }

        if ($this->_component->allowChangeShopper and !$this->_component->isPdf) {
            $shopperBlockContent = $this->_component->loadTemplate('shopperform');
            $shopperBlockContent = str_replace('class="button', 'class="' . $controlOptions['buttonClass'] . '"', $shopperBlockContent);
            $shopperBlockContent = str_replace('class="shopperform-button', 'class="shopperform-button ' . $controlOptions['buttonClass'] . '"', $shopperBlockContent);
            $shopperBlockContent = str_replace('name="', 'data-name="', $shopperBlockContent);
            $shopperBlockContent = str_replace('action="', 'data-action="', $shopperBlockContent);
            $shopperBlockContent = str_replace('method="', 'data-method="', $shopperBlockContent);
            $shopperBlockContent = str_replace('<form', '<div', $shopperBlockContent);
            $shopperBlockContent = str_replace('</form>', '</div>', $shopperBlockContent);
            $this->_cartBlocks['changeshopper'] = array(
                'header' => vmText::_('COM_VIRTUEMART_CART_CHANGE_SHOPPER'),
                'content' => $shopperBlockContent
            );
        }

        if (VmConfig::get('coupons_enable')) {
            if (!empty($this->_component->layoutName) && $this->_component->layoutName == $this->_cart->layout) {
                $couponBlockContent = $this->_component->loadTemplate('coupon');
            }
            if (!empty($this->_cart->cartData['couponCode'])) {
                $couponBlockContent .= '<br />' . $this->_cart->cartData['couponCode'];
                $couponBlockContent .= '<br />' . ($this->_cart->cartData['couponDescr'] ? (' (' . $this->_cart->cartData['couponDescr'] . ')') : '');
                $couponBlockContent .= $this->_component->currencyDisplay->createPriceDiv('salesPriceCoupon', '', $this->_cart->cartPrices['salesPriceCoupon'], false);
            }
            if ($couponBlockContent) {
                $couponBlockContent = str_replace('class="coupon"', 'class="' . $controlOptions['inputClass'] . '"', $couponBlockContent);
                $couponBlockContent = str_replace('class="details-button"', 'class="' . $controlOptions['buttonClass'] . '"', $couponBlockContent);
                $this->_cartBlocks['coupon'] = array('header' => 'Coupon', 'content' => $couponBlockContent);
            }
        }

        $billToContent = $this->_component->loadTemplate('billto');
        $billToContent = str_replace('class="details', 'class="' . $controlOptions['buttonClass'] . '"', $billToContent);
        $this->_cartBlocks['billto'] = array('header' => vmText::_('COM_VIRTUEMART_USER_FORM_BILLTO_LBL'),
            'content' => $billToContent);

        $shipToContent = $this->_component->loadTemplate('shipto');
        $shipToContent = str_replace('class="details', 'class="' . $controlOptions['buttonClass'] . '"', $shipToContent);
        $this->_cartBlocks['shipto'] = array('header' => vmText::_('COM_VIRTUEMART_USER_FORM_SHIPTO_LBL'),
            'content' => $shipToContent);



        if (VmConfig::get('oncheckout_opc', true) || !VmConfig::get('oncheckout_show_steps', false)
            || (!VmConfig::get('oncheckout_opc', true) && VmConfig::get('oncheckout_show_steps', false)
            && !empty($this->_cart->virtuemart_shipmentmethod_id))
        ) {
            $shipmentHeader = vmText::_('COM_VIRTUEMART_CART_SELECTED_SHIPMENT');
            $shipmentContent = '';
            if (!$this->_cart->automaticSelectedShipment) {
                $shipmentContent = $this->_cart->cartData['shipmentName'] . '<br/>';
                if (!empty($this->_component->layoutName) && $this->_component->layoutName == $this->_cart->layout) {
                    if (VmConfig::get('oncheckout_opc', 0)) {
                        $previouslayout = $this->_component->setLayout('select');
                        $shipmentContent .= $this->_component->loadTemplate('shipment');
                        $this->_component->setLayout($previouslayout);
                    } else {
                        $shipmentContent .= HTMLHelper::_('link', Route::_('index.php?option=com_virtuemart&view=cart&task=edit_shipment', $this->_component->useXHTML, $this->_component->useSSL), $this->_component->select_shipment_text, 'class=""');
                    }
                } else {
                    $shipmentContent .= vmText::_('COM_VIRTUEMART_CART_SHIPPING');
                }
            } else {
                $shipmentContent .= $this->_cart->cartData['shipmentName'] . '<br />';
                $shipmentContent .=  $this->_component->currencyDisplay->createPriceDiv('shipmentValue', '', $this->_cart->cartPrices['shipmentValue'], true);
            }

            if ($this->_cart->cartPrices['salesPriceShipment'] < 0) {
                $shipmentContent .= $this->_component->currencyDisplay->createPriceDiv('salesPriceShipment', '', $this->_cart->cartPrices['salesPriceShipment'], false) . '<br />';
            }
            $shipmentContent .= $this->_component->currencyDisplay->createPriceDiv('salesPriceShipment', '', $this->_cart->cartPrices['salesPriceShipment'], false) . '<br />';
            $this->_cartBlocks['shipment'] = array('header' => $shipmentHeader, 'content' => $shipmentContent);
        }

        if ($this->_cart->pricesUnformatted['salesPrice']>0.0 && (VmConfig::get('oncheckout_opc', true) || !VmConfig::get('oncheckout_show_steps', false)
            || ((!VmConfig::get('oncheckout_opc', true) && VmConfig::get('oncheckout_show_steps', false))
            && !empty($this->_cart->virtuemart_paymentmethod_id)))
        ) {
            $paymentHeader = vmText::_('COM_VIRTUEMART_CART_SELECTED_PAYMENT');
            $paymentContent = '';
            if (!$this->_cart->automaticSelectedPayment) {
                $paymentContent = $this->_cart->cartData['paymentName'] . '<br/>';
                if (!empty($this->_component->layoutName) && $this->_component->layoutName == $this->_cart->layout) {
                    if (VmConfig::get('oncheckout_opc', 0)) {
                        $previouslayout = $this->_component->setLayout('select');
                        $paymentContent .= $this->_component->loadTemplate('payment');
                        $this->_component->setLayout($previouslayout);
                    } else {
                        $paymentContent .= HTMLHelper::_('link', Route::_('index.php?option=com_virtuemart&view=cart&task=editpayment', $this->_component->useXHTML, $this->_component->useSSL), $this->_component->select_payment_text, 'class=""');
                    }
                } else {
                    $paymentContent .= vmText::_('COM_VIRTUEMART_CART_PAYMENT');
                }
            } else {
                $paymentContent .= $this->_cart->cartData['paymentName'];
            }
            if ($this->_cart->cartPrices['salesPricePayment'] < 0) {
                $paymentContent .= $this->_component->currencyDisplay->createPriceDiv('salesPricePayment', '', $this->_cart->cartPrices['salesPricePayment'], false);
            }
            $paymentContent .= $this->_component->currencyDisplay->createPriceDiv('salesPricePayment', '', $this->_cart->cartPrices['salesPricePayment'], false);
            $this->_cartBlocks['payment'] = array('header' => $paymentHeader, 'content' => $paymentContent);
        }

        $this->_cartBlocks['cartfields'] = array('header' => '', 'content' => $this->_component->loadTemplate('cartfields'));
        $cartTotalsBlock = array('cartTotals' => array('header' => '', 'content' => $this->getCartTotals()));
        return array_merge(array_slice($this->_cartBlocks, 0, 1), $cartTotalsBlock, array_slice($this->_cartBlocks, 1));
    }

    /**
     * Get cart totals
     *
     * @return array
     */
    public function getCartTotals()
    {
        $subTotal = $this->_component->currencyDisplay->createPriceDiv('salesPrice', '', $this->_cart->cartPrices, true);
        $total = $this->_component->currencyDisplay->createPriceDiv('billTotal', '', $this->_cart->cartPrices['billTotal'], true);
        return array(
            'header' => vmText::_('COM_VIRTUEMART_CART_TOTAL'),
            'subtotalText' => vmText::_('COM_VIRTUEMART_ORDER_PRINT_PRODUCT_PRICES_TOTAL'),
            'subtotal' => $subTotal,
            'totalText' => vmText::_('COM_VIRTUEMART_CART_TOTAL'),
            'total' => $total,
            'checkoutBtn' => $this->checkOut(),
            'checkoutBtnText' => $this->_component->checkout_task === 'checkout' ? vmText::_('COM_VIRTUEMART_CHECKOUT_TITLE') : vmText::_('COM_VIRTUEMART_ORDER_CONFIRM_MNU'),
        );
    }

    /**
     * Get checkout button options
     *
     * @return array|string|string[]
     */
    public function checkOut()
    {
        return str_replace('<button', '<button style="display:none"', $this->_component->checkout_link_html);
    }
}
