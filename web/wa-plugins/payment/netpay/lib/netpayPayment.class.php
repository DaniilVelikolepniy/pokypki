<?php
/**
 * Plugin Name: Net Pay payment for Shop Script 7-8
 * Plugin URI: http://www.net2pay.ru
 * Description: Платёжная система Net Pay
 * Version: 1.5.7
 * Author: sch@net2pay.ru
 */

include_once(dirname(__FILE__) . '/NetpayHelper.php');

class netpayPayment extends waPayment implements waIPayment
{
    protected function initControls()
    {
        //nothing
    }

    public function allowedCurrency()
    {
        return array('RUB');
    }

    public function payment($payment_form_data, $order_data, $auto_submit = false)
    {
        $order = waOrder::factory($order_data);
        $order_id = $order->id;
        $amount = $order->total;
        $successUrl = $this->getAdapter()->getBackUrl(waAppPayment::URL_SUCCESS, array('order_id' => $order->id));
        $failUrl = $this->getAdapter()->getBackUrl(waAppPayment::URL_FAIL, array('order_id' => $order->id));

        $customer = new waContact($order->contact_id);
        list($customer_email) = $customer->get('email', 'value');


        // Product list
        $items = array();
        foreach ($order->items as $product) {
            $items[] = array(
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $product['quantity'],
                'sum' => $product['total'],
                'tax' => $this->tax_product_mode ? $this->tax_product : $product['tax_rate'],   // Forced VAT setting
                'tax_sum' => '',
                'payment_method' => $this->payment_method,
                'payment_object' => $this->payment_object,
            );
        }

        $shippings = array(array(
            'name' => empty($order->shipping_name)
                ? _w('Shipping')
                : _w('Shipping') . ': ' . $order->shipping_name,
            'price' => $order->shipping,
            'tax' => $this->tax_shipping_mode ? $this->tax_shipping : '',   // Forced VAT setting
            'payment_method' => $this->payment_method_shipping,
            'payment_object' => $this->payment_object_shipping,
        ));

        $host = 'http' . (isset($_SERVER['HTTPS']) ? 's' : '') . '://' . $_SERVER['HTTP_HOST'];
        $NetpayHelper = new netpayHelper(
            $this->test_mode, // is test mode
            $this->auth_sign, // auth signature
            $this->api_key, // api key
            $order_id, // Order ID
            $order->total, // Total sum for payment
            $this->use_hold, // is hold mode
            $host . '/wa-plugins/payment/netpay/paypage/index.html', // URL for paypage
            $host . '/payments.php/netpay/', // URL for notify
            !empty($this->inn), // is use cashbox
            $this->inn, // INN of company
            null, // tax for all product items
            $items, // products lines
            $shippings, // shippings
            $customer_email, // email of customer
            null, // phone of customer
            $successUrl,
            $failUrl
        );

        $view = wa()->getView();
        $om = new shopOrderModel();
        $om = $om->getOrder($order->id);
        $payscript = '';
        if ($this->sendto) {
            list($payscript, $mail_result) = $NetpayHelper->getScriptAndSendMail($this->sendto);
        }

        if (in_array($om['state_id'], $this->state_for_pay)
            || array_key_exists($om['state_id'], $this->state_for_pay)
        ) {
            return $NetpayHelper->getHtmlButton(null, true, false) . $payscript;
        } else {
            return $this->text_instead_button . $payscript;
        }
    }

