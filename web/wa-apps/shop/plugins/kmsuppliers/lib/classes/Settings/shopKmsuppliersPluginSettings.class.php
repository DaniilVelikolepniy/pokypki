<?php

/**
 * @property integer $feature_id
 * @property integer $autocomplete_feature_id
 * @property integer $chunk
 * @property integer $step_max_time
 * @property integer $update_time
 * @property integer $upload_count
 * @property string  $log
 * @property array   $markup_sort
 * @property array   $stock_ids
 * @property float   $min_markup_percent
 * @property float   $min_markup_rub
 * @property boolean $price_change
 * @property boolean $purchase_price_change
 * @property boolean $save_full_import_history
 * @property array   $exclude_set_id
 * @property string  $mysql_collate
 * @property bool    $product_save_event
 * @property bool    $use_custom_events
 * @property int     $import_autoremove_days
 */
class shopKmsuppliersPluginSettings extends shopKmsuppliersPluginSettingsObject
{
    const SUPPLIER_CHOOSE_MIN_PRICE          = 3;
    const SUPPLIER_CHOOSE_MAX_PRICE          = 2;
    const SUPPLIER_CHOOSE_MIN_PURCHASE_PRICE = 1;
    const SUPPLIER_CHOOSE_MAX_DELTA          = 0;

    /**
     * @var shopKmsuppliersPluginSettingsUnactive
     */
    protected $unactive;

    /**
     * @var shopKmsuppliersPluginSettingsActive
     */
    protected $active;

    /**
     * @var shopKmsuppliersPluginImportSettingsModel
     */
    protected $sis_model;

    /**
     * @var shopFeatureModel
     */
    protected $feature_model;

    /**
     * @var shopSetModel
     */
    protected $set_model;

    /**
     * @var shopStockModel
     */
    protected $stock_model;

    /**
     * @var array
     */
    protected $_stocks;

    /**
     * @var array
     */
    protected $_features;

    /**
     * @var int
     */
    protected $settingsId;

    /**
     * @var array
     */
    protected $cron_job_info;

    /**
     * shopKmsuppliersPluginSettings constructor.
     *
     * @param int $import_id
     *
     * @throws waException
     */
    public function __construct($import_id = 0)
    {
        /** @var shopKmsuppliersPlugin $plugin */
        $plugin = shopKmsuppliersPlugin::getInstance();
        parent::__construct($plugin->getSettings());

        $this->loadSettings($import_id);

        $this->updateData();
    }

    /**
     * @param array $data
     */
    public function updateData($data = [])
    {
        if ($data) {
            parent::updateData($data);
        }

        $this->stock_ids = $this->getFilterStocks($this->stock_ids ? $this->stock_ids : [0]);

        if (!is_array($this->exclude_set_id)) {
            $this->exclude_set_id = [];
        }

        $this->storage['unactive'] = $this->getValueIfExists('unactive', []);
        $this->unactive = new shopKmsuppliersPluginSettingsUnactive(
            is_array($this->storage['unactive']) ? $this->storage['unactive'] : []
        );

        $this->storage['active'] = $this->getValueIfExists('active', []);
        $this->active = new shopKmsuppliersPluginSettingsActive(
            is_array($this->storage['active']) ? $this->storage['active'] : []
        );
    }

    /**
     * @return int
     */
    public function getSettingsId()
    {
        return $this->settingsId;
    }

    /**
     * @param int $settingsId
     *
     * @return $this
     */
    public function setSettingsId($settingsId)
    {
        $this->settingsId = $settingsId;

        return $this;
    }


    /**
     * @return shopKmsuppliersPluginImportSettingsModel
     */
    public function getImportSettingsModel()
    {
        if ($this->sis_model === null) {
            $this->sis_model = new shopKmsuppliersPluginImportSettingsModel();
        }

        return $this->sis_model;
    }

    /**
     * @return shopFeatureModel
     */
    public function getShopFeatureModel()
    {
        if ($this->feature_model === null) {
            $this->feature_model = new shopFeatureModel();
        }

        return $this->feature_model;
    }

    /**
     * @return shopSetModel
     */
    public function getShopSetModel()
    {
        if ($this->set_model === null) {
            $this->set_model = new shopSetModel();
        }

        return $this->set_model;
    }

