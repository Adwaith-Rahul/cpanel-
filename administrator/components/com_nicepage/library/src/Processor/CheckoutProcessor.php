<?php
/**
 * @package   Nicepage Website Builder
 * @author    Nicepage https://www.nicepage.com
 * @copyright Copyright (c) 2016 - 2019 Nicepage
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 or later
 */

namespace NP\Processor;

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use \vmJsApi, \vmText, \VmConfig, \CurrencyDisplay;
class CheckoutProcessor
{
    private $_templateData;
    private $_fields;
    private $_buttons;
    private $_cartTotals;
    private $_component = null;

    /**
     * CheckoutProcessor constructor.
     *
     * @param array $templateData Template data
     */
    public function __construct($templateData = null)
    {
        $this->_templateData = $templateData;
        if ($this->_templateData && isset($this->_templateData['checkoutComponent'])) {
            $this->_component = $this->_templateData['checkoutComponent'];
            $this->_buttons = $this->getButtons();
            $this->_cartTotals = $this->getCartTotals();
        }
    }

    /**
     * Process checkout template
     *
     * @param string $content Content
     *
     * @return string|string[]|null
     */
    public function process($content) {
        if (!$this->_component) {
            return $content;
        }
        $content = preg_replace_callback('/<\!--checkout_template-->([\s\S]+?)<\!--\/checkout_template-->/', array(&$this, '_processCheckoutTemplate'), $content);
        return $content . $this->includeScripts();
    }

    /**
     * Process checkout template content
     *
     * @param array $checkoutTemplateMatch Matches
     *
     * @return array|string|string[]|null
     */
    private function _processCheckoutTemplate($checkoutTemplateMatch) {
        $checkoutTemplateHtml = $checkoutTemplateMatch[1];
        $checkoutTemplateHtml = preg_replace_callback('/<\!--checkout_billing_details_block-->([\s\S]+?)<\!--\/checkout_billing_details_block-->/', array(&$this, '_processCheckoutBillingDetailsBlock'), $checkoutTemplateHtml);
        $checkoutTemplateHtml = preg_replace_callback('/<\!--checkout_totals_block-->([\s\S]+?)<\!--\/checkout_totals_block-->/', array(&$this, '_processCheckoutTotalsBlock'), $checkoutTemplateHtml);
        return $checkoutTemplateHtml;
    }

    /**
     * @param array $checkoutTotalsBlockMatch Found element
     *
     * @return array|string|string[]|null
     */
    private function _processCheckoutTotalsBlock($checkoutTotalsBlockMatch) {
        $checkoutTotalsBlockHtml = $checkoutTotalsBlockMatch[1];
        $checkoutTotalsBlockHtml = preg_replace_callback('/<\!--checkout_block_header-->([\s\S]+?)<\!--\/checkout_block_header-->/', array(&$this, '_processCheckoutTotalsBlockHeader'), $checkoutTotalsBlockHtml);
        $checkoutTotalsBlockHtml = preg_replace_callback('/<\!--checkout_block_content-->([\s\S]+?)<\!--\/checkout_block_content-->/', array(&$this, '_processCheckoutTotalsBlockContent'), $checkoutTotalsBlockHtml);
        return $checkoutTotalsBlockHtml;
    }

    /**
     * @param array $checkoutTotalsBlockHeaderMatch Found element
     *
     * @return array|string|string[]|null
     */
    private function _processCheckoutTotalsBlockHeader($checkoutTotalsBlockHeaderMatch) {
        $checkoutTotalsBlockHeaderHtml = $checkoutTotalsBlockHeaderMatch[1];
        return preg_replace_callback(
            '/<\!--checkout_block_header_content-->([\s\S]+?)<\!--\/checkout_block_header_content-->/',
            function () {
                return $this->_cartTotals['header'];
            },
            $checkoutTotalsBlockHeaderHtml
        );
    }

    /**
     * @param array $checkoutTotalsBlockContentMatch Found element
     *
     * @return array|string|string[]|null
     */
    private function _processCheckoutTotalsBlockContent($checkoutTotalsBlockContentMatch) {
        $checkoutTotalsBlockContentHtml = $checkoutTotalsBlockContentMatch[1];
        $checkoutTotalsBlockContentHtml = preg_replace_callback('/<\!--checkout_totals_table-->([\s\S]+?)<\!--\/checkout_totals_table-->/', array(&$this, '_processCheckoutTotalsTable'), $checkoutTotalsBlockContentHtml);
        $checkoutTotalsBlockContentHtml = preg_replace_callback('/<\!--checkout_placeorder_form_container-->([\s\S]+?)<\!--\/checkout_placeorder_form_container-->/', array(&$this, '_processCheckoutPlaceorderFormContainer'), $checkoutTotalsBlockContentHtml);
        return $checkoutTotalsBlockContentHtml;
    }

