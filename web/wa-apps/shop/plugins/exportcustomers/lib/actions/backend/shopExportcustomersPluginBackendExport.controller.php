<?php

class shopExportcustomersPluginBackendExportController extends waLongActionController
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

    private function toWin($value)
    {
        return iconv('utf-8', 'windows-1251', $value);
    }

    public function execute()
    {
        try {
            parent::execute();
        } catch (waException $ex) {
            if ($ex->getCode() == '302') {
                echo json_encode(
                    array(
                        'warning' => $ex->getMessage(),
                    )
                );
            } else {
                echo json_encode(
                    array(
                        'error' => $ex->getMessage(),
                    )
                );
            }
        }
    }

    protected function init()
    {
        try {
            $this->data['timestamp'] = time();
            $this->data['hash'] = waRequest::post('hash');
            $this->data['enc'] = waRequest::post('enc');
            $this->data['file'] = wa()->getDataPath('plugins/exportcustomers/customers.csv', false, 'shop');
            waFiles::delete($this->data['file']);
            $model = new shopCustomerModel();
            $this->data['count'] = $model->query('SELECT COUNT(1) FROM `shop_customer`')->fetchField();
            $this->data['limit'] = 500;
            $this->data['steps'] = ceil(($this->data['count'] / $this->data['limit']));
            $this->data['step'] = 1;
            $this->data['headers'] = false;
            $this->data['done'] = false;
            $this->data['memory'] = memory_get_peak_usage();
            $this->data['memory_avg'] = memory_get_usage();
        } catch (Exception $ex) {
            sleep(5);
            $this->error($ex->getMessage() . "\n" . $ex->getTraceAsString());
        }
    }

    protected function info($filename = null)
    {
        $interval = 0;
        if (!empty($this->data['timestamp'])) {
            $interval = time() - $this->data['timestamp'];
        }
        $response = array(
            'time' => sprintf('%d:%02d:%02d', floor($interval / 3600), floor($interval / 60) % 60, $interval % 60),
            'percent' => min(100, ceil(($this->data['limit'] * ($this->data['step'] - 1)) / $this->data['count'] * 100)),
            'processId' => $this->processId,
            'ready' => $this->isDone(),
            'memory' => sprintf('%0.2fMByte', $this->data['memory'] / 1048576),
            'memory_avg' => sprintf('%0.2fMByte', $this->data['memory_avg'] / 1048576),
        );
        $this->getResponse()->addHeader('Content-type', 'application/json');
        $this->getResponse()->sendHeaders();
        echo json_encode($response);
    }

    protected function infoReady($filename)
    {
        $interval = 0;
        if (!empty($this->data['timestamp'])) {
            $interval = time() - $this->data['timestamp'];
        }
        $response = array(
            'time' => sprintf('%d:%02d:%02d', floor($interval / 3600), floor($interval / 60) % 60, $interval % 60),
            'percent' => min(100, ceil($this->data['limit'] * ($this->data['step'] - 1)) / $this->data['count'] * 100),
            'processId' => $this->processId,
            'ready' => $this->isDone(),
            'memory' => sprintf('%0.2fMByte', $this->data['memory'] / 1048576),
            'memory_avg' => sprintf('%0.2fMByte', $this->data['memory_avg'] / 1048576),
        );
        $this->getResponse()->addHeader('Content-type', 'application/json');
        $this->getResponse()->sendHeaders();
        echo json_encode($response);
    }

    protected function isDone()
    {
        if ($this->data['step'] <= $this->data['steps']) {
            return false;
        } else {
            return true;
        }
    }

    protected function step()
    {
        $result = false;
        try {
            $result = $this->stepExport();
        } catch (Exception $ex) {
            sleep(5);
            $this->error($ex->getMessage() . "\n" . $ex->getTraceAsString());
        }
        $this->data['memory'] = memory_get_peak_usage();
        $this->data['memory_avg'] = memory_get_usage();

        return $result && !$this->isDone();
    }

    protected function stepExport()
    {
        $out = fopen($this->data['file'], 'a');
        $row = array();
        $collection = new shopCustomersCollection($this->data['hash']);
        $offset = $this->data['limit'] * ($this->data['step'] - 1);
        $customers = $collection->getCustomers('*,order.create_datetime AS last_order_datetime', $offset, $this->data['limit']);
        $formatter = new waContactAddressOneLineFormatter();
        if (!$this->data['headers']) {
                fputcsv($out, array_values($this->fieldnames), ";");
                $this->data['headers'] = true;
        }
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
        fclose($out);
        $this->data['step'] += 1;

        return true;
    }

    protected function finish($filename) {
        if ($this->data['enc'] == 'win1251') {
            waFiles::move(waFiles::convert($this->data['file'], 'UTF-8', 'Windows-1251'), $this->data['file']);
        }
    }

    private function error($message)
    {
        waLog::log($message, 'shop/plugins/export_error.log');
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
