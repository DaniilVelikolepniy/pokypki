<?php

class shopKmsuppliersPluginSupplierSaveController extends waJsonController
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $supplier = waRequest::post('supplier', array(), 'array');
        $supplier['name'] = trim($supplier['name']);
        $discounts = array();
        // todo: нужны всегда настройки! - проверять
        if (strlen($supplier['name']) > 0) {
            //todo: add new discounts (based on category, product name or some flag) + proirity
            if (!empty($supplier['discounts'])) {
                foreach ($supplier['discounts'] as $discount) {
                    if (isset($discount['name']) && !empty($discount['name'])) {
                        $discounts[strtolower($discount['name'])] = $discount['amount'];
                    }
                }
            }
            $id = isset($supplier['id']) ? $supplier['id'] : null;
            $sm = new shopKmsuppliersPluginSupplierModel();
            $exist = $sm->getByField(array('filename' => $supplier['filename'], 'enable' => 1));
            if ($exist && !empty($supplier['enable']) && $id != $exist['id']) {
//                $this->errors = array('Enabled supplier with such filename already exist: ' . $exist['name']. ' (id: ' . $exist['id'] . ')');
                $this->errors = array('Активный поставщик с таким именем файла уже существует: ' . $exist['name']. ' (id: ' . $exist['id'] . ')');
                return;
            }

            // cast ints
            $supplier['settings']['row_start'] = $supplier['settings']['row_start'] ? (int) $supplier['settings']['row_start'] : 1;
            $supplier['settings']['row_end'] = $supplier['settings']['row_end'] ? (int) $supplier['settings']['row_end'] : '';
            $supplier['settings']['advanced']['empty_rows'] = $supplier['settings']['advanced']['empty_rows'] ? (int) $supplier['settings']['advanced']['empty_rows'] : 50;
            // cast floats
            $supplier['settings']['min_markup_percent'] = $supplier['settings']['min_markup_percent'] ? shopKmsuppliersPluginHelper::floatVal($supplier['settings']['min_markup_percent']) : '';
            $supplier['settings']['min_markup_rub'] = $supplier['settings']['min_markup_rub'] ? shopKmsuppliersPluginHelper::floatVal($supplier['settings']['min_markup_rub']) : '';
            $supplier['settings']['discount'] = $supplier['settings']['discount'] ? shopKmsuppliersPluginHelper::floatVal($supplier['settings']['discount']) : '';
//            $supplier['settings']['conversion'] = $supplier['settings']['conversion'] ? shopKmsuppliersPluginHelper::floatVal($supplier['settings']['conversion']) : 1;
            $supplier['settings']['currency_manual'] = $supplier['settings']['currency_manual'] ? shopKmsuppliersPluginHelper::floatVal($supplier['settings']['currency_manual']) : '';

            if (!empty($supplier['settings']['currencies'])) {
                foreach ($supplier['settings']['currencies'] as $cid => $currencies) {
                    if (empty($currencies['shop']) && empty($currencies['manual'])) {
                        unset($supplier['settings']['currencies'][$cid]);
                        continue;
                    }
                    $currency_manual = shopKmsuppliersPluginHelper::floatVal($supplier['settings']['currencies'][$cid]['manual']);
                    $supplier['settings']['currencies'][$cid]['manual'] = $currency_manual ? $currency_manual : '';
                }
            }

            //stocks
            $supplier['settings']['stock_ids'] = !empty($supplier['settings']['stock_ids']) ? $supplier['settings']['stock_ids'] : array(0 => 0);

            if (!empty($exist['settings'])) {
                $exist['settings'] = unserialize($exist['settings'], ['allowed_classes' => false]);
            }
            $supplier['settings']['password'] = (!empty($exist['settings']['password']) && $supplier['settings']['password'] == $exist['settings']['password']) ? $supplier['settings']['password'] : base64_encode($supplier['settings']['password']);

            $data = array(
                'id'          => $id,
                'name'        => trim($supplier['name']),
                'description' => $supplier['description'],
                'enable'      => $supplier['enable'] ? 1 : 0,
                'filename'    => $supplier['filename'],
                'settings'    => serialize($supplier['settings']),
                'discounts'   => serialize($discounts),
                'contact_id'  => (int)$supplier['contact_id']
            );
            if (!$id) {
                $id = $sm->insert($data);
            } else {
                $sm->updateById($id, $data);
            }
            if ($id || $supplier['id']) {
                $this->response = $id ? $id : $supplier['id'];
            }
        } else {
            $this->errors = array('Не передано имя поставщика');
        }
    }
}