    /**
     * @return shopStockModel
     */
    public function getShopStockModel()
    {
        if ($this->stock_model === null) {
            $this->stock_model = new shopStockModel();
        }

        return $this->stock_model;
    }


    public function populate($settings)
    {
        foreach ($settings as $name => $setting) {
//            if (array_key_exists($name, $this->storage)) {
            $this->storage[$name] = $setting;
//            }
        }
    }

    public function isBrandFeatureChosen()
    {
        return $this->feature_id;
    }

    /**
     * @return shopKmsuppliersPluginSettingsActive
     */
    public function getActiveSkuSettings()
    {
        return $this->active;
    }

    /**
     * @return shopKmsuppliersPluginSettingsUnactive
     */
    public function getUnactiveSkuSettings()
    {
        return $this->unactive;
    }

    /**
     * todo: actualize
     * Get all plugin settings related to stock.
     * Returns array
     *      ['change']  bool Work with stock or not
     *      ['id']      int Shop stock id
     *      ['use']     bool Update or not products count from suppliers price
     *
     * @return array stock settings
     */
    public function stockSettings()
    {
        return [
            'ids'      => $this->stock_ids,
            'change'   => $this->active->stock_change || $this->unactive->zero_count,
            'use'      => $this->active->stock_usecount,
            'sum'      => $this->active->stock_count_sum,
            'unactive' => $this->unactive,
            'null'     => $this->stock_null,
        ];
    }

    public function isStockChosen()
    {
        return $this->stock_ids ? $this->stock_ids : false;
    }

    /**
     * Change count in stock or not
     *
     * @return bool
     */
    public function changeCount()
    {
        return $this->active->stock_usecount;
    }

    public function isDetailedLog()
    {
        return $this->log ? true : false;
    }

    /**
     * Change count in stock or not
     *
     * @return array
     */
    public function getStockId()
    {
        return $this->stock_ids;
    }

    /**
     * Change price for skus or not
     *
     * @return bool
     */
    public function changePrice()
    {
        return $this->active->price_change;
    }

    /**
     * Hide product from catalog or not
     *
     * @return bool
     */
    public function hideProduct()
    {
        return $this->unactive->hide_product;
    }

    /**
     * Change purchase price for skus or not
     *
     * @return bool
     */
    public function changePurchasePrice()
    {
        return $this->active->purchase_price_change;
    }

    /**
     * @return array
     */
    public function getDefaultMarkup()
    {
        return [
            'percent_markup' => $this->getValueIfExists('min_markup_percent', 0),
            'fix_markup'     => 0,
            'fix_price'      => 0,
            'round'          => 1,
            'round_to'       => 1,
            'allow_lower'    => 0,
            'min_markup'     => $this->getValueIfExists('min_markup_rub', 0),
            'max_markup'     => 0,
        ];
    }

    /**
     * @return array
     */
    public function getSortedMarkups()
    {
        // sort in order stored in settings
//        $app_settings_model = new waAppSettingsModel();

        return array_merge(
            ['sku'],
            $this->storage['markup_sort'],
            ['type', 'default']
        );
    }

    /**
     * @return int
     */
    public function chunkSettings()
    {
        return !empty($this->storage['chunk']) ? $this->storage['chunk'] : 50;
    }

    /**
     * @return int
     */
    public function getStepMaxTime()
    {
        return !empty($this->storage['step_max_time']) ? $this->storage['step_max_time'] : 10;
    }

    /**
     * @return string
     */
    public function getMysqlCollate()
    {
        return !empty($this->storage['mysql_collate']) ? $this->storage['mysql_collate'] : 'utf8_general_ci';
    }

    /**
     * @return string
     */
    public function getProductSaveEvent()
    {
        return !empty($this->storage['product_save_event']) ? 1 : 0;
    }

    /**
     * @return string
     */
    public function getUseCustomEvents()
    {
        return !empty($this->storage['use_custom_events']) ? 1 : 0;
    }

    /**
     * @return array
     */
    public function getExcludeSetId()
    {
        $sets = !empty($this->storage['exclude_set_id']) ? $this->storage['exclude_set_id'] : [];

        if (empty($sets)) {
            return [];
        }

        if (count($sets) === 1 && empty(reset($sets))) {
            return [];
        }

        return $sets;
    }