    /**
     * @param array $checkoutPlaceorderFormContainerMatch Found element
     *
     * @return array|string|string[]|null
     */
    private function _processCheckoutPlaceorderFormContainer($checkoutPlaceorderFormContainerMatch) {
        $checkoutPlaceorderFormContainerHtml = $checkoutPlaceorderFormContainerMatch[1];
        $checkoutPlaceorderFormContainerHtml = str_replace('u-inner-form', 'u-inner-form u-form-custom-backend', $checkoutPlaceorderFormContainerHtml);
        $checkoutPlaceorderFormContainerHtml = str_replace('type="submit"', 'type="hidden"', $checkoutPlaceorderFormContainerHtml);
        $checkoutPlaceorderFormContainerHtml = preg_replace('/<\!--checkout_payment_radio_button-->([\s\S]+?)<\!--\/checkout_payment_radio_button-->/', '', $checkoutPlaceorderFormContainerHtml);
        $checkoutPlaceorderFormContainerHtml = preg_replace_callback('/<\!--checkout_payment_submit_button-->([\s\S]+?)<\!--\/checkout_payment_submit_button-->/', array(&$this, '_processCheckoutPaymentSubmitButton'), $checkoutPlaceorderFormContainerHtml);
        return $checkoutPlaceorderFormContainerHtml;
    }

    /**
     * @param array $checkoutPaymentSubmitButtonMatch Found element
     *
     * @return string
     */
    private function _processCheckoutPaymentSubmitButton($checkoutPaymentSubmitButtonMatch) {
        $checkoutPaymentSubmitButtonHtml = $checkoutPaymentSubmitButtonMatch[1];
        $checkoutPaymentSubmitButtonHtml = preg_replace_callback(
            '/<\!--checkout_payment_submit_button_content-->([\s\S]+?)<\!--\/checkout_payment_submit_button_content-->/',
            function () {
                return '[[content]]';
            },
            $checkoutPaymentSubmitButtonHtml
        );
        $checkoutPaymentSubmitButtonHtml = preg_replace('/href="[^"]*?"/', 'href="[[url]]"', $checkoutPaymentSubmitButtonHtml);
        return $this->renderButtons($checkoutPaymentSubmitButtonHtml);
    }

    /**
     * @param array $checkoutTotalsTableContentMatch Found element
     *
     * @return array|string|string[]|null
     */
    private function _processCheckoutTotalsTable($checkoutTotalsTableContentMatch) {
        $checkoutTotalsTableContentHtml = $checkoutTotalsTableContentMatch[1];
        $checkoutTotalsTableContentHtml = preg_replace(
            '/<\!--checkout_price_subtotal_text-->([\s\S]+?)<\!--\/checkout_price_subtotal_text-->/',
            $this->_cartTotals['subtotalText'],
            $checkoutTotalsTableContentHtml
        );
        $checkoutTotalsTableContentHtml = preg_replace(
            '/<\!--checkout_price_subtotal-->([\s\S]+?)<\!--\/checkout_price_subtotal-->/',
            $this->_cartTotals['subtotal'],
            $checkoutTotalsTableContentHtml
        );
        $checkoutTotalsTableContentHtml = preg_replace(
            '/<\!--checkout_price_total_text-->([\s\S]+?)<\!--\/checkout_price_total_text-->/',
            $this->_cartTotals['totalText'],
            $checkoutTotalsTableContentHtml
        );
        $checkoutTotalsTableContentHtml = preg_replace(
            '/<\!--checkout_price_total-->([\s\S]+?)<\!--\/checkout_price_total-->/',
            $this->_cartTotals['total'],
            $checkoutTotalsTableContentHtml
        );
        return $checkoutTotalsTableContentHtml;
    }

