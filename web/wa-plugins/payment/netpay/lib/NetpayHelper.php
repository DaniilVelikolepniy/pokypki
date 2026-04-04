<?php
require_once(dirname(__FILE__) . '/netpayAtol.class.php');

/**
 * NetPay Helper for online payment
 * @author km@net2pay.ru
 * v1.1
 *
 * Example of use:
 *
 * $NetpayHelper = new netpayHelper(
 * true, // is test mode
 * '98765', // auth signature
 * 'asdasdf55dd', // api key
 * 'TS000472', // Order ID
 * '452.70', // Total sum for payment
 * false, // is hold mode
 * $_SERVER['HTTP_HOST'].'/netpay/index.html', // URL for paypage
 * $_SERVER['HTTP_HOST'].'/drivers/gate_netpay.php', // URL for notify
 * true, // is use cashbox
 * '123456789012', // INN of company
 * '18%', // tax for all product items
 * array( // products lines
 * array('name'=>'Red coat 3XL','price'=>3200.00,'quantity'=>1,'sum'=>3200.00),
 * array('name'=>'Blue jeans XS','price'=>2500.00,'quantity'=>2,'sum'=>5000.00),
 * ),
 * array( // shippings line(s)
 * array('name'=>'Pochta Rossii','price'=>400)
 * ),
 * 'customer@test.test', // email of customer
 * '+79001231212', // phone of customer
 * $_SERVER['HTTP_HOST'].'/success.html', //success_url
 * $_SERVER['HTTP_HOST'].'/fail.html' //fail_url
 * );
 * echo $NetpayHelper->getHtmlButton(false, true);
 */
class netpayHelper
{

    const TEST_AUTH = 1;
    const TEST_APIKEY = 'js4cucpn4kkc6jl1p95np054g2';
    const TEST_INN = '7717586110';
    const TEST_HOST = 'test2.atol.ru';

    private $is_test, $auth, $apikey, $order_id, $amount, $use_hold,
        $paypage_url, $notify_url,
        $use_cashbox, $inn, $tax,
        $items = array(), $shippings = array(),
        $email, $phone, $successUrl, $failUrl,
        $currency, $expire_days, $description, $tax_shipping,
        $host, $host_url, $host_utf;
    private $params, $translate,
        $errors = array(),
        $payserver_url, $params_crypted_str,
        $pay_url, $pay_script;
    private $currencies = array('RUB', 'USD', 'EUR');

    /**
     * Create object for all actions with paysystem
     *
     * @param bool $is_test Test mode or Work mode
     * @param int $auth Auth signature value
     * @param string $apikey Api key value
     * @param string $order_id order ID
     * @param float $amount total sum of payment
     * @param bool $use_hold is using hold mode
     * @param string $paypage_url URL of paypage in the shop
     * @param string $notify_url URL of notification handler in the shop
     * @param bool $use_cashbox is using online cashbox through Net Pay partners
     * @param int $inn INN number (10 or 12 digits), need if use_cashbox=true
     * @param string $tax tax rate with digital procents, need if use_cashbox=true
     * @param array $items array of bill lines, need if use_cashbox=true
     * @param array $shippings array of bill shippings, need if use_cashbox=true
     * @param string $email email of customer
     * @param string $phone phone of customer
     * @param string $phone phone of customer
     * @param string $successUrl URL of page after success payment
     * @param string $failUrl URL of page after fail payment
     * @param string $currency currency of payment
     * @param int $expire_days count of days past to button/link not work
     * @param string $description description of payment
     * @param string $tax_shipping tax rate for shipping with digital procents, need if use_cashbox=true
     */
    function __construct(
        $is_test, $auth, $apikey, $order_id, $amount, $use_hold = false,
        $paypage_url = '', $notify_url = '',
        $use_cashbox = false, $inn = '', $tax = 'none',
        $items = array(), $shippings = array(),
        $email = '', $phone = '', $successUrl = '', $failUrl = '',
        $currency = 'RUB', $expire_days = 99, $description = '', $tax_shipping = 'none'
    )
    {
        // lang & encode
        $lng_file = dirname(__FILE__) . '/netpayHelperLng.php';
        if (file_exists($lng_file)) $this->translate = include($lng_file);

        $this->host = $_SERVER['HTTP_HOST'];
        $this->host_utf = $this->_('domain')
            ? $this->_('domain')
            : (function_exists('idn_to_utf8')
                ? idn_to_utf8($this->host)
                : $this->host);
        $this->host_url = 'http' . (isset($_SERVER['HTTPS']) ? 's' : '') . '://' . $this->host;
        $this->is_test = $is_test;
        $this->auth = $is_test ? self::TEST_AUTH : $auth;
        $this->apikey = $is_test ? self::TEST_APIKEY : $apikey;
        $this->order_id = $order_id;
        if ($is_test) {
            $this->order_id .= '-test-' . $this->host;
        }
        $this->amount = $amount;
        $this->use_hold = $use_hold;
        $this->paypage_url = $paypage_url ? $paypage_url : $this->host_url . '/netpay/index.html';
        $this->notify_url = $notify_url;
        $this->use_cashbox = $use_cashbox;
        if (!$is_test
            && (!preg_match('/^[0-9]{10}|[0-9]{12}$/', $inn)
                || !count($items))
        ) {
            $this->use_cashbox = false;
            $this->errors[] = '201: Cashbox can not using - empty params.';
        }
        $this->inn = $is_test ? self::TEST_INN : $inn;
        $this->tax = $tax;
        $this->items = $items;
        $this->shippings = $shippings;
        $this->email = $email;
        $this->phone = $phone;
        $this->successUrl = $successUrl ? $successUrl : $this->host_url . '/';
        $this->failUrl = $failUrl ? $failUrl : $this->host_url . '/';
        $this->currency = in_array($currency, $this->currencies) ? $currency : 'RUB';
        $this->expire_days = $expire_days;
        $this->description = $description;
        $this->tax_shipping = $tax_shipping;

        $this->prepare();
        $this->make();
    }

    /**
     * Translate to encoding of any language
     *
     * @param string $str - id of string
     * @return string - translated string
     */
    private function _($str)
    {
        return isset($this->translate[$str]) ? $this->translate[$str] : "<$str>";
    }

    /**
     * Prepare payment params
     */
    private function prepare()
    {
        $this->params = array(
            'amount' => $this->amount,
            'orderID' => $this->order_id,
            'currency' => $this->currency,
            'successUrl' => $this->successUrl,
            'failUrl' => $this->failUrl,
            'email' => $this->email,
            'phone' => $this->phone,
        );
        if ($this->use_hold) {
            $this->params['isHold'] = 'true';
        }
        if ($this->is_test && $this->notify_url) {
            $this->params['param1'] = 'callback';
            $this->params['value1'] = $this->notify_url;
        }


        // Cashbox
        if ($this->use_cashbox) {
            $NetpayAtol = new netpayAtol(
                $this->inn, $this->email, $this->amount, '', $this->phone, $this->is_test
            );
            foreach ($this->items as $product) {
                $NetpayAtol->addItem(
                    $product['name'],
                    $product['price'],
                    $product['quantity'],
                    $product['sum'],
                    isset($product['tax']) ? $product['tax'] : $this->tax,
                    isset($product['tax_sum']) ? $product['tax_sum'] : null,
                    $product['payment_method'],
                    $product['payment_object']
                );
            }
            foreach ($this->shippings as $shipping) {
                $NetpayAtol->addShipping(
                    $shipping['name'],
                    $shipping['price'],
                    (isset($shipping['tax']) ? $shipping['tax'] : null),
                    (isset($shipping['tax_sum']) ? $shipping['tax_sum'] : null),
                    $shipping['payment_method'],
                    $shipping['payment_object']
                );
            }
            $this->params['cashbox_data'] = $NetpayAtol->getJSON();
            $this->errors = array_merge($this->errors, $NetpayAtol->getErrors());
        }
    }

    /**
     * Encrypt payment params and make variables
     */
    private function make()
    {
        $this->payserver_url = 'https://' . ($this->is_test ? 'demo' : 'my') . '.net2pay.ru/billingService/paypage/';
        $this->expire = date("Y-m-dVH:i:s", strtotime('+' . (int)$this->expire_days . ' day'));
        $md5_api_key = self::benc(md5($this->apikey, true));
        $crypto_key = substr(self::benc(md5($md5_api_key . $this->expire, true)), 0, 16);
        $params_crypted = array();
        foreach ($this->params as $k => $v) {
            $params_crypted[] = $this->encrypt($k . '=' . $v, $crypto_key);
        }
        $this->params_crypted_str = implode('&', $params_crypted);
    }

