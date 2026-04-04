<?php

class shopKmsuppliersPluginSkuDeleteController extends waJsonController
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $sku_ids = waRequest::post('id', false);
        if ($sku_ids) {
            if (!is_array($sku_ids)) {
                $sku_ids = array($sku_ids);
            }
            $ss = new shopKmsuppliersPluginSkuModel();
            if (!$ss->deleteUnrelated($sku_ids)) {
                $this->errors = 'Ошибка удаления артикула';
            }
        } else {
            $this->errors = 'Не передано идентификаторов';
        }

    }
}