    /**
     * @param array $checkoutBillingDetailsBlockMatch Found element
     *
     * @return array|string|string[]|null
     */
    private function _processCheckoutBillingDetailsBlock($checkoutBillingDetailsBlockMatch) {
        $checkoutBillingDetailsBlockHtml = $checkoutBillingDetailsBlockMatch[1];
        $checkoutBillingDetailsBlockHtml = preg_replace_callback('/<\!--checkout_block_header-->([\s\S]+?)<\!--\/checkout_block_header-->/', array(&$this, '_processCheckoutBlockHeader'), $checkoutBillingDetailsBlockHtml);
        $checkoutBillingDetailsBlockHtml = preg_replace_callback('/<\!--checkout_block_content-->([\s\S]+?)<\!--\/checkout_block_content-->/', array(&$this, '_processCheckoutBlockContent'), $checkoutBillingDetailsBlockHtml);
        return $checkoutBillingDetailsBlockHtml;
    }

    /**
     * @param array $checkoutBlockContentMatch Found element
     *
     * @return array|string|string[]|null
     */
    private function _processCheckoutBlockContent($checkoutBlockContentMatch) {
        $checkoutBlockContentHtml = $checkoutBlockContentMatch[1];
        $checkoutBlockContentHtml = preg_replace_callback('/<\!--checkout_form_container-->([\s\S]+?)<\!--\/checkout_form_container-->/', array(&$this, '_processCheckoutFormContainer'), $checkoutBlockContentHtml);
        return $checkoutBlockContentHtml;
    }

    /**
     * @param array $checkoutFormContainerMatch Found element
     *
     * @return array|string|string[]|null
     */
    private function _processCheckoutFormContainer($checkoutFormContainerMatch) {
        $checkoutFormContainerHtml = $checkoutFormContainerMatch[1];
        $checkoutFormContainerHtml = str_replace('u-inner-form', 'u-inner-form u-form-custom-backend', $checkoutFormContainerHtml);
        $checkoutFormContainerHtml = preg_replace_callback('/<\!--checkout_form-->([\s\S]+?)<\!--\/checkout_form-->/', array(&$this, '_processCheckoutForm'), $checkoutFormContainerHtml);
        return $checkoutFormContainerHtml;
    }

    /**
     * @param array $checkoutFormMatch Found element
     *
     * @return array|string|string[]
     */
    private function _processCheckoutForm($checkoutFormMatch) {
        $checkoutFormHtml = $checkoutFormMatch[1];
        $this->_fields = array();
        $reFormGroup = '/<\!--checkout_form_group-->([\s\S]+?)<\!--\/checkout_form_group-->/';
        $checkoutFormHtml = preg_replace_callback($reFormGroup, array(&$this, '_processCheckoutFormGroup'), $checkoutFormHtml);
        $result = $this->renderFields($this->_fields);
        $checkoutFormHtml = preg_replace($reFormGroup, $result, $checkoutFormHtml, 1);
        $checkoutFormHtml = preg_replace($reFormGroup, '', $checkoutFormHtml);

        $formData = $this->getAddressFormData();
        $checkoutFormHtml = preg_replace('/action="[^"]*?"/', 'action="' . $formData['action'] .'"', $checkoutFormHtml);
        $checkoutFormHtml = preg_replace('/(<form[^>]+?)(name="[^"]*?")([^>]+?>)/', '$1name="' . $formData['name'] .'"$3', $checkoutFormHtml);
        $checkoutFormHtml = str_replace('</form>', $formData['hiddenFields'] . '</form>', $checkoutFormHtml);
        return $checkoutFormHtml;
    }

    /**
     * @param array $checkoutFormGroupMatch Found element
     *
     * @return mixed
     */
    private function _processCheckoutFormGroup($checkoutFormGroupMatch) {
        $fullFormGroupHtml = $checkoutFormGroupMatch[0];
        $checkoutFormGroupHtml = $checkoutFormGroupMatch[1];
        $controlType = '';
        if (strpos($checkoutFormGroupHtml, '<input') !== false) {
            $controlType = 'input';
        } else if (strpos($checkoutFormGroupHtml, '<select') !== false) {
            $controlType = 'select';
        } if (strpos($checkoutFormGroupHtml, '<textarea') !== false) {
            $controlType = 'textarea';
        }
        if (!$controlType || isset($this->_fields[$controlType])) {
            return $fullFormGroupHtml;
        }
        $this->_fields[$controlType] = array();
        $checkoutFormGroupHtml = preg_replace_callback('/<\!--checkout_form_group_label-->([\s\S]+?)<\!--\/checkout_form_group_label-->/', array(&$this, '_processCheckoutFormGroupLabel'), $checkoutFormGroupHtml);
        $checkoutFormGroupHtml = preg_replace_callback('/<\!--checkout_form_group_field-->([\s\S]+?)<\!--\/checkout_form_group_field-->/', array(&$this, '_processCheckoutFormGroupField'), $checkoutFormGroupHtml);
        $this->_fields[$controlType]['group'] = $checkoutFormGroupHtml;
        return $fullFormGroupHtml;
    }