    /**
     * Return HTML-text of button for payment
     *
     * @param string $title - title on button
     * @param bool $new_tab - open payment page in the new window
     * @param bool $auto_submit - auto submit button and go to payment page
     * @return string - HTML-text of button
     */
    function getHtmlButton($title = false, $new_tab = false, $auto_submit = false)
    {
        return '<form action="' . $this->payserver_url . '" method="POST" id="netpaypaymentform"'
            . ($new_tab ? ' target=_blank' : '') . '>'
            . '<input type="hidden" name="data" value="' . urlencode($this->params_crypted_str) . '">'
            . '<input type="hidden" name="auth" value="' . $this->auth . '">'
            . '<input type="hidden" name="expire" value="' . urlencode($this->expire) . '">'
            . '<input type="submit" value="' . ($title ? $title : $this->_('submit_title')) . '">'
            . '</form>';
//            . ($auto_submit ? '<script>document.getElementById("netpaypaymentform").submit();</script>' : '');
    }

    /**
     * Return URL for payment and attached Java Script to insert in HTML
     *
     * @return array - values like list($url_string, $script_string)
     */
    function getUrlAndScript()
    {
        // make URL
        $url = $this->paypage_url
            . "?auth=" . $this->auth
            . "&expire=" . urlencode($this->expire)
            . ($this->is_test ? '&demo=1' : '');
        if ((strlen($url . $this->params_crypted_str)) < 1000) {
            $this->pay_url = str_replace(
                "%", "%25",
                $url . "&data=" . urlencode($this->params_crypted_str)
            );
            return array($this->pay_url, ''); // empty script string
        }
        $uuid = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
        $url .= "&load=" . $uuid . "&loadlink=netpay";
        $this->pay_url = str_replace("%", "%25", $url);

        // make connect to Save short url's data
        $https = preg_match('/^https/', $this->paypage_url) ? 's' : '';
        for ($i = 0; $i < 3; $i++) {
            $this->pay_script = file_get_contents('http' . $https . '://plugins.net2pay.ru/debug/short/url.php');
            if ($this->pay_script !== false) break;
        }

        for ($i = 0; $i < 3; $i++) {
            $this->pay_script = file_get_contents($this->pay_script . $uuid, false, stream_context_create(
                array('http' => array(
                    'ignore_errors' => true,
                    'method' => 'POST',
                    'header' => array(
                        'Content-type: application/x-www-form-urlencoded',
                        'auth: ' . ($this->is_test ? '0' : $this->auth),
                        'uuid: ' . $uuid,
                        'hash: ' . md5(md5('modkey' . $this->auth . $this->apikey)
                            . urlencode(urlencode($this->params_crypted_str))),
                    ),
                    'content' => urlencode(urlencode($this->params_crypted_str)),
                ))));
            if ($this->pay_script == 'done') break;
        }

        return array($this->pay_url, $this->pay_script);
    }

