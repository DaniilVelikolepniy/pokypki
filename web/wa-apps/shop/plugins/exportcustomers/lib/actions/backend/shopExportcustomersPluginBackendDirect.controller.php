<?php

class shopExportcustomersPluginBackendDirectController extends waViewAction
{
    
    public $fieldnames = array(
        'name' => 'Полное имя',
        'firstname' => 'Имя',
        'middlename' => 'Отчество',
        'lastname' => 'Фамилия',
        'title' => 'Обращение',
        'company' => 'Организация',
        'jobtitle' => 'Должность',
        'sex' => 'Пол',
        'birthday' => 'День рождения',
        'create_datetime' => 'Дата регистрации',
        'total_spent' => 'Сумма заказов',
        'affiliate_bonus' => 'Партнерский бонус',
        'number_of_orders' => 'Количество заказов',
        'last_order_id' => 'Номер последнего заказа',
        'last_order_datetime' => 'Дата последнего заказа',
        'email' => 'Email',
        'phone' => 'Телефон',
        'address' => 'Адрес',
    );
    
    public function execute() {
        
        $file = wa()->getDataPath('plugins/exportcustomers/customers.csv', false, 'shop');
        waFiles::delete($file);
        $out = fopen($file, 'a');
        fputcsv($out, array_values($this->fieldnames), ";");
        $collection = new shopCustomersCollection(waRequest::post('hash'));
        $model = new shopCustomerModel();
        $count = $model->query('SELECT COUNT(1) FROM `shop_customer`')->fetchField();
        for ($current = 0; $current < $count; $current+=500) {
            $customers = $collection->getCustomers('*,order.create_datetime AS last_order_datetime', $current, 500);
            foreach ($customers as $k => $customer) {
                if (isset($customer['email'])) {
                    if (is_array($customer['email'])) {
                        $customers[$k]['email'] = implode(', ', array_values($customer['email']));
                        } else {
                            $customers[$k]['email'] = $customer['email'];
                    }
                }
                if (isset($customer['phone'])) {
                    if (is_array($customer['phone'])) {
                        $customers[$k]['phone'] = implode(', ', array_values(array_map(array($this, 'getPhone'), $customers[$k]['phone'])));
                    } else {
                        $customers[$k]['phone'] = $customer['phone'];
                    }
                }
                if (isset($customer['address'])) {
                     if (is_array($customer['address'])) {
                        $customers[$k]['address'] = implode('; ', array_values(array_map(array($this, 'formatAddress'), $customers[$k]['address'])));
                    } else {
                        $customers[$k]['address'] = $customer['address'];
                    }
                }
                $customers[$k]['birthday'] = (isset($customer['birth_day'])) ? $customer['birth_day'] . '.' . $customer['birth_month'] . '.' . $customer['birth_year'] : '';
                $customers[$k]['affiliate_bonus'] += 0;
                $customers[$k]['total_spent'] += 0;
                $customers[$k]['last_order_id'] = shopHelper::encodeOrderId($customer['last_order_id']);
                $customers[$k]['create_datetime'] = waDateTime::format('date', $customer['create_datetime']);
                $customers[$k]['last_order_datetime'] = waDateTime::format('date', $customer['last_order_datetime']);
                foreach ($this->fieldnames as $key => $field) {
                    $row[$key] = $customers[$k][$key];
                }
                fputcsv($out, array_values($row), ";");
            }
        }
        fclose($out);
        if (waRequest::post('enc') == 'win1251') {
            waFiles::move(waFiles::convert($file, 'UTF-8', 'Windows-1251'), $file);
        }
    }
    
    private function formatAddress($address = array())
    {
        $formatter = new waContactAddressOneLineFormatter();
        $result = $formatter->format($address);
        return trim(strip_tags($result['value']), " ,");
    }
    
    private function getPhone($ar) {
        return $ar['value'];
    }
    
}