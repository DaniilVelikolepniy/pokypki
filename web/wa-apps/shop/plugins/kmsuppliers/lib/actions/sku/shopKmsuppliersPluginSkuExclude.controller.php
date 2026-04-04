<?php

class shopKmsuppliersPluginSkuExcludeController extends shopKmsuppliersPluginBaseJsonController
{
    public function execute()
    {
        $sku_id = waRequest::post('id', false);
        if ($sku_id) {
            $ss = new shopKmsuppliersPluginSkuModel();
            $sku = !is_array($sku_id) ? $ss->getById($sku_id) : false;
            $result = $ss->exclude($sku_id, waRequest::post('exclude') ? 1 : 0);
            if (!$result) {
//                    $this->errors = 'update error';
                $this->errors = 'Ошибка обновления таблицы sku';
            } else {
                $this->response = $sku ? ['shop_sku_id' => $sku['product_sku_id']] : 'all excluded';
            }
        } else {
            $this->errors = 'Не передано идентификаторов';
        }
    }
}