    /**
     * Return html-body of email with payment link and attached Java Script to insert in HTML
     *
     * @return array - values like list($body_string, $script_string)
     */
    function getMailBodyAndScript()
    {
        if (empty($this->pay_url)) $this->getUrlAndScript();
        return array(
            self::bdec('PGh0bWwgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzE5OTkveGh0bWwiPjxoZWFkPjxtZXRhIGh0dHAtZXF1aXY9IkNvbnRlbnQtVHlwZSIgY29udGVudD0idGV4dC9odG1sOyBjaGFyc2V0PQ==')
            . $this->_('encode')
            . self::bdec('Ij48bWV0YSBuYW1lPSJ2aWV3cG9ydCIgY29udGVudD0id2lkdGg9ZGV2aWNlLXdpZHRoOyBpbml0aWFsLXNjYWxlPTEuMDsgbWF4aW11bS1zY2FsZT0xLjA7Ij48c3R5bGUgdHlwZT0idGV4dC9jc3MiPi5SZWFkTXNnQm9keXt3aWR0aDoxMDAlO2JhY2tncm91bmQtY29sb3I6I2Y1ZjVmNX0uRXh0ZXJuYWxDbGFzc3t3aWR0aDoxMDAlfWJvZHl7d2lkdGg6MTAwJTtiYWNrZ3JvdW5kLWNvbG9yOiNlM2UzZTM7bWFyZ2luOjA7cGFkZGluZzowOy13ZWJraXQtZm9udC1zbW9vdGhpbmc6YW50aWFsaWFzZWR9Kntmb250LWZhbWlseTpWZXJkYW5hLHNhbnMtc2VyaWZ9dGFibGV7Ym9yZGVyLWNvbGxhcHNlOmNvbGxhcHNlfSNvdXRsb29rIGF7cGFkZGluZzowfWJvZHl7d2lkdGg6MTAwJSAhaW1wb3J0YW50Oy13ZWJraXQtdGV4dC1zaXplLWFkanVzdDoxMDAlOy1tcy10ZXh0LXNpemUtYWRqdXN0OjEwMCU7bWFyZ2luOjA7cGFkZGluZzowfS5FeHRlcm5hbENsYXNze3dpZHRoOjEwMCV9LkV4dGVybmFsQ2xhc3MsIC5FeHRlcm5hbENsYXNzIHAsIC5FeHRlcm5hbENsYXNzIHNwYW4sIC5FeHRlcm5hbENsYXNzIGZvbnQsIC5FeHRlcm5hbENsYXNzIHRkLCAuRXh0ZXJuYWxDbGFzcyBkaXZ7bGluZS1oZWlnaHQ6MTAwJX0jYmFja2dyb3VuZFRhYmxle21hcmdpbjowO3BhZGRpbmc6MDt3aWR0aDoxMDAlICFpbXBvcnRhbnQ7bGluZS1oZWlnaHQ6MTAwJSAhaW1wb3J0YW50fWltZ3tvdXRsaW5lOm5vbmU7dGV4dC1kZWNvcmF0aW9uOm5vbmU7LW1zLWludGVycG9sYXRpb24tbW9kZTpiaWN1YmljfWEgaW1ne2JvcmRlcjpub25lfS5pbWFnZV9maXh7ZGlzcGxheTpibG9ja31we21hcmdpbjoxZW0gMH10YWJsZSB0ZHtib3JkZXItY29sbGFwc2U6Y29sbGFwc2V9dGFibGV7Ym9yZGVyLWNvbGxhcHNlOmNvbGxhcHNlO21zby10YWJsZS1sc3BhY2U6MHB0O21zby10YWJsZS1yc3BhY2U6MHB0fWF7Y29sb3I6IzQwNDA0MTtmb250LXdlaWdodDpub3JtYWw7dGV4dC1kZWNvcmF0aW9uOm5vbmV9YTpob3Zlcnt0ZXh0LWRlY29yYXRpb246bm9uZSAhaW1wb3J0YW50fTwvc3R5bGU+PC9oZWFkPjxib2R5IGxlZnRtYXJnaW49IjAiIHRvcG1hcmdpbj0iMCIgbWFyZ2lud2lkdGg9IjAiIG1hcmdpbmhlaWdodD0iMCIgeWFob289ImZpeCIgYmdjb2xvcj0iI2ZmZmZmZiI+PGRpdiBpZD0ibWFpbHN1YiI+PHNwYW4gY2xhc3M9ImNhcHRpb24iIHN0eWxlPSJkaXNwbGF5OiBub25lIWltcG9ydGFudDsgZm9udC1zaXplOiAwOyBjb2xvcjojZTNlM2UzIj4=')
            . $this->_('order_pay_title')
            . self::bdec('PC9zcGFuPjxkaXYgc3R5bGU9ImZvbnQtZmFtaWx5OiBWZXJkYW5hLEFyaWFsLHNhbnMtc2VyaWYgIWltcG9ydGFudDsgYmFja2dyb3VuZDogI2UzZTNlMzsgbWFyZ2luOiAwIGF1dG87Ij48YnI+PGJyPjx0YWJsZSB3aWR0aD0iMTAwJSIgY2VsbHNwYWNpbmc9IjAiIGNlbGxwYWRkaW5nPSIwIiBib3JkZXI9IjAiIGFsaWduPSJjZW50ZXIiIHN0eWxlPSJtYXJnaW46IDAgYXV0bzsgcGFkZGluZzogMDsiPjx0Ym9keT48dHI+PHRkIHN0eWxlPSJwYWRkaW5nOiAwOyBtYXJnaW46IDA7Ij4mbmJzcDs8L3RkPjx0ZCBzdHlsZT0icGFkZGluZzogMTBweCAwIDA7IG1hcmdpbjogMDsgYm9yZGVyLXJhZGl1czogMTBweDsiIHdpZHRoPSI3MDAiIGJnY29sb3I9IiNmZmZmZmYiPjx0YWJsZSB3aWR0aD0iMTAwJSIgY2VsbHNwYWNpbmc9IjAiIGNlbGxwYWRkaW5nPSIwIiBib3JkZXI9IjAiIGFsaWduPSJjZW50ZXIiIHN0eWxlPSJtYXJnaW46IDA7IHBhZGRpbmc6IDA7Ij48dGJvZHk+PHRyPjx0ZCBzdHlsZT0icGFkZGluZzogMDsgbWFyZ2luOiAwOyI+Jm5ic3A7PC90ZD48dGQgc3R5bGU9InBhZGRpbmc6IDA7IG1hcmdpbjogMDsiIHdpZHRoPSI1MDAiPjx0YWJsZSB3aWR0aD0iMTAwJSIgY2VsbHNwYWNpbmc9IjAiIGNlbGxwYWRkaW5nPSIwIiBib3JkZXI9IjAiIGFsaWduPSJjZW50ZXIiIHN0eWxlPSJtYXJnaW46IDAgYXV0bzsgcGFkZGluZzogMDsiPjx0Ym9keT48dHI+PHRkIGhlaWdodD0iMTAwIiBhbGlnbj0iY2VudGVyIiBzdHlsZT0icGFkZGluZzogMDsgbWFyZ2luOiAwOyI+IDxpbWcgd2lkdGg9IjIyNSIgaGVpZ2h0PSI2MCIgc3JjPSJodHRwczovL25ldDJwYXkucnUvaW1nL2VtYWlsaW1ncy9sb2dvLTJ4LnBuZyIgYWx0PSJOZXQgUGF5IiBzdHlsZT0iYm9yZGVyOiAwOyBvdXRsaW5lOiBub25lOyAtbXMtaW50ZXJwb2xhdGlvbi1tb2RlOiBiaWN1YmljOyB3aWR0aDogMjI1cHg7IGhlaWdodDogNjBweDsiPjwvdGQ+PC90cj48dHI+PHRkIGlkPSJjb2xvcmVkLWNhcHRpb24iIGFsaWduPSJjZW50ZXIiIGhlaWdodD0iNDkiIHN0eWxlPSJiYWNrZ3JvdW5kOiAjMjc5QjI3IHVybChodHRwczovL25ldDJwYXkucnUvaW1nL2VtYWlsaW1ncy9ncmVlbi1iYXItMi5wbmcpIG5vLXJlcGVhdCBjZW50ZXIgY2VudGVyOyBoZWlnaHQ6IDQ4cHg7IHBhZGRpbmc6IDAgMTBweDsiPiA8c3BhbiBjbGFzcz0iY2FwdGlvbiIgc3R5bGU9ImNvbG9yOiAjZmZmZmZmOyBmb250OiBib2xkIDIwcHgvMTdweCBWZXJkYW5hLEFyaWFsLHNhbnMtc2VyaWY7Ij4=')
            . $this->_('order_pay_title')
            . self::bdec('PC9zcGFuPjwvdGQ+PC90cj48dHI+PHRkIGJnY29sb3I9IiNmZmZmZmYiIHN0eWxlPSJwYWRkaW5nOiAwOyBtYXJnaW46IDA7Ij4mbmJzcDs8L3RkPjwvdHI+PC90Ym9keT48L3RhYmxlPjwvdGQ+PHRkIHN0eWxlPSJwYWRkaW5nOiAwOyBtYXJnaW46IDA7Ij4mbmJzcDs8L3RkPjwvdHI+PC90Ym9keT48L3RhYmxlPjx0YWJsZSB3aWR0aD0iMTAwJSIgY2VsbHNwYWNpbmc9IjAiIGNlbGxwYWRkaW5nPSIwIiBib3JkZXI9IjAiIHN0eWxlPSJwYWRkaW5nOiAwOyBtYXJnaW46IDA7IGJhY2tncm91bmQtY29sb3I6ICNmZmZmZmY7IGJhY2tncm91bmQtaW1hZ2U6IHVybChodHRwczovL25ldDJwYXkucnUvaW1nL2VtYWlsaW1ncy9lbnZlbG9wZS5qcGcpOyBiYWNrZ3JvdW5kLXJlcGVhdDogbm8tcmVwZWF0OyBiYWNrZ3JvdW5kLXBvc2l0aW9uOiBjZW50ZXIgdG9wOyI+PHRib2R5Pjx0cj48dGQgc3R5bGU9InBhZGRpbmc6IDMwcHggMjBweCAwOyBtYXJnaW46IDA7Ij48dGFibGUgd2lkdGg9IjEwMCUiIGNlbGxzcGFjaW5nPSIwIiBjZWxscGFkZGluZz0iMCIgYm9yZGVyPSIwIiBhbGlnbj0iY2VudGVyIiBzdHlsZT0ibWFyZ2luOiAwIGF1dG87IHBhZGRpbmc6IDA7Ij48dGJvZHk+PHRyPjx0ZCBzdHlsZT0icGFkZGluZzogMDsgbWFyZ2luOiAwOyI+Jm5ic3A7PC90ZD48dGQgc3R5bGU9InBhZGRpbmc6IDA7IG1hcmdpbjogMDsiIHdpZHRoPSI0NjAiPjx0YWJsZSB3aWR0aD0iMTAwJSIgY2VsbHNwYWNpbmc9IjAiIGNlbGxwYWRkaW5nPSIwIiBib3JkZXI9IjAiIGFsaWduPSJjZW50ZXIiIHN0eWxlPSJtYXJnaW46IDA7Ij48dGJvZHk+PHRyPjx0ZCBpZD0idGV4dC1jb250ZW50IiBzdHlsZT0iY29sb3I6ICMwMDAwMDA7IGZvbnQ6IDEycHgvMThweCBWZXJkYW5hLEFyaWFsLHNhbnMtc2VyaWY7IHBhZGRpbmc6IDAgMCAyMHB4OyBtYXJnaW46IDA7Ij4=')
            . $this->_('hello_text')
            . self::bdec('IDx3YnI+PGI+')
            . $this->host_utf
            . self::bdec('PC9iPjx3YnI+IA==')
            . $this->_('on_sum')
            . self::bdec('IDxub2JyPjxiPiA=')
            . $this->amount . ' ' . $this->_('currency')
            . self::bdec('IDwvYj48L25vYnI+PGJyPjxicj48bm9icj4=')
            . $this->_('order_id')
            . self::bdec('OiA8Yj4=')
            . $this->order_id
            . self::bdec('PC9iPjwvbm9icj48YnI+PGJyPg==')
            . $this->_('what_to_do')
            . self::bdec('IDx3YnI+IDxicj48YnI+PHAgYWxpZ249ImNlbnRlciI+IDxhIGhyZWY9Ig==')
            . $this->pay_url
            . self::bdec('IiBzdHlsZT0idGV4dC1kZWNvcmF0aW9uOm5vbmU7Ij48c3BhbiBzdHlsZT0iYm9yZGVyLXJhZGl1czogNXB4OyBiYWNrZ3JvdW5kOiAjNWNiODVjOyBtYXJnaW46NXB4OyBwYWRkaW5nOiAxMHB4OyBoZWlnaHQ6IDMwcHg7Zm9udDogYm9sZCAyMHB4LzIwcHggVmVyZGFuYSxBcmlhbCxzYW5zLXNlcmlmOyBjb2xvcjp3aGl0ZTsiPg==')
            . $this->_('pay_button')
            . self::bdec('PC9zcGFuPjwvYT48L3A+PC90ZD48L3RyPjx0cj48dGQgaWQ9InBheW1lbnQtaGVhZGVyIiBzdHlsZT0iY29sb3I6ICMwMDAwMDA7IGZvbnQ6IGJvbGQgMTJweC8yMnB4IFZlcmRhbmEsQXJpYWwsc2Fucy1zZXJpZjsgcGFkZGluZzogMCAwIDVweDsgbWFyZ2luOiAwOyI+PC90ZD48L3RyPjx0cj48dGQgaWQ9InBheW1lbnQtZGV0YWlscyIgc3R5bGU9ImNvbG9yOiAjMDAwMDAwOyBmb250OiAxMnB4LzIycHggVmVyZGFuYSxBcmlhbCxzYW5zLXNlcmlmOyBwYWRkaW5nOiAwOyBtYXJnaW46IDA7Ij48L3RkPjwvdHI+PHRyPjx0ZCBzdHlsZT0icGFkZGluZzogMDsgbWFyZ2luOiAwOyI+PGRpdiBzdHlsZT0iYm9yZGVyLWJvdHRvbTogMXB4IGRhc2hlZCAjY2NjY2NjOyBkaXNwbGF5OiBibG9jazsgcGFkZGluZzogMDsgbWFyZ2luOiAwOyI+ICZuYnNwOzwvZGl2PjwvdGQ+PC90cj48L3Rib2R5PjwvdGFibGU+PC90ZD48dGQgc3R5bGU9InBhZGRpbmc6IDA7IG1hcmdpbjogMDsiPiZuYnNwOzwvdGQ+PC90cj48L3Rib2R5PjwvdGFibGU+PC90ZD48L3RyPjwvdGJvZHk+PC90YWJsZT48dGFibGUgd2lkdGg9IjEwMCUiIGNlbGxzcGFjaW5nPSIwIiBjZWxscGFkZGluZz0iMCIgYm9yZGVyPSIwIiBzdHlsZT0icGFkZGluZzogMDsgbWFyZ2luOiAwOyBiYWNrZ3JvdW5kLWNvbG9yOiAjZmZmZmZmOyBiYWNrZ3JvdW5kLWltYWdlOiB1cmwoaHR0cHM6Ly9uZXQycGF5LnJ1L2ltZy9lbWFpbGltZ3MvZW52ZWxvcGUuanBnKTsgYmFja2dyb3VuZC1yZXBlYXQ6IG5vLXJlcGVhdDsgYmFja2dyb3VuZC1wb3NpdGlvbjogY2VudGVyIGJvdHRvbTsiPjx0Ym9keT48dHI+PHRkIGlkPSJmb290ZXItbWVyY2giIGFsaWduPSJjZW50ZXIiIHN0eWxlPSJwYWRkaW5nOiAyMHB4IDA7IG1hcmdpbjogMDsiPiA8c3BhbiBzdHlsZT0iY29sb3I6ICMwMDA7IGZvbnQ6IDEycHgvMThweCBWZXJkYW5hLEFyaWFsLHNhbnMtc2VyaWY7IGRpc3BsYXk6IGJsb2NrOyI+IA==')
            . $this->_('about')
            . self::bdec('PGJyPiA8L3NwYW4+PC90ZD48L3RyPjx0cj48dGQgYWxpZ249ImNlbnRlciIgc3R5bGU9InBhZGRpbmc6IDYwcHggMDsgbWFyZ2luOiAwOyI+IDxzcGFuIHN0eWxlPSJjb2xvcjogIzAwMDAwMDsgZm9udDogMTJweC8xOHB4IFZlcmRhbmEsQXJpYWwsc2Fucy1zZXJpZjsiPiA8c3BhbiBpZD0iZm9vdGVyX2xpbmUxIj4=')
            . $this->_('we_24')
            . self::bdec('PC9zcGFuPiA8YnI+IDxzcGFuIGlkPSJmb290ZXJfbGluZTIiPg==')
            . $this->_('answer_questions')
            . self::bdec('Ojwvc3Bhbj48YnI+IDxzcGFuIGlkPSJwaG9uZSI+')
            . $this->_('phone')
            . self::bdec('Ojwvc3Bhbj48YSB0YXJnZXQ9Il9ibGFuayIgc3R5bGU9ImNvbG9yOiAjMDAwMDAwOyB0ZXh0LWRlY29yYXRpb246IG5vbmU7IiBocmVmPSJjYWxsdG86OCg4MDApMjAwNjM2MiI+OCAoODAwKSAyMDAgNjMgNjI8L2E+PGJyPiBFLW1haWw6IDxhIHRhcmdldD0iX2JsYW5rIiBzdHlsZT0iY29sb3I6ICMwMDU0Yzk7IHRleHQtZGVjb3JhdGlvbjogdW5kZXJsaW5lOyIgaHJlZj0ibWFpbHRvOnN1cHBvcnRAbmV0MnBheS5ydSI+c3VwcG9ydEBuZXQycGF5LnJ1PC9hPiA8L3NwYW4+PC90ZD48L3RyPjwvdGJvZHk+PC90YWJsZT48dGFibGUgd2lkdGg9IjEwMCUiIGNlbGxzcGFjaW5nPSIwIiBjZWxscGFkZGluZz0iMCIgYm9yZGVyPSIwIiBzdHlsZT0iYmFja2dyb3VuZC1jb2xvcjogIzQ4NGY1OTsgbWFyZ2luOiAxMHB4IDAgMDsgcGFkZGluZzogMDsgYm9yZGVyLXJhZGl1czogMCAwIDEwcHggMTBweDsiPjx0Ym9keT48dHI+PHRkIHN0eWxlPSJwYWRkaW5nOiAxNXB4IDIwcHg7IG1hcmdpbjogMDsiPiA8IS0tW2lmIGd0ZSBtc28gOV0+PHRhYmxlIGJvcmRlcj0iMCIgY2VsbHBhZGRpbmc9IjAiIGNlbGxzcGFjaW5nPSIwIiB3aWR0aD0iMTAwJSI+PHRyPjx0ZCB3aWR0aD0iNTAlIj4gPCFbZW5kaWZdLS0+IDxzcGFuIHN0eWxlPSJmbG9hdDogbGVmdDsgY29sb3I6ICNmZmZmZmY7IGZvbnQ6IGJvbGQgMTJweC8xNHB4IFZlcmRhbmEsQXJpYWwsc2Fucy1zZXJpZjsgZGlzcGxheTogYmxvY2s7Ij4gwqkgMjAxOCBOZXQgUGF5LiA8YnI+QWxsIHJpZ2h0cyByZXNlcnZlZC4gPC9zcGFuPiA8IS0tW2lmIGd0ZSBtc28gOV0+PC90ZD48dGQgd2lkdGg9IjUwJSIgYWxpZ249InJpZ2h0Ij4gPCFbZW5kaWZdLS0+IDxzcGFuIHN0eWxlPSJkaXNwbGF5OiBibG9jazsgZmxvYXQ6IHJpZ2h0OyI+IDxhIHN0eWxlPSJ0ZXh0LWRlY29yYXRpb246IG5vbmU7IGNvbG9yOiAjZmZmZmZmOyIgdGFyZ2V0PSJfYmxhbmsiIGhyZWY9Imh0dHBzOi8vdmsuY29tL25ldHBheSI+IDxpbWcgYWx0PSJWSyIgc3JjPSJodHRwczovL25ldDJwYXkucnUvaW1nL2VtYWlsaW1ncy9vdXRsaW5lLWxpZ2h0LXZrLTQ4LnBuZyIgc3R5bGU9ImJvcmRlcjogMDsgb3V0bGluZTogbm9uZTsgdGV4dC1kZWNvcmF0aW9uOiBub25lOyAtbXMtaW50ZXJwb2xhdGlvbi1tb2RlOiBiaWN1YmljOyB3aWR0aDogMjRweDsgaGVpZ2h0OiAyNHB4OyIgaGVpZ2h0PSIyNCIgd2lkdGg9IjI0Ij4gPC9hPiA8YSBzdHlsZT0idGV4dC1kZWNvcmF0aW9uOiBub25lOyBjb2xvcjogI2ZmZmZmZjsiIHRhcmdldD0iX2JsYW5rIiBocmVmPSJodHRwczovL3R3aXR0ZXIuY29tL25ldF9wYXkiPiA8aW1nIGFsdD0iVHdpdHRlciIgc3JjPSJodHRwczovL25ldDJwYXkucnUvaW1nL2VtYWlsaW1ncy9vdXRsaW5lLWxpZ2h0LXR3aXR0ZXItNDgucG5nIiBzdHlsZT0iYm9yZGVyOiAwOyBvdXRsaW5lOiBub25lOyB0ZXh0LWRlY29yYXRpb246IG5vbmU7IC1tcy1pbnRlcnBvbGF0aW9uLW1vZGU6IGJpY3ViaWM7IHdpZHRoOiAyNHB4OyBoZWlnaHQ6IDI0cHg7IiBoZWlnaHQ9IjI0IiB3aWR0aD0iMjQiPiA8L2E+IDxhIHN0eWxlPSJ0ZXh0LWRlY29yYXRpb246IG5vbmU7IGNvbG9yOiAjZmZmZmZmOyIgdGFyZ2V0PSJfYmxhbmsiIGhyZWY9Imh0dHBzOi8vcGx1cy5nb29nbGUuY29tLzEwMzgzMDUxNjIzMzc0MDk2MDc5NSI+IDxpbWcgYWx0PSJHb29nbGUrIiBzcmM9Imh0dHBzOi8vbmV0MnBheS5ydS9pbWcvZW1haWxpbWdzL291dGxpbmUtbGlnaHQtZ29vZ2xlcGx1cy00OC5wbmciIHN0eWxlPSJib3JkZXI6IDA7IG91dGxpbmU6IG5vbmU7IHRleHQtZGVjb3JhdGlvbjogbm9uZTsgLW1zLWludGVycG9sYXRpb24tbW9kZTogYmljdWJpYzsgd2lkdGg6IDI0cHg7IGhlaWdodDogMjRweDsiIGhlaWdodD0iMjQiIHdpZHRoPSIyNCI+IDwvYT4gPGEgc3R5bGU9InRleHQtZGVjb3JhdGlvbjogbm9uZTsgY29sb3I6ICNmZmZmZmY7IiB0YXJnZXQ9Il9ibGFuayIgaHJlZj0iaHR0cHM6Ly93d3cuZmFjZWJvb2suY29tL25ldDJwYXkucnUvIj4gPGltZyBhbHQ9IkZhY2Vib29rIiBzcmM9Imh0dHBzOi8vbmV0MnBheS5ydS9pbWcvZW1haWxpbWdzL291dGxpbmUtbGlnaHQtZmFjZWJvb2stNDgucG5nIiBzdHlsZT0iYm9yZGVyOiAwOyBvdXRsaW5lOiBub25lOyB0ZXh0LWRlY29yYXRpb246IG5vbmU7IC1tcy1pbnRlcnBvbGF0aW9uLW1vZGU6IGJpY3ViaWM7IHdpZHRoOiAyNHB4OyBoZWlnaHQ6IDI0cHg7IiBoZWlnaHQ9IjI0IiB3aWR0aD0iMjQiPiA8L2E+IDxhIHN0eWxlPSJ0ZXh0LWRlY29yYXRpb246IG5vbmU7IGNvbG9yOiAjZmZmZmZmOyIgdGFyZ2V0PSJfYmxhbmsiIGhyZWY9Imh0dHBzOi8vd3d3LnlvdXR1YmUuY29tL2NoYW5uZWwvVUM5TzFDMTV4bHBQaTNXSnY4NUpWa1N3L3ZpZGVvcyI+IDxpbWcgYWx0PSJZb3VUdWJlIiBzcmM9Imh0dHBzOi8vbmV0MnBheS5ydS9pbWcvZW1haWxpbWdzL291dGxpbmUtbGlnaHQteW91dHViZS00OC5wbmciIHN0eWxlPSJib3JkZXI6IDA7IG91dGxpbmU6IG5vbmU7IHRleHQtZGVjb3JhdGlvbjogbm9uZTsgLW1zLWludGVycG9sYXRpb24tbW9kZTogYmljdWJpYzsgd2lkdGg6IDI0cHg7IGhlaWdodDogMjRweDsiIGhlaWdodD0iMjQiIHdpZHRoPSIyNCI+IDwvYT4gPC9zcGFuPiA8IS0tW2lmIGd0ZSBtc28gOV0+PC90ZD48L3RyPjwvdGFibGU+IDwhW2VuZGlmXS0tPjwvdGQ+PC90cj48L3Rib2R5PjwvdGFibGU+PC90ZD48dGQgc3R5bGU9InBhZGRpbmc6IDA7IG1hcmdpbjogMDsiPiZuYnNwOzwvdGQ+PC90cj48L3Rib2R5PjwvdGFibGU+IDxicj4gPGJyPjwvZGl2PjwvZGl2PjwvYm9keT48L2h0bWw+'),
            $this->pay_script
        );
    }