    protected function callbackInit($request)
    {
        $this->app_id = 'shop';
        $model = new waModel();
        $s = $model->query("
        	SELECT `id` 
        	FROM `shop_plugin` 
        	WHERE plugin = 'netpay' AND type = 'payment'
        	");
        $this->merchant_id = $s->fetchField('id');
        $request['merchant_id'] = $this->merchant_id;
        return parent::callbackInit($request);
    }

    // url to use "/payments.php/netpay/"
    public function callbackHandler($request)
    {
        if ($this->test_mode) {
            $api_key = netpayHelper::TEST_APIKEY;
            $auth_sign = netpayHelper::TEST_AUTH;
        } else {
            $api_key = $this->api_key;
            $auth_sign = $this->auth_sign;
        }

        parse_str($_SERVER['QUERY_STRING'], $query_arr);
        $pay_data = $query_arr;
        $pay_data = array_map('urldecode', $pay_data);
        foreach ($query_arr as $k => $v) {
            if ($k == 'orderID') break;
            unset($pay_data[$k]);
        }
        $preToken = '';
        foreach ($pay_data as $k => $v) {
            if ($k !== 'token') $preToken .= $v . ';';
        }
        $token = md5($preToken . base64_encode(md5($api_key, true)) . ';');

        /* Check amount for paid */
        $om = new shopOrderModel();
        $om = $om->getOrder($pay_data['orderID']);
        if ((float)$om['total'] !== (float)$pay_data['amount']) {
            echo '<notification>
			<orderId>' . htmlentities($pay_data['orderID']) . '</orderId>
			<transactionType>' . htmlentities($pay_data['transactionType']) . '</transactionType>
			<status>1</status>
			<error></error>
	        </notification>';
            die();
        }
        /************************/


        if ($pay_data['auth'] == $auth_sign) {
            if ($token === urldecode($pay_data['token'])) {
                if (in_array($pay_data['error'], array('000', '00', '0'))) {
                    $error = '';
                    if ($pay_data['status'] === 'APPROVED') {
                        switch ($pay_data['transactionType']) {
                            case 'Capture':
                                $action = $this->action_sale;
                                break;
                            case 'Sale':
                            case 'Sale_WebMoney':
                            case 'Sale_YaMoney':
                            case 'Sale_Qiwi':
                                $action = $this->action_sale;
                                break;
                            case 'Cancel':
                                $action = $this->action_cancel;
                                break;
                            case 'Refund':
                            case 'Refund_WebMoney':
                            case 'Refund_YaMoney':
                            case 'Refund_Qiwi':
                                $action = $this->action_refund;
                                break;
                        }
                    } elseif (($pay_data['transactionType'] == 'Authorize')
                        && ($pay_data['status'] == 'WAITING')
                    ) {
                        $action = $this->action_authorize;
                    } else {
                        $error .= '| unknown error | ';
                    }

                    if (empty($error)
                        && (class_exists('shopWorkflow'))
                        && (class_exists('shopOrderModel'))
                    ) {
                        $o_id = $pay_data['orderID'];
                        if ($this->test_mode) {
                            $o_id = str_replace('-test-' . $_SERVER['HTTP_HOST'], '', $pay_data['orderID']);
                        }

                        $this->order_id = $o_id;
                        $om = new shopOrderModel();
                        $om = $om->getOrder($this->order_id);
                        $this->workflow = new shopWorkflow();

                        $order_state = $this->workflow->getStateById($om['state_id']);
                        $order_actions = $order_state->getActions(NULL, TRUE);

                        if (!isset($order_actions[$action])) {
                            $status_name = $order_state->getName();
                            $error .= "Order ID: {$this->order_id}. Action '$action' is not available for order status '$status_name'";
                        }
                        $order_action = $this->workflow->getActionById($action);

                        if (!$order_action) {
                            $error .= "Order ID: {$this->order_id}. Failed to get '$action'.";
                        }

                        $action_result = $order_action->run($this->order_id); //return array|NULL
                        if (is_null($action_result)) {
                            $error .= "Order ID: {$this->order_id}. Failed to make '$action'.";
                        }
                        $pay_data['status'] = '1';
                    }
                    if (!empty($error)) {
                        $pay_data['error'] = $error;
                    }
                } elseif ($pay_data['status'] === 'DECLINED') {
                    $pay_data['status'] = '1';
                } else {
                    $pay_data['status'] = '0';
                }
            } else {
                $pay_data['status'] = '0';
                $pay_data['error'] = 'Error: token does not match';
            }
        } else {
            $pay_data['status'] = 0;
            $pay_data['error'] = 'Wrong auth value';
        }

        echo '<notification>
			<orderId>' . htmlentities($pay_data['orderID']) . '</orderId>
			<transactionType>' . htmlentities($pay_data['transactionType']) . '</transactionType>
			<status>' . htmlentities($pay_data['status']) . '</status>
			<error>' . htmlentities($pay_data['error']) . '</error>
	        </notification>';
        die();
    }

    // Preload states for Plugin settings
    public static function getSettingOptionsState()
    {
        if (class_exists('shopWorkflow')) {
            $workflow = new shopWorkflow();
            $stateList = $workflow->getAvailableStates();
            foreach (array_keys($stateList) as $state_id) {
                $temparr['title'] = $stateList[$state_id]['name'];
                $temparr['value'] = $state_id;
                $stategroup[] = $temparr;
            }
            return $stategroup;
        }
        return array();
    }

    // Preload actions for Plugin settings
    public static function getSettingOptionsActions()
    {
        if (class_exists('shopWorkflow')) {
            $workflow = new shopWorkflow();
            $actions = $workflow->getAllActions();
            $arr = array();
            foreach ($actions as $action) {
                $arr[] = array(
                    'title' => $action->getName(),
                    'value' => $action->getId()
                );
            }
            return $arr;
        }
        return array();
    }


    public static function getArray($arr_data)
    {
        foreach ($arr_data as $key => $value) {
            $arr_item [] =
                array(
                    'value' => $key,
                    'title' => $value
                );
        }
        return $arr_item;
    }

    public static function getSettingOptionsTaxShipping()
    {
        $arr_data = array(
            'none' => 'без НДС',
            'vat0' => 'НДС 0%',
            'vat10' => 'НДС 10%',
            'vat20' => 'НДС 20%',
            'vat110' => 'НДС 10/110',
            'vat120' => 'НДС 20/120',
        );
        return self::getArray($arr_data);
    }

    public static function getSettingOptionsCashRegisterPaymentMethods()
    {
        $arr_data = array(
            'full_prepayment' => 'Предоплата 100%',
            'prepayment' => 'Предоплата',
            'advance' => 'Аванс',
            'full_payment' => 'Полный расчет',
            'partial_payment' => 'Частичный расчет и кредит',
            'credit' => 'Передача в кредит',
            'credit_payment' => 'Оплата кредита',
        );
        return self::getArray($arr_data);
    }

    public static function getSettingOptionsCashRegisterPaymentObjects()
    {
        $arr_data = array(
            'commodity' => 'Товар',
            'excise' => 'Подакцизный товар',
            'job' => 'Работа',
            'service' => 'Услуга',
            'gambling_bet' => 'Ставка азартной игры',
            'gambling_prize' => 'Выигрыш азартной игры',
            'lottery' => 'Лотерейный билет',
            'lottery_prize' => 'Выигрыш лотереи',
            'intellectual_activity' => 'Предоставление результатов интеллектуальной деятельности',
            'payment' => 'Платеж',
            'agent_commission' => 'Агентское вознаграждение',
            'composite' => 'Составной предмет расчета',
            'another' => 'Иной предмет расчета',
            'property_right' => 'Имущественное право',
            'non-operating_gain' => 'Внереализационный доход',
            'insurance_premium' => 'Страховые взносы',
            'sales_tax' => 'Торговый сбор',
            'resort_fee' => 'Курортный сбор'
        );
        return self::getArray($arr_data);
    }

}