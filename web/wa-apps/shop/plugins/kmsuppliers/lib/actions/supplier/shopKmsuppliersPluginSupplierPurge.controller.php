<?php

class shopKmsuppliersPluginSupplierPurgeController extends waJsonController
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $id = waRequest::post('id', false, 'int');
        if ($id) {
            $sm = new shopKmsuppliersPluginSupplierModel();
            $ss = new shopKmsuppliersPluginSkuModel();
            $sil = new shopKmsuppliersPluginImportLogModel();
            $sis = new shopKmsuppliersPluginImportSkusModel();
            $sis->deleteAllSuppliersSkus($id);
            $sil->deleteAllSuppliersSkus($id);
            $ss->deleteAllSuppliersSkus($id);
            $sm->deleteById($id);
        } else {
            $this->errors = array('Не передано идентификатора');
        }
    }
}