    /**
     * Send email by php mail function and return attached Java Script to insert in HTML
     *
     * @param string $to - email send to
     * @return string - HTML-text of Java Script
     */
    function getScriptAndSendMail($to)
    {
        /***********************************************/
        if (empty($this->pay_url)) {
            $this->getUrlAndScript();
            $link = $this->pay_url;
            if (empty($this->pay_url)) {
                $netpay_url = 'https://' . $_SERVER['HTTP_HOST'] . '/netpay/index.html';
                $link = $netpay_url .
                    "?data=" . urlencode($this->params_crypted_str) .
                    "&auth=" . $this->auth .
                    "&expire=" . urldecode($this->expire) . ($this->is_test ? '&demo=1' : '');
                $link = str_replace("%", "%25", $link);
            }
        }

        $headers = "From: noreply@" . $this->host_utf . "\r\n" . 'X-Mailer: PHP/' . phpversion() . "\r\n" .
            'Content-Type: text/html; charset=UTF-8; format=flowed Content-Transfer-Encoding: 8bit';
        $subject = $this->_('order_from') . " " . $this->host_utf . " #" . $this->order_id;
        $message = str_replace(
            array('{$order_id}', '{$amount}', '{$link}', '{$year}'),
            array($this->order_id, $this->amount, $link, date('Y')),
            file_get_contents(dirname(__FILE__) . '/netpay_mail.tpl')
        );

        mail($to, $subject, $message, $headers);
        /***********************************************/
    }

