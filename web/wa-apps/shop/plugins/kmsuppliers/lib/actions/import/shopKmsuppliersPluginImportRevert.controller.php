<?php

/**
 * Class shopKmsuppliersPluginImportRevertController
 */
class shopKmsuppliersPluginImportRevertController extends shopKmsuppliersPluginSaveRevert
{
    protected function initStart()
    {
        shopKmsuppliersPluginHelper::log(
            "Import #{$this->import_id}. ===== NEW REVERT =====",
            false
        );
    }

    protected function initEnd()
    {
        shopKmsuppliersPluginHelper::log(
            "Import #{$this->import_id}. Will Revert: skus: " . $this->data['total'],
            false
        );
    }

    /**
     * @param shopKmsuppliersPluginApplyStorage $storage
     *
     * @return shopKmsuppliersPluginImportRevert
     */
    protected function getProcessService($storage)
    {
        return new shopKmsuppliersPluginImportRevert($storage);
    }
}
