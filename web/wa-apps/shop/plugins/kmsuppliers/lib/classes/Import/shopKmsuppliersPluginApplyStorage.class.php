<?php

/**
 * @property int                                   $memory_a
 * @property int                                   $time_a
 * @property array                                 $import
 * @property int                                   $import_id
 * @property array                                 $suppliers
 * @property int                                   $total
 * @property int                                   $offset
 * @property int                                   $chunk
 * @property int                                   $timestamp
 * @property int                                   $count
 * @property array                                 $errors
 * @property shopKmsuppliersPluginSettings         $settings
 */
class shopKmsuppliersPluginApplyStorage extends shopKmsuppliersPluginStorage
{
    /**
     * @throws waException
     */
    protected function init()
    {
        // если не передан import - то значит передаются уже готовые данные
        if (!isset($this->import_id)) {
            return;
        }
        $si = new shopKmsuppliersPluginImportModel();
        $this->import = $si->getById($this->import_id);
        if (!$this->import) {
            throw new waException('no import #'.$this->import_id);
        }
        $this->import['suppliers'] = unserialize($this->import['suppliers'], ['allowed_classes' => false]);

        $this->memory_a = memory_get_usage(false);
        $this->time_a = time();

        $supm = new shopKmsuppliersPluginSupplierModel();

        $this->suppliers = $supm->getById($this->import['suppliers']);
        foreach ($this->suppliers as $supplier_id => $supplier) {
            $this->suppliers[$supplier_id]['settings'] = new shopKmsuppliersPluginSupplierSettings($supplier['settings']);
        }

        $sil = new shopKmsuppliersPluginImportLogModel();
        $this->total = $sil->countSkusForSave($this->import['id']);

        $this->settings = new shopKmsuppliersPluginSettings($this->import['id']);

        $this->offset = 0;
        $this->chunk = ceil($this->total / 60);
        $this->chunk = $this->chunk < 400 ? 400 : $this->chunk;
        $this->chunk = $this->chunk > 1000 ? 1000 : $this->chunk;
//            $this->chunk = 1;
        $this->count = 0;
        $this->timestamp = time();

        unset($this->storage['import_id']);
    }
}