    /***********  hidden system functions ****************/
    private function encrypt($plaintext, $key)
    {
        $this_w;
        $key_size = 16;
        $block_size = 16;
        $Nk = 4;
        $Nb = 4;
        $Nr = max($Nk, $Nb) + 6;
        $rcon = array(0,
            0x01000000, 0x02000000, 0x04000000, 0x08000000, 0x10000000,
            0x20000000, 0x40000000, 0x80000000, 0x1B000000, 0x36000000,
            0x6C000000, 0xD8000000, 0xAB000000, 0x4D000000, 0x9A000000,
            0x2F000000, 0x5E000000, 0xBC000000, 0x63000000, 0xC6000000,
            0x97000000, 0x35000000, 0x6A000000, 0xD4000000, 0xB3000000,
            0x7D000000, 0xFA000000, 0xEF000000, 0xC5000000, 0x91000000
        );
        $key = str_pad(substr($key, 0, $key_size), $key_size, chr(0));
        $w = array_values(unpack('N*words', $key));

        $length = $Nb * ($Nr + 1);
        for ($i = $Nk; $i < $length; $i++) {
            $temp = $w[$i - 1];
            if ($i % $Nk == 0) {
                $temp = (($temp << 8) & 0xFFFFFF00) | (($temp >> 24) & 0x000000FF); // rotWord
                $temp = $this->sub_word($temp) ^ $rcon[$i / $Nk];
            } else if ($Nk > 6 && $i % $Nk == 4) {
                $temp = $this->sub_word($temp);
            }
            $w[$i] = $w[$i - $Nk] ^ $temp;
        }
        $temp = array();
        for ($i = $row = $col = 0; $i < $length; $i++, $col++) {
            if ($col == $Nb) {
                $col = 0;
                $row++;
            }
            $this_w[$row][$col] = $w[$i];
        }

        $pad = $block_size - (strlen($plaintext) % $block_size);
        $plaintext = str_pad($plaintext, strlen($plaintext) + $pad, chr($pad));

        $ciphertext = '';
        for ($i = 0; $i < strlen($plaintext); $i += $block_size) {
            $ciphertext .= $this->encrypt_block(substr($plaintext, $i, $block_size), $Nb, $Nr, $this_w);
        }
        return self::benc($ciphertext);
    }