    /**
     * @param array $checkoutFormGroupFieldMatch Found element
     *
     * @return string
     */
    private function _processCheckoutFormGroupField($checkoutFormGroupFieldMatch) {
        $checkoutFormGroupFieldHtml = $checkoutFormGroupFieldMatch[1];
        $checkoutFormGroupFieldHtml = preg_replace('/placeholder="[^"]*?"/', 'placeholder="[[placeholder]]"', $checkoutFormGroupFieldHtml);
        $checkoutFormGroupFieldHtml = preg_replace('/name="[^"]*?"/', 'name="[[name]]"', $checkoutFormGroupFieldHtml);
        $checkoutFormGroupFieldHtml = preg_replace('/type="[^"]*?"/', 'type="[[type]]"', $checkoutFormGroupFieldHtml);
        $checkoutFormGroupFieldHtml = preg_replace('/required="[^"]*?"/', 'required="[[required]]"', $checkoutFormGroupFieldHtml);
        $controlType = array_key_last($this->_fields);
        $this->_fields[$controlType]['field'] = $checkoutFormGroupFieldHtml;
        return '[[field]]';
    }

    /**
     * @param array $checkoutFormGroupLabelMatch Found element
     *
     * @return string
     */
    private function _processCheckoutFormGroupLabel($checkoutFormGroupLabelMatch) {
        $checkoutFormGroupLabelHtml = $checkoutFormGroupLabelMatch[1];
        $checkoutFormGroupLabelHtml = preg_replace_callback(
            '/<\!--checkout_form_group_label_content-->([\s\S]+?)<\!--\/checkout_form_group_label_content-->/',
            function () {
                return '[[content]]';
            },
            $checkoutFormGroupLabelHtml
        );
        $controlType = array_key_last($this->_fields);
        $this->_fields[$controlType]['label'] = $checkoutFormGroupLabelHtml;
        return '[[label]]';
    }

    /**
     * @param array $checkoutBlockHeaderMatch Found element
     *
     * @return array|string|string[]|null
     */
    private function _processCheckoutBlockHeader($checkoutBlockHeaderMatch) {
        $checkoutBlockHeaderHtml = $checkoutBlockHeaderMatch[1];
        $header = $this->getAddressTypeHeaderText();
        return preg_replace_callback(
            '/<\!--checkout_block_header_content-->([\s\S]+?)<\!--\/checkout_block_header_content-->/',
            function () use ($header) {
                return $header;
            },
            $checkoutBlockHeaderHtml
        );
    }

    /**
     * Get address title
     *
     * @return string
     */
    public function getAddressTypeHeaderText() {
        if ($this->_component->address_type == 'BT') {
            return vmText::_('COM_VIRTUEMART_USER_FORM_EDIT_BILLTO_LBL');
        }
        return vmText::_('COM_VIRTUEMART_USER_FORM_ADD_SHIPTO_LBL');
    }

    /**
     * Include checkout scripts
     *
     * @return void
     */
    public function includeScripts()
    {
        //vmJsApi::css('vmpanels');
        $scripts = vmJsApi::getJScripts();
        if ($scripts && isset($scripts['vm-validator'])) {
            $vmValidator = $scripts['vm-validator'];
            $vmValidator['script'] = preg_replace('/\[[^]]+?\]/', '[]', $vmValidator['script']);
            vmJsApi::addJScript('vm-validator', $vmValidator['script']);
        }
        $script = vmJsApi::writeJS();
        return <<<SCRIPTS
<div style="display:none;" id="checkout-js">
$script
</div>
SCRIPTS;

    }

