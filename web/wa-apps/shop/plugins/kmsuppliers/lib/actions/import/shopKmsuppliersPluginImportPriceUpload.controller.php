<?php

class shopKmsuppliersPluginImportPriceUploadController extends shopUploadController
{
    protected function save(waRequestFile $file)
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        if ($file->error_code == UPLOAD_ERR_OK) {
            try {
                $path = wa()->getTempPath(sprintf("kmsuppliers/%s/", date('Y-m-d')));
                waFiles::create($path, true);
                $original_name = $file->name;
                $file->moveTo($path . "/" . $original_name);
            } catch (Exception $e) {
                return array(
                    'name' => $file->name,
                    'error' => $e->getMessage()
                );
            }

            $m = new shopKmsuppliersPluginSupplierModel();
            $all_sup = $m->getEnabled();
            $matched_filenames = array();
            foreach ($all_sup as $sup) {
                // TODO: !!!!!
                if (shopKmsuppliersPluginHelper::checkSuppliersPriceFilename($sup, $file->name)) {
                    $matched_filenames[] = $sup['filename'];
                }
            }
            if ($matched_filenames === false || count($matched_filenames) > 1) {
//                waFiles::delete($path . "/" . $original_name, true);
                return array(
                    'error' => 'Больше одного совпадения по названиям',
                    'name' => implode(', ', $matched_filenames),
                    'type' => $file->type,
                    'size' => $file->size,
                );
            }
            $supplier = $m->getByField(array('filename' => reset($matched_filenames), 'enable' => 1, 'delete' => 0));
            if ($supplier) {
                $supplier['name'] = htmlspecialchars($supplier['name']);
                $supplier['data'] = json_decode($supplier['data'], 1);
                // save last upload time
                $supplier['data']['last_upload_date'] = date("Y-m-d", time());
                $m->updateById($supplier['id'], array('data' => json_encode($supplier['data'])));

                $settings = new shopKmsuppliersPluginSettings();
                $detailed_log = $settings->isDetailedLog() ? '-priceupload' : false;
                shopKmsuppliersPluginHelper::log("ImportPriceUpload: price uploaded: " . $file->name . " for supplier " . print_r($supplier, 1), $detailed_log);
                return array(
                    'supplier' => $supplier,
                    'name' => $file->name,
                    'type' => $file->type,
                    'size' => $file->size,
                );
            } else {
//                waFiles::delete($path . "/" . $original_name, true);
                return array(
                    'error' => 'Поставщик не найден',
                    'name' => $file->name,
                    'type' => $file->type,
                    'size' => $file->size,
                );
            }
        }
        return false;
    }
}