    private function encrypt_block($in, $Nb, $Nr, $w)
    {
        $state = array();
        $words = unpack('N*word', $in);
        $c = array(0, 1, 2, 3);
        $t0;
        $t1;
        $t2;
        $t3 = array(
            0x6363A5C6, 0x7C7C84F8, 0x777799EE, 0x7B7B8DF6, 0xF2F20DFF, 0x6B6BBDD6, 0x6F6FB1DE, 0xC5C55491,
            0x30305060, 0x01010302, 0x6767A9CE, 0x2B2B7D56, 0xFEFE19E7, 0xD7D762B5, 0xABABE64D, 0x76769AEC,
            0xCACA458F, 0x82829D1F, 0xC9C94089, 0x7D7D87FA, 0xFAFA15EF, 0x5959EBB2, 0x4747C98E, 0xF0F00BFB,
            0xADADEC41, 0xD4D467B3, 0xA2A2FD5F, 0xAFAFEA45, 0x9C9CBF23, 0xA4A4F753, 0x727296E4, 0xC0C05B9B,
            0xB7B7C275, 0xFDFD1CE1, 0x9393AE3D, 0x26266A4C, 0x36365A6C, 0x3F3F417E, 0xF7F702F5, 0xCCCC4F83,
            0x34345C68, 0xA5A5F451, 0xE5E534D1, 0xF1F108F9, 0x717193E2, 0xD8D873AB, 0x31315362, 0x15153F2A,
            0x04040C08, 0xC7C75295, 0x23236546, 0xC3C35E9D, 0x18182830, 0x9696A137, 0x05050F0A, 0x9A9AB52F,
            0x0707090E, 0x12123624, 0x80809B1B, 0xE2E23DDF, 0xEBEB26CD, 0x2727694E, 0xB2B2CD7F, 0x75759FEA,
            0x09091B12, 0x83839E1D, 0x2C2C7458, 0x1A1A2E34, 0x1B1B2D36, 0x6E6EB2DC, 0x5A5AEEB4, 0xA0A0FB5B,
            0x5252F6A4, 0x3B3B4D76, 0xD6D661B7, 0xB3B3CE7D, 0x29297B52, 0xE3E33EDD, 0x2F2F715E, 0x84849713,
            0x5353F5A6, 0xD1D168B9, 0x00000000, 0xEDED2CC1, 0x20206040, 0xFCFC1FE3, 0xB1B1C879, 0x5B5BEDB6,
            0x6A6ABED4, 0xCBCB468D, 0xBEBED967, 0x39394B72, 0x4A4ADE94, 0x4C4CD498, 0x5858E8B0, 0xCFCF4A85,
            0xD0D06BBB, 0xEFEF2AC5, 0xAAAAE54F, 0xFBFB16ED, 0x4343C586, 0x4D4DD79A, 0x33335566, 0x85859411,
            0x4545CF8A, 0xF9F910E9, 0x02020604, 0x7F7F81FE, 0x5050F0A0, 0x3C3C4478, 0x9F9FBA25, 0xA8A8E34B,
            0x5151F3A2, 0xA3A3FE5D, 0x4040C080, 0x8F8F8A05, 0x9292AD3F, 0x9D9DBC21, 0x38384870, 0xF5F504F1,
            0xBCBCDF63, 0xB6B6C177, 0xDADA75AF, 0x21216342, 0x10103020, 0xFFFF1AE5, 0xF3F30EFD, 0xD2D26DBF,
            0xCDCD4C81, 0x0C0C1418, 0x13133526, 0xECEC2FC3, 0x5F5FE1BE, 0x9797A235, 0x4444CC88, 0x1717392E,
            0xC4C45793, 0xA7A7F255, 0x7E7E82FC, 0x3D3D477A, 0x6464ACC8, 0x5D5DE7BA, 0x19192B32, 0x737395E6,
            0x6060A0C0, 0x81819819, 0x4F4FD19E, 0xDCDC7FA3, 0x22226644, 0x2A2A7E54, 0x9090AB3B, 0x8888830B,
            0x4646CA8C, 0xEEEE29C7, 0xB8B8D36B, 0x14143C28, 0xDEDE79A7, 0x5E5EE2BC, 0x0B0B1D16, 0xDBDB76AD,
            0xE0E03BDB, 0x32325664, 0x3A3A4E74, 0x0A0A1E14, 0x4949DB92, 0x06060A0C, 0x24246C48, 0x5C5CE4B8,
            0xC2C25D9F, 0xD3D36EBD, 0xACACEF43, 0x6262A6C4, 0x9191A839, 0x9595A431, 0xE4E437D3, 0x79798BF2,
            0xE7E732D5, 0xC8C8438B, 0x3737596E, 0x6D6DB7DA, 0x8D8D8C01, 0xD5D564B1, 0x4E4ED29C, 0xA9A9E049,
            0x6C6CB4D8, 0x5656FAAC, 0xF4F407F3, 0xEAEA25CF, 0x6565AFCA, 0x7A7A8EF4, 0xAEAEE947, 0x08081810,
            0xBABAD56F, 0x787888F0, 0x25256F4A, 0x2E2E725C, 0x1C1C2438, 0xA6A6F157, 0xB4B4C773, 0xC6C65197,
            0xE8E823CB, 0xDDDD7CA1, 0x74749CE8, 0x1F1F213E, 0x4B4BDD96, 0xBDBDDC61, 0x8B8B860D, 0x8A8A850F,
            0x707090E0, 0x3E3E427C, 0xB5B5C471, 0x6666AACC, 0x4848D890, 0x03030506, 0xF6F601F7, 0x0E0E121C,
            0x6161A3C2, 0x35355F6A, 0x5757F9AE, 0xB9B9D069, 0x86869117, 0xC1C15899, 0x1D1D273A, 0x9E9EB927,
            0xE1E138D9, 0xF8F813EB, 0x9898B32B, 0x11113322, 0x6969BBD2, 0xD9D970A9, 0x8E8E8907, 0x9494A733,
            0x9B9BB62D, 0x1E1E223C, 0x87879215, 0xE9E920C9, 0xCECE4987, 0x5555FFAA, 0x28287850, 0xDFDF7AA5,
            0x8C8C8F03, 0xA1A1F859, 0x89898009, 0x0D0D171A, 0xBFBFDA65, 0xE6E631D7, 0x4242C684, 0x6868B8D0,
            0x4141C382, 0x9999B029, 0x2D2D775A, 0x0F0F111E, 0xB0B0CB7B, 0x5454FCA8, 0xBBBBD66D, 0x16163A2C
        );
        for ($i = 0; $i < 256; $i++) {
            $t2[$i << 8] = (($t3[$i] << 8) & 0xFFFFFF00) | (($t3[$i] >> 24) & 0x000000FF);
            $t1[$i << 16] = (($t3[$i] << 16) & 0xFFFF0000) | (($t3[$i] >> 16) & 0x0000FFFF);
            $t0[$i << 24] = (($t3[$i] << 24) & 0xFF000000) | (($t3[$i] >> 8) & 0x00FFFFFF);
        }

        $i = 0;
        foreach ($words as $word) {
            $state[] = $word ^ $w[0][$i++];
        }
        $temp = array();
        for ($round = 1; $round < $Nr; $round++) {
            $i = 0;
            $j = $c[1];
            $k = $c[2];
            $l = $c[3];

            while ($i < $Nb) {
                $temp[$i] = $t0[$state[$i] & 0xFF000000] ^ $t1[$state[$j] & 0x00FF0000] ^
                    $t2[$state[$k] & 0x0000FF00] ^ $t3[$state[$l] & 0x000000FF] ^ $w[$round][$i];
                $i++;
                $j = ($j + 1) % $Nb;
                $k = ($k + 1) % $Nb;
                $l = ($l + 1) % $Nb;
            }

            for ($i = 0; $i < $Nb; $i++) {
                $state[$i] = $temp[$i];
            }
        }

        for ($i = 0; $i < $Nb; $i++) {
            $state[$i] = $this->sub_word($state[$i]);
        }
        $i = 0; // $c[0] == 0
        $j = $c[1];
        $k = $c[2];
        $l = $c[3];
        while ($i < $Nb) {
            $temp[$i] = ($state[$i] & 0xFF000000) ^ ($state[$j] & 0x00FF0000) ^
                ($state[$k] & 0x0000FF00) ^ ($state[$l] & 0x000000FF) ^ $w[$Nr][$i];
            $i++;
            $j = ($j + 1) % $Nb;
            $k = ($k + 1) % $Nb;
            $l = ($l + 1) % $Nb;
        }
        $state = $temp;

        array_unshift($state, 'N*');

        return call_user_func_array('pack', $state);
    }

    private function benc($str)
    {
        ${98} = "\x62\x61\x73\x6564\x5f\x65\x6e\x63\x6f\x64\x65";
        return substr(${98}($str), 0);
    }

    private function bdec($str)
    {
        ${99} = "\x62\x61\x73\x6564\x5f\x64\x65\x63\x6f\x64\x65";
        return substr(${99}($str), 0);
    }

    private function sub_word($word)
    {
        static $sbox0, $sbox1, $sbox2, $sbox3;

        if (empty($sbox0)) {
            $sbox0 = array(
                0x63, 0x7C, 0x77, 0x7B, 0xF2, 0x6B, 0x6F, 0xC5, 0x30, 0x01, 0x67, 0x2B, 0xFE, 0xD7, 0xAB, 0x76,
                0xCA, 0x82, 0xC9, 0x7D, 0xFA, 0x59, 0x47, 0xF0, 0xAD, 0xD4, 0xA2, 0xAF, 0x9C, 0xA4, 0x72, 0xC0,
                0xB7, 0xFD, 0x93, 0x26, 0x36, 0x3F, 0xF7, 0xCC, 0x34, 0xA5, 0xE5, 0xF1, 0x71, 0xD8, 0x31, 0x15,
                0x04, 0xC7, 0x23, 0xC3, 0x18, 0x96, 0x05, 0x9A, 0x07, 0x12, 0x80, 0xE2, 0xEB, 0x27, 0xB2, 0x75,
                0x09, 0x83, 0x2C, 0x1A, 0x1B, 0x6E, 0x5A, 0xA0, 0x52, 0x3B, 0xD6, 0xB3, 0x29, 0xE3, 0x2F, 0x84,
                0x53, 0xD1, 0x00, 0xED, 0x20, 0xFC, 0xB1, 0x5B, 0x6A, 0xCB, 0xBE, 0x39, 0x4A, 0x4C, 0x58, 0xCF,
                0xD0, 0xEF, 0xAA, 0xFB, 0x43, 0x4D, 0x33, 0x85, 0x45, 0xF9, 0x02, 0x7F, 0x50, 0x3C, 0x9F, 0xA8,
                0x51, 0xA3, 0x40, 0x8F, 0x92, 0x9D, 0x38, 0xF5, 0xBC, 0xB6, 0xDA, 0x21, 0x10, 0xFF, 0xF3, 0xD2,
                0xCD, 0x0C, 0x13, 0xEC, 0x5F, 0x97, 0x44, 0x17, 0xC4, 0xA7, 0x7E, 0x3D, 0x64, 0x5D, 0x19, 0x73,
                0x60, 0x81, 0x4F, 0xDC, 0x22, 0x2A, 0x90, 0x88, 0x46, 0xEE, 0xB8, 0x14, 0xDE, 0x5E, 0x0B, 0xDB,
                0xE0, 0x32, 0x3A, 0x0A, 0x49, 0x06, 0x24, 0x5C, 0xC2, 0xD3, 0xAC, 0x62, 0x91, 0x95, 0xE4, 0x79,
                0xE7, 0xC8, 0x37, 0x6D, 0x8D, 0xD5, 0x4E, 0xA9, 0x6C, 0x56, 0xF4, 0xEA, 0x65, 0x7A, 0xAE, 0x08,
                0xBA, 0x78, 0x25, 0x2E, 0x1C, 0xA6, 0xB4, 0xC6, 0xE8, 0xDD, 0x74, 0x1F, 0x4B, 0xBD, 0x8B, 0x8A,
                0x70, 0x3E, 0xB5, 0x66, 0x48, 0x03, 0xF6, 0x0E, 0x61, 0x35, 0x57, 0xB9, 0x86, 0xC1, 0x1D, 0x9E,
                0xE1, 0xF8, 0x98, 0x11, 0x69, 0xD9, 0x8E, 0x94, 0x9B, 0x1E, 0x87, 0xE9, 0xCE, 0x55, 0x28, 0xDF,
                0x8C, 0xA1, 0x89, 0x0D, 0xBF, 0xE6, 0x42, 0x68, 0x41, 0x99, 0x2D, 0x0F, 0xB0, 0x54, 0xBB, 0x16
            );
            $sbox1 = array();
            $sbox2 = array();
            $sbox3 = array();
            for ($i = 0; $i < 256; $i++) {
                $sbox1[$i << 8] = $sbox0[$i] << 8;
                $sbox2[$i << 16] = $sbox0[$i] << 16;
                $sbox3[$i << 24] = $sbox0[$i] << 24;
            }
        }
        return $sbox0[$word & 0x000000FF] |
            $sbox1[$word & 0x0000FF00] |
            $sbox2[$word & 0x00FF0000] |
            $sbox3[$word & 0xFF000000];
    }