    /**
     * Render form fields
     *
     * @param array $templates Template options
     *
     * @return string
     */
    public function renderFields($templates)
    {
        $types = array(
            'email' => 'input',
            'text' => 'input',
            'password' => 'input',
            'select' => 'select',
        );
        $result = '';
        $fields = $this->getUserFields();
        for ($i = 0; $i < count($fields); $i++) {
            $field = $fields[$i];
            if (array_key_exists($field['type'], $types)) {
                $template = $templates[$types[$field['type']]];

                $labelTemplate = $template['label'];
                $labelTemplate = str_replace('[[content]]', $field['title'], $labelTemplate);
                $labelTemplate = preg_replace('/for=("|\')([^\'"]+?)("|\')/', 'for=$1' . $field['id'] . '$3', $labelTemplate);

                $fieldTemplate = $template['field'];

                if (preg_match('/<select[^>]+?>([\s\S]*?)<\/select>/', $fieldTemplate, $matches)) {
                    preg_match('/<select[^>]+?>([\s\S]*?)<\/select>/', $field['formcode'], $matches2);
                    $fieldTemplate = str_replace($matches[1], $matches2[1], $fieldTemplate);
                }

                $fieldTemplate = str_replace('[[type]]', $field['type'], $fieldTemplate);
                $fieldTemplate = str_replace('[[name]]', $field['name'], $fieldTemplate);
                $fieldTemplate = str_replace('[[placeholder]]', '', $fieldTemplate);
                $fieldTemplate = str_replace('<input ', '<input value="' . $field['value'] . '"', $fieldTemplate);
                $fieldTemplate = preg_replace('/id=("|\')([^\'"]+?)("|\')/', 'id=$1' . $field['id'] . '$3', $fieldTemplate);

                if ($field['required']) {
                    $fieldTemplate = str_replace('[[required]]', 'required', $fieldTemplate);
                } else {
                    $fieldTemplate = str_replace('required="[[required]]"', '', $fieldTemplate);
                }

                $groupTemplate = $template['group'];
                $groupTemplate = str_replace('[[label]]', $labelTemplate, $groupTemplate);
                $groupTemplate = str_replace('[[field]]', $fieldTemplate, $groupTemplate);
                $result .= $groupTemplate . "\n\r";
            }
        }
        return $result;
    }

    /**
     * Get user fields
     *
     * @return array
     */
    public function getUserFields()
    {
        $userFields = array();
        foreach ($this->_component->userFields['fields'] as $field) {
            if ($field['type'] == 'delimiter' || $field['hidden'] == true) {
                continue;
            }
            $html  = $field['formcode'];
            $id = '';
            if (preg_match('/id=("|\')([^\'"]+?)("|\')/', $html, $matches)) {
                $id = $matches[2];
            }
            $type = 'text';
            if (strpos($html, '<textarea') !== false) {
                $type = 'textarea';
            } else if (strpos($html, '<select') !== false) {
                $type = 'select';
            } else if (preg_match('/type=("|\')([^\'"]+?)("|\')/', $html, $matches)) {
                $type = $matches[2];
            }
            array_push(
                $userFields,
                array(
                    'desc' => strip_tags(empty($field['description']) ? $field['title'] : $field['description']),
                    'name' => $field['name'],
                    'title' => $field['title'],
                    'required' => $field['required'] === 1 ? true : false,
                    'type' => $type,
                    'hidden' => $field['hidden'],
                    'id' => $id,
                    'formcode' => $field['formcode'],
                    'value' => isset($field['value']) ? $field['value'] : '',
                )
            );
        }
        return $userFields;
    }

    /**
     * Get form extra info
     *
     * @return array
     */
    public function getAddressFormData() {
        $layout = $this->_component->getLayout();
        $addressType = $this->_component->address_type;
        $virtuemartUserInfoId = $this->_component->virtuemart_userinfo_id;
        $token = HTMLHelper::_('form.token');
        $hiddenFields = <<<DATA
<input type="hidden" name="option" value="com_virtuemart"/>
	<input type="hidden" name="view" value="user"/>
	<input type="hidden" name="controller" value="user"/>
	<input type="hidden" name="task" value="saveUser"/>
	<input type="hidden" name="layout" value="$layout"/>
	<input type="hidden" name="address_type" value="$addressType"/>
	$token
DATA;
        if (!empty($virtuemartUserInfoId)) {
            $hiddenFields .= '<input type="hidden" name="shipto_virtuemart_userinfo_id" value="' . (int)$virtuemartUserInfoId . '" />';
        }

        foreach ($this->_buttons as $button) {
            $hiddenFields .= $button['fakeBtn'];
        }

        return array(
            'name' => 'userForm',
            'action' => Route::_('index.php?option=com_virtuemart&view=user', $this->_component->useXHTML, $this->_component->useSSL),
            'hiddenFields' => $hiddenFields,
        );
    }

