<?php

class shopKmsuppliersPluginSkuClearController extends waJsonController
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $id = waRequest::post('id', 0, waRequest::TYPE_INT);

        if ($id) {
            // delete from import sku table
//            $import_sku_model = new shopKmsuppliersPluginImportSkusModel();
//            $import_sku_model->deleteAllSuppliersSkus($id);


// will not delete import related data
            // delete from import log table
//            $import_log_model = new shopKmsuppliersPluginImportLogModel();
//            $import_log_model->deleteAllSuppliersSkus($id);

            //delete from suppliers sku table
            $sku_model = new shopKmsuppliersPluginSkuModel();
            $sku_model->deleteByField('supplier_id', $id);
        } else {
//            $this->errors = 'no id';
            $this->errors = 'Не передано идентификтора';
        }
    }
}