    public function getShopFeatures()
    {
        if ($this->_features === null) {
            $this->_features = $this->getShopFeatureModel()
                ->select('*')
                ->where('selectable = 1')
                ->order('id DESC')
                ->fetchAll();
        }

        return $this->_features;
    }

    public function getFeatureId()
    {
        $this->storage['feature_id'] = $this->getValueIfExists('feature_id', null);

        if ($this->storage['feature_id'] === null) {
            $feature_id = 0;
            $ids = ['brand', 'manufacturer', 'make'];
            foreach ($this->getShopFeatures() as $f) {
                if (in_array($f['code'], $ids)) {
                    $feature_id = $f['id'];
                    break;
                }
            }

            $this->storage['feature_id'] = $feature_id;
        }

        return $this->storage['feature_id'];
    }

    public function getAutocompleteFeatures()
    {
        $autocomplete_features = $this->getShopFeatureModel()
            ->select('*')
            ->where("selectable = 1 OR type = 'varchar'")
            ->order('id DESC')
            ->fetchAll();

        return $autocomplete_features;
    }

    public function getShopStocks()
    {
        if ($this->_stocks === null) {
            $this->_stocks = $this->getShopStockModel()->getAll('id');
        }

        return $this->_stocks;
    }

    public function getShopStaticSets()
    {
        return $this->getShopSetModel()
            ->select('*')
            ->where('type = '.shopSetModel::TYPE_STATIC)
            ->fetchAll();
    }

    /**
     * @param string $key
     *
     * @return array|mixed|null
     */
    public function getCronJobInfo($key = '')
    {
        if ($this->cron_job_info === null) {
            $this->cron_job_info = shopKmsuppliersPluginHelper::getCronJob();
        }

        if (empty($key)) {
            return $this->cron_job_info;
        }

        if (isset($key, $this->cron_job_info)) {
            return $this->cron_job_info[$key];
        }

        return null;
    }

    public function save()
    {
        if ($this->settingsId) {
            $settings_to_save = $this->prepareData();

            foreach ($settings_to_save as $i => $datum) {
                $settings_to_save[$i]['import_id'] = $this->settingsId;
            }

            $this->getImportSettingsModel()->multipleInsert($settings_to_save);
        }
    }

    public function delete()
    {
        if ($this->settingsId) {
            $this->getImportSettingsModel()->deleteByField(['import_id' => $this->settingsId]);
        }
    }

    /**
     * @return array
     */
    protected function prepareData()
    {
        $settings_to_save = [];

        foreach ($this->storage as $name => $value) {
            switch (true) {
                case is_array($value):
                    $value = json_encode($value);

                    break;

                case is_bool($value):
                case wa_is_int($value):
                    $value = (int)$value;

                    break;
            }

            $settings_to_save[] = [
                'name'  => $name,
                'value' => $value,
            ];
        }

        return $settings_to_save;
    }

    /**
     * @param int $import_id
     */
    protected function loadSettings($import_id)
    {
        if ($import_id) {
            $this->settingsId = $import_id;
            $this->loadByImportId();
        }
    }

    protected function jsonDecode($value)
    {
        if (wa_is_int($value)) {
            return $value + 0;
        }

        if (is_string($value) && in_array(mb_substr($value, 0, 1), ['[', '{'])) {
            return json_decode($value, true);
        }

        return $value;
    }

    private function loadByImportId()
    {
        // перезапишем настройками конкретного импорта
        $settings = $this->getImportSettingsModel()->getByField(
            [
                'import_id' => $this->settingsId,
            ],
            true
        );

        foreach ($settings as $setting) {
            $this->storage[$setting['name']] = $this->jsonDecode($setting['value']);
        }
    }

    private function getFilterStocks($stock_ids)
    {
        $this->getShopStocks();

        foreach ($stock_ids as $i => $stock_id) {
            if ($stock_id && !isset($this->_stocks[$stock_id])) {
                unset($stock_ids[$i]);
            }
        }

        return array_unique($stock_ids);
    }

    private function getValueIfExists($key, $default)
    {
        if (!array_key_exists($key, $this->storage)) {
            return $default;
        }

        return $this->storage[$key];
    }

    /**
     * @return int
     */
    public function getImportAutoremoveDays()
    {
        return !empty($this->storage['import_autoremove_days']) ? $this->storage['import_autoremove_days'] : 0;
    }
}
