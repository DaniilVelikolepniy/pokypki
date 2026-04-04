<?php

class shopKmsuppliersPluginSkuUnbindController extends waJsonController
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $sku_id = waRequest::post('id', false, waRequest::TYPE_INT);
        if ($sku_id) {
            $ss = new shopKmsuppliersPluginSkuModel();
            // one supplier sku - one shop sku
            $exist = $ss->getById($sku_id);
            if ($exist) {
                $result = $ss->updateById(
                    $sku_id,
                    array(
                        'product_sku_id' => 0,
                        'last_update'    => date("Y-m-d H:i:s"),
                    )
                );
                if (!$result) {
//                    $this->errors = 'update error';
                    $this->errors = 'Ошибка обновления таблицы sku';
                }
            } else {
//                $this->errors = 'no supplier sku with such id';
                $this->errors = 'Нет поставщика с таким идентификтором';
            }
        } else {
//            $this->errors = 'no ids';
            $this->errors = 'Не передано идентификаторов';
        }
    }
}