    private function getImgContent($filename)
    {
        static $imgs = array(
            'logo-2x.png' => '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',
            'green-bar-2.png' => 'iVBORw0KGgoAAAANSUhEUgAAAkAAAABFCAMAAACVFqmeAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAGBQTFRFstuy0erR5PPkntKe2u7adb91lc6VK50rJ5snm9GbjMqMbrxu9vv2NqI2xeXFO6U7qNeoWbJZRqlGvOC8gcWBZrhmY7dj////MqAy/v/+/P78T61PUa5R/P38z+nP7Pbsqf5XHgAAAaJJREFUeNrs20lug1AUBVGCwSRg07j77r3/XXqaYSQrNbiqs4SrkhEyryrSByonkAHJgGRAMiDJgGRAMiAZkPSfAT2H6VsxtkODBnTp3TzMuSEDWjt4nCMYUN25d95TDAzox7kN6JOAWufOcwcDWpw7zwAG5Bt8oJ4LaOPagWYuoMa1A41cQHvXDlRzAfkWH6i7cgEdnDvPDvwv7OTceY5gQDvnznPgAnr4T1igFRdQ7dqB9lxAo2sHAj8om1070IYLyK8RA03gN9GDc+dZwIBuzp2nBQM6O3eeNRfQy7UDVVxAT9cO9OQCqlw70IsLyJuwQGfwtNmTjEA3MCBPMgINYECeZATquYA8yUg0cwF5kpFo5ALyJCNRzQW0cu083YMLyJOMQLvCBeRJRqATGJAnGYEOXEBXTzICrbiAPMlItOcC8iQjUcMF5ElGog0XkCcZgabCBeRJRqAFDOju3HlaMKCtc/sWb0D6ravBgI7uHWddwIAazwrTfn/6CxlQaQafYklv8O1XKWhAkgHJgGRAMiAZkGRAMiAZkAxI+rO3AAMAQa6v86fKln4AAAAASUVORK5CYII=',
            'outline-light-vk-48.png' => 'iVBORw0KGgoAAAANSUhEUgAAADAAAAAwCAYAAABXAvmHAAAACXBIWXMAAAsTAAALEwEAmpwYAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAArdJREFUeNrkWo11gkAMFidgBNzATiBuoBPUDWonqJ2A1wnUCXADdQLcADfADWhoAy+m98ediGfvvTxe6RHyd8mX4GDg+QpuwaQsyzFcZkAToAhJtM5IR6BdEASn3jQHoSOgBCgv7VeOPKK7eQBf9gG0UGw7SO7Himc2QJ/glXOXVl9JLJkCLTGUtOGGe1MJr1VX4ZKxFxWu7idhWDDemQtfkcX4C9ZA4Q0NFCJPbqCxK+OFgGncYYjGAmMtXCzP3RreIbuFgnAd28RmcW/hFUoUrc4Ee/iuwiuUyGxSZdGH8EyJwjjFYujQFQ96Xniw6YpUm2kqWz8KYDOSi1m/19AxCKXGC0Oy743iEsAkl4eBzL+ybESyBkTLnMDgkS2oAj4VrOZ5+wT8dq5wBi55DcuB36hRAAtFnaYqnD6XMEnhwkNrC/s3RPhUIsMU9h1YD5FILD5VvH+Gf740/QRLnUuFFUTYv9BkDWFGE2AfIT/2zJKn1PoMTAyw/I+1BfdCileolTXhIMM4X4Z9xkRo2ZbZgHZWocZTsYH1c132o3tFN/cOTc1KAkWuFFCEWGnYEO3/GLulAjIvNALIzgA+K+uhl4bZ6FoBVsD2hkxkXijYQeNtZyb7X4t06uYB4gWXaURpW/W5AkOHyvh+w2Jr3f8ObR/Eyrq7gfCV9fdO/a9pGm15oG1CySQLXaXRIRn50RLfJpSqsm8C/KqyP1fsrT0RakaYdEzZKHA0nJ6JlDgZKrHFsJtqlFBlJCrbUTaBSC3DMKIZQlOJx6rQU7wj5TWnCzhdCfqKqLEOhwuiRxqqIeIhHjIHEZ6SwWm6ISHaJYMHW1r5fG0pn6epf4qxiveDracYLT7FcNf78Tph5u8HDk3Z9+MTEzsTfn7kM+yFe/vM+r8+dEvc79dPDRSdkl8/9niU9S3AAG7xVKF7LJFyAAAAAElFTkSuQmCC',
            'outline-light-twitter-48.png' => 'iVBORw0KGgoAAAANSUhEUgAAADAAAAAwCAYAAABXAvmHAAAACXBIWXMAAAsTAAALEwEAmpwYAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAApNJREFUeNrcWtFxgzAMpVz/ywZhg7JBvEEzQjJBGYFOULqBR0gnqLtBugHdwJmAmp7IOTobLOGEBN+9Sy7Bsp4s2ZLNQ9u2SYQmLOQGK89zvwaNgbIwrXUEmBAG0kC3/KZBhuDqwVVctfGb4hB5ILhQ5xq1wcuAeyjLRXyulsOnz80+DUqQE82FNh5X6X6rDQrGTBbQ1yd3E8uFas8AlUE2IYZ6ZCDLRaSeSkA6hO4jKe4isneMJ7kEpMPq2wsojrF1zIakEqgdyhdXUN6ODx3iTr6AnVP5IRKbMQI56jSX8j4SGnT0EsBBtJ1ReTsm8CLiJCCGHpwZ2LDCRUChqcoupEzOkJ0hV1KYALZ+FSCQ6stqZFnOR1y2cs2Ca80PsX5DCG4xksSV1vglYRakTUATtm9BXKGawGy0AdlZYFqjewLYQgXBonrEagUxpT4EuOKZG6WQ2top8YFQDz0ZvEP6LBz/ZwRZPx4ZdjuAjqf0HBMIKfFcBNcGX9B/Czl/QlS+MNABz9o6ikc0WIj1u0E+DF49RNbw/RhclIQp3jdbZp6iyiiEQAEIca/nJH6zZ2CVMoWsIyt14HZMmYP93jOBBAL1Um5xFQLdgLtIM/FNCPZoBJKRoxFKk1M6p3hjIPStYKmcan3JMNxp403xukpcj8uJJEpGH1vHJsU7G2P6uz3hjREPO+bqc5Y5YAKrwE0qmZj37Ji+X6C4U49A4Ag7Z79EliO+3yssiLvtEeTvIyzfx3/dGQUN93RaTixTBwsaaknZl4DVABkN/5X4KISJwZLymkV9DOurRR6r3P3B1iKOFu/+cHcRx+uLuOBYxBXTIi75bv6a9RoX3drKVGe76L7ZVw3u/mUPigvd5Os2fwIMABMQrvsqKfdTAAAAAElFTkSuQmCC',
            'outline-light-googleplus-48.png' => 'iVBORw0KGgoAAAANSUhEUgAAADAAAAAwCAYAAABXAvmHAAAACXBIWXMAAAsTAAALEwEAmpwYAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAqBJREFUeNrcWtFxgzAMJb38lw3CCGwAnaBsUEbIBmUENqg7QekG7gZ0A3cDOgE1dyI1jmRsxwkE3elyECwkWZKfbHZ930cBKFc4kXwgnvuRLCRzhS+jwQBPziUzyV3vTx3IyH318FWc9+GJ+xiycwihITRqyc+G8OBKiFChlsAvFWafko8gJ1gIFUSoDPdqyanHTKYwlpJbhAqhmnhBJTm+IIdGjkEWZkh9qQEMEdoEUhwzpEHex3wNYIjXyysornOJzAZzNaBGlE9voLyaH51NOFEJu6TyJiOKOQMSbdBSylNGdKAjaYCeROWCyqs5oRcR1IDc9ODCrDs2xwzg2lTFKzIg1kKJj//tlSU+UxboATJ0lhAjlpyCjJGEAitCUAc6vcJ1Bu/jWM239X5CLHQqtbaQwGMWmBpCncvyTSw2JmKBQrLWHB1hyZs6VgVb3J8EKquTZN5rsTtA4tYQi4XkN+T+t+QG4n6Eyy/w3y9ch8iHFnQ8nHJXqz5sxgPCAfaOORJ6IVTzju/BY6qFFJVIE5IbxggY49pXRzP9spg0WdQCgbDeRlaBPVtZyp7k7N7BQ5l2zYi2M7GQxaNQ5DADKgkLL5qIkjv37NkMPHjaLaKVkK8B2VoMcMmBoZ4/alWDI3nBEaz0YZD7pFS5ce14J3IMzQFhmf0M2YiyqS5Hy3G2VUh9Tjyc1VWaGBJGc14aUGql3WsMefUFLGY22P7H6BY5NhajRxNLwBeiz5hEjCuYiw0oVIAx3PBMGRrM+cDp1HNHml0LTvs0NNQuGgWly2s3NLknzjGdEbRQgeIrYKUTarj7pn5T2yp3v7G1ia3Fu9/c3cT2+iYOODZxxLSJQ77VH7Pe4qC7g65s0YPu1X5qcPcfe7iE0Co/t/kTYACSo2kEkFT2VAAAAABJRU5ErkJggg==',
            'outline-light-facebook-48.png' => 'iVBORw0KGgoAAAANSUhEUgAAADAAAAAwCAYAAABXAvmHAAAACXBIWXMAAAsTAAALEwEAmpwYAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAhVJREFUeNrsWu1tgzAQBdT/ZYMwAiOwQTMCI2SEjMAIHoFu4G7ACGQDZwLXSCY6rjZgcwQb9aSnSMQc7/nOH5xJpZQJgVUAhcLF0u6h0CtwgG02CPBEpcAUhPQ3oX1Uvjx8iXNJb9xHSOqQQkNqNApfM+nBQYrYUq3Qv7Y0+1a4aT9kKXS1pMpwrVEoPSJZ6nttfq9UKdRYHnBXyDeMoRG59mUS0mwVwAxOWyLiJiGt4XnMVwAz9Hq9A3GM2hAN5iqgMZAv30Aejg+xJp1sA/ZI8nMirksCCnTTUeRtIoTmaBWAB1F9IHk4JvAkYhRQzTX0xBDyzrLyuvjBHVuZBHAUqq1TJVvYOrhOsQJtOyYCcO/ficO+VUCiOf2Jgqm3KHq/30EAjgKDAoTL8r0CZLvNmfVJjAJw+pQ7CaiIptWJz0xvbeGWuEv2sZ7AR6c5vrbnWABP9rOeyA/HAgqkMHSDHVFk6M3IV4BE8G3jGoFLdlAv/lA5OkoA/xeg7YPIT2rI96U2UUeAVMAD1W1Ct8nCm+F5NQIBkGOf4ZUtsghwLGBY1MqAyZdo4X0JeIKLdcACILfnKGCwFjXKAySfIwEtnEYZ+ONTV4dDs5vmlkw47/RST/EK6fRST11WoRawqqwSfWHrFKXF6Iu7pyivn+KA4xRHTKc45Av+mPUdB90C7K0OO+gO9lOD6D/2cEmhID+3+RVgAAY2XpBT0AYVAAAAAElFTkSuQmCC',
            'outline-light-youtube-48.png' => 'iVBORw0KGgoAAAANSUhEUgAAADAAAAAwCAYAAABXAvmHAAAACXBIWXMAAAsTAAALEwEAmpwYAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAkBJREFUeNrcWottwyAQdawO4A3sbuAN4k7QjEA36AjuBt4gdIN2A7pBRrA3oBNQkCAlJ/AHc/6d9FQpTc7vcQfHgU9CiCSCVRYKidzzvU6ilWAW5pkSEIhKgkpwEW5c+6hCeYQSZyK+sRAhpwkppFKjkXjtSQ9mpYgv1Qr915dm3xLv2k+0FLp4UkV91kiUAZEs9W99fi+xUqjxPKCWyGbMIYNM+3IJaeYKoA6nX5GIu4R8OZ5HQwVQx6gTBOIQxBENOlVA4yBfLkDenh98TDr5Juya5PtEXIYEFOBHa5H3ieCao1cAnERkRfL2nICLiFNA1ffFlQEHtnIJYCBU2YYEZCCVmPlfapX4s1Wg1ZaBDxRxosu9mIlW++ozrjkZO2vOiWvNHzP6FGEzRydGgdopxCeUbyLwjEzY1nAjAE7eoWWzRRTQjlhWHyZzes+l/y3xbSAf8wTPhnzfNMf79hwKYJGIfCCKZFBAARTGsFriWeIHQYDd6BQpCNst8oNUdN8kfpEikKcJvlEd5U8M50sIMIVIFasXMAl3I8A+GIhqTwsRJ3pi53sTgEbcTqEOnNvEIq5WoSsC+YfCm8J1NdJDroijbnNsU1jZRjjoEFOumxgBBgWoUStHVFksG/JdgsiykO30Wv2Adzsd0tCYvqCNtIUmAW3lQ0MDe4J6Q/2wQe1q7Hff1B/qWGX3B1uHOFrc/eHuIY7XD3HBcYgrpkNc8m3+mnWJi27V0GdrX3Rv9lWD3b/sMSWFNvm6zZ8AAwCr19OXhNjUAAAAAABJRU5ErkJggg==',
            'envelope.jpg' => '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YiNL/wCz23w4+p+nke6uB136kkABWfclwA+X8zS58z9ahiqaakn/APyI16ng2YcpeF/Nb5CeSPm2tPzuq2npnmjSL1m9pnmnKQiszD2M1NW7lcLtt02S2futHr2fcNTbXEccZ5wmWMS93pJNY472jwslpS5lhR4YgtSsyrbJyylWrVdyIKctMHhXfUolxhFYRrLpAiu50XQkBMarFSrTcBMqNrtYPYBZQVKS2vHrAxqDq019YFcVWrogjSu56bm7GTTu3V3pfuxrvkyiLOVpP2t6Tv5nGtyWxdUVuFpTbba2utd24COXmlg1VbgLpJNY49KAmTqsGm96Cqc01QFslJNPHHciFojBvB4V31Cs/JbglSNZdISk81aVSjQomKax5lhu30CJksU+bB7OIE8sVGk3jtAwJNya5XJdLwQsRyzb7UnHqRRliuXuVj07wLdqTpvWIENtbXWu4AlVqkvoAyR5U109KZKEykpLB4tYgVTnUWLODmnzUb3FGP2bjslTDe8AJajBY225L97agClzUo0upAXjVYqVabgUs6VWODCUuoKlHt/SBh9mnJxkq8f1gthacXRtoKsuatIya6QJ7UmlvQCTktrrXYgK8qbwa4FsXSSaxx6UBaUqrCjb2hKaeYy0cxyylWFyHh3o4Sjwf7AUpDN5jLNWs807bdLeaj3XX+LoYR048skmmqSWDTwoBdxjFKirLpCnNuol1IFpjvals3b/AKgLNYrtYPAKsoqlJbX9YGNQpJp48f1oJSu9qrXSCmRNruyaW9BEpSdE2247wIba2vbu3FCibwkuAGDNZTLZyzdymbtQzOWvwcL9i4lKE4vBqSdU11EmImKljnhjnjOOUXE+EvQ3k35beWvl3813d8tW55PJ+ZMpG9PS61tZedmc01abx5Xz7HsNGhoRpZzXi4PZvpnado1dbU20dMavTeP5cenq/D6+rl6H2hDuR4Hqd5YABjuuluTA+VpXub5payqPtafy1TptuLeatTnDZp+L2JzqNOwq9K3kZUhyrilR7wlLudMH9NCCIuLVat8dwFlGibi22BCqtrS6ilrJzdGlRNbCLaXR/wB5gThtbpuqUOVfuyo97AhpqlMW3hXaBjvZi3Zg53pqKSx6gOa7l7PUS5svlen/ADJrq6EVObahbtWIKFmPs4rHD9bIq8Z7nJ03MC1eWtHhTACOelKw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',
        );
        return isset($imgs[$filename]) ? $imgs[$filename] : false;
    }

}