    /**
     * Get payment buttons
     *
     * @return array
     */
    public function getButtons() {
        $buttons = array();
        $rview = 'user';
        if ($this->_component->cart->_fromCart or $this->_component->cart->getInCheckOut()) {
            $rview = 'cart';
        }
        if (VmConfig::get('oncheckout_show_register', 1)
            && $this->_component->userDetails->JUser->id == 0
            && $this->_component->address_type == 'BT'
            && $rview == 'cart'
        ) {
            array_push(
                $buttons,
                array(
                    'id' => 'register',
                    'url' => '#',
                    'content' => vmText::_('COM_VIRTUEMART_REGISTER_AND_CHECKOUT'),
                    'fakeBtn' => '<button name="register" style="display: none;" type="submit" onclick="javascript:return myValidator(userForm,true);"></button>',
                )
            );
            if (!VmConfig::get('oncheckout_only_registered', 0)) {
                array_push(
                    $buttons,
                    array(
                        'id' => 'save',
                        'url' => '#',
                        'content' => vmText::_('COM_VIRTUEMART_CHECKOUT_AS_GUEST'),
                        'fakeBtn' => '<button name="save"  style="display: none;" type="submit" onclick="javascript:return myValidator(userForm, false);"></button>',
                    )
                );
            }
        } else {
            array_push(
                $buttons,
                array(
                    'id' => 'register',
                    'url' => '#',
                    'content' => vmText::_('COM_VIRTUEMART_SAVE'),
                    'fakeBtn' => '<button name="register" style="display: none;" type="submit" onclick="javascript:return myValidator(userForm,true);"></button>',
                )
            );
        }
        array_push(
            $buttons,
            array(
                'id' => 'cancel',
                'url' => '#',
                'content' => vmText::_('COM_VIRTUEMART_CANCEL'),
                'fakeBtn' => '<button name="cancel" style="display: none;" type="reset" onclick="window.location.href=\'' . Route::_('index.php?option=com_virtuemart&view=' . $rview.'&task=cancel') . '\'"></button>',
            )
        );
        return $buttons;
    }

    /**
     * Get cart totals
     *
     * @return array
     */
    public function getCartTotals()
    {
        $this->_component->cart->prepareCartData();
        $currencyDisplay = CurrencyDisplay::getInstance();
        $subTotal = $currencyDisplay->createPriceDiv('salesPrice', '', $this->_component->cart->cartPrices, true);
        $total = $currencyDisplay->createPriceDiv('billTotal', '', $this->_component->cart->cartPrices['billTotal'], true);
        return array(
            'header' => vmText::_('COM_VIRTUEMART_CART_TOTAL'),
            'subtotalText' => vmText::_('COM_VIRTUEMART_ORDER_PRINT_PRODUCT_PRICES_TOTAL'),
            'subtotal' => $subTotal,
            'totalText' => vmText::_('COM_VIRTUEMART_CART_TOTAL'),
            'total' => $total,
        );
    }

    /**
     * Render payment buttons
     *
     * @param string $template Button template
     *
     * @return string
     */
    public function renderButtons($template) {
        $result = '';
        foreach ($this->_buttons as $button) {
            $btn = str_replace('[[url]]', $button['url'], $template);
            $btn = str_replace('[[content]]', $button['content'], $btn);
            $btn = str_replace('<a', '<a id="' . $button['id'] . '" ', $btn);
            $result .= $btn . ' ';
        }
        $result .= <<<SCRIPT
<script>
    jQuery('#register').on('click', function (e) {
        e.preventDefault();
        e.stopPropagation();        
        jQuery('button[name="register"]').click();
    });
    jQuery('#save').on('click', function (e) {
        e.preventDefault();
        e.stopPropagation();        
        jQuery('button[name="save"]').click();
    });
    jQuery('#cancel').on('click', function (e) {
        e.preventDefault();
        e.stopPropagation();        
        jQuery('button[name="cancel"]').click();
    });
</script>
SCRIPT;
        return $result;
    }
}
