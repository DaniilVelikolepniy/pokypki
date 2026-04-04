<?php

/**
 * Created by PhpStorm.
 * User: kirillmaramygin
 * Date: 05/05/15
 * Time: 14:39
 */
class shopKmsuppliersPluginImportLogIgnoreController extends waJsonController
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $shop_sku_id = waRequest::post('shop_sku_id');
        $import_id = waRequest::post('import_id');
        $ignore = waRequest::post('ignore', 1, waRequest::TYPE_INT);

        $silm = new shopKmsuppliersPluginImportLogModel();
        if ($shop_sku_id && $silm->updateByField(
            array('import_id' => $import_id, 'product_sku_id' => $shop_sku_id),
            array(
                'ignore' => $ignore
            )
        )
        ) {
            $this->response = array('ignore' => !$ignore);//$silm->countRelated($import_id);
        } else {
//            return $this->errors = 'error deleting from current import';
            return $this->errors = 'Ошибка удаления из текущего импорта';
        }
    }
}
