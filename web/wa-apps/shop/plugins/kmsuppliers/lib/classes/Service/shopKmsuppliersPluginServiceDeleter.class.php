<?php

/**
 * Class shopKmsuppliersPluginServiceDeleter
 */
class shopKmsuppliersPluginServiceDeleter
{
    /**
     * @var shopKmsuppliersPluginImportHistoryModel
     */
    protected $importHistoryModel;

    /**
     * @var shopKmsuppliersPluginImportSettingsModel
     */
    protected $importSettingsModel;

    /**
     * @var shopKmsuppliersPluginImportLogModel
     */
    private $importLogModel;

    /**
     * @var shopKmsuppliersPluginImportSkusModel
     */
    private $importSkusModel;

    /**
     * @var shopKmsuppliersPluginImportModel
     */
    private $importModel;

    /**
     * shopKmsuppliersPluginServiceDeleter constructor.
     */
    public function __construct()
    {
        $this->importHistoryModel = new shopKmsuppliersPluginImportHistoryModel();
        $this->importSettingsModel = new shopKmsuppliersPluginImportSettingsModel();
        $this->importLogModel = new shopKmsuppliersPluginImportLogModel();
        $this->importSkusModel = new shopKmsuppliersPluginImportSkusModel();
        $this->importModel = new shopKmsuppliersPluginImportModel();
    }

    /**
     * @param int $id
     *
     * @return bool
     */
    public function deleteImportHistoryData($id)
    {
        $this->importSettingsModel->updateByField(
            [
                'import_id' => $id,
                'name'      => 'save_full_import_history',
            ],
            ['value' => 0]
        );

        return $this->importHistoryModel->deleteByField('import_id', $id);
    }

    /**
     * @param int $id
     *
     * @return mixed
     */
    public function deleteImport($id)
    {
        return $this->importLogModel->deleteByField('import_id', $id)
            && $this->importSkusModel->deleteByField('import_id', $id)
            && $this->deleteImportHistoryData($id)
            && $this->importModel->deleteById($id);
    }

    /**
     * @param int $days
     *
     * @return bool
     * @throws Exception
     */
    public function deleteOlderThan($days)
    {
        $date = (new DateTime())->modify(sprintf('-%d days', $days));

        $oldImports = $this->importModel->where('create_datetime < ?', $date->format('Y-m-d'))->fetchAll();
        foreach ($oldImports as $oldImport) {
            if (!$this->deleteImport($oldImport['id'])) {
                return false;
            }
        }

        return true;
    }
}
