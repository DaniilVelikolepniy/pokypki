<?php

class shopKmsuppliersPluginSkuBindController extends waJsonController
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $data = array();
        $sku_id = waRequest::post('id', false, waRequest::TYPE_INT);
        $shop_sku_id = waRequest::post('shop_sku_id', false, waRequest::TYPE_INT);

        $type = waRequest::post('type', 'Supplier', waRequest::TYPE_STRING_TRIM);
        $method = 'bind' . $type . 'Sku';
        $ss = new shopKmsuppliersPluginSkuModel();
        if (method_exists($ss, $method)) {
            $data = $ss->{$method}($sku_id, $shop_sku_id);
        }
        if (is_array($data)) { // если массив - все ок
            $this->response = $data;
        } else { // иначе вернулся сообщение ошибки (кривовато)
            $this->setError($data);
        }
    }
}
