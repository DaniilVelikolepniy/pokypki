<?php

class shopKmsuppliersPluginImportSaveController extends shopKmsuppliersPluginSaveRevert
{
    protected function initStart()
    {
        shopKmsuppliersPluginHelper::log(
            "Import #{$this->import_id}. ===== NEW SAVE =====",
            false
        );
    }

    protected function initEnd()
    {
        shopKmsuppliersPluginHelper::log(
            "Import #{$this->import_id}. Will save: skus: " . $this->data['total'],
            false
        );
    }

    /**
     * @param shopKmsuppliersPluginApplyStorage $storage
     *
     * @return shopKmsuppliersPluginImportSave
     */
    protected function getProcessService($storage)
    {
        return new shopKmsuppliersPluginImportSave($storage);
    }
}
