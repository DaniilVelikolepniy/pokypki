<?php

class shopKmsuppliersPluginNewImportPrepareListener
{
    public function handle()
    {
        try {
            $deleteOldImportsDays = (new shopKmsuppliersPluginSettings())->import_autoremove_days;
            if ($deleteOldImportsDays) {
                (new shopKmsuppliersPluginServiceDeleter())->deleteOlderThan($deleteOldImportsDays);
            }
        } catch (Exception $ex) {
            shopKmsuppliersPluginHelper::log(sprintf('Ошибка удаления старых импортов: %s', $ex->getMessage()));
        }
    }
}
