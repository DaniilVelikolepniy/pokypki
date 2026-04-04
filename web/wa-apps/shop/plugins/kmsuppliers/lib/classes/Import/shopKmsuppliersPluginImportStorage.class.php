<?php

/**
 * Class shopKmsuppliersPluginImportStorage
 *
 * @property int                                   $memory_a
 * @property int                                   $time_a
 * @property int                                   $import_id
 * @property string                                $detailed_log_filename
 * @property array                                 $supplier_ids
 * @property array                                 $suppliers_default_markup
 * @property array                                 $all_sup
 * @property array                                 $stock_settings
 * @property bool                                  $change_count
 * @property array                                 $default_markup
 * @property shopKmsuppliersPluginSettingsActive   $active_settings
 * @property shopKmsuppliersPluginSettingsUnactive $unactive_settings
 * @property int                                   $chunk
 * @property int                                   $step_max_time
 * @property int                                   $offset
 * @property int                                   $products_total_count
 * @property int                                   $articles_total_count
 * @property int                                   $out_sku_offset
 * @property int                                   $out_sku_total_count
 * @property int                                   $timestamp
 * @property bool                                  $finish_step
 * @property int                                   $stocks
 * @property shopKmsuppliersPluginImportModel      $import
 * @property string                                $errors
 * @property shopKmsuppliersPluginSettings         $settings
 */
class shopKmsuppliersPluginImportStorage extends shopKmsuppliersPluginStorage
{
    protected function init()
    {
        // если не передан import - то значит передаются уже готовые данные
        if (!isset($this->import)) {
            return;
        }

        $sm = new shopKmsuppliersPluginSupplierModel();
        $skm = new shopKmsuppliersPluginSkuModel();

        $this->import_id = $this->import['id'];
        $this->settings = new shopKmsuppliersPluginSettings($this->import_id);
        $this->detailed_log_filename = $this->settings->isDetailedLog() ? '-import-' . $this->import_id : '';

        $this->supplier_ids = unserialize($this->import['suppliers'], ['allowed_classes' => false]);

        $this->all_sup = $sm->getEnabled();
        $this->suppliers_default_markup = shopKmsuppliersPluginHelper::getSupplierDefaultMarkup(
            $this->supplier_ids,
            $this->all_sup
        );

        // get import settings
//        $settings = new shopKmsuppliersPluginSettings($this->import_id);

        $this->stock_settings = $this->settings->stockSettings();
        $this->change_count = $this->settings->changeCount();
        $this->default_markup = $this->settings->getDefaultMarkup();

        $this->active_settings = $this->settings->getActiveSkuSettings();
        shopKmsuppliersPluginHelper::log(
            "Active skus settings: " . print_r($this->active_settings, 1),
            $this->detailed_log_filename
        );

        $this->unactive_settings = $this->settings->getUnactiveSkuSettings();
        shopKmsuppliersPluginHelper::log(
            "Unactive skus settings: " . print_r($this->unactive_settings, 1),
            $this->detailed_log_filename
        );

        $this->chunk = $this->settings->chunkSettings();
        $this->step_max_time = $this->settings->getStepMaxTime();
        $this->offset = 0;

        $count = $skm->countProductsInImport($this->supplier_ids, $this->import_id);
        $this->products_total_count = $count['product_count'];
        $this->articles_total_count = $count['articles_count'];
        $this->out_sku_offset = 0;
        $this->out_sku_total_count = 0;
        $this->timestamp = time();
        $this->finish_step = false;

        $this->stocks = array(0 => null);
        $stock_model = new shopStockModel();
        if ($stocks = $stock_model->getAll('id')) {
            $this->stocks = array_combine(array_keys($stocks), array_fill(0, count($stocks), null));
        }

        unset($this->storage['import']);
    }

    public function setOutSkuOffset($chunk = 1)
    {
        if (!isset($this->out_sku_offset)) {
            $this->storage['out_sku_offset'] = 0;
        }
        $this->storage['out_sku_offset'] += $chunk;

        return $this->storage['out_sku_offset'];
    }

    public function setOffset($chunk = 1)
    {
        if (!isset($this->offset)) {
            $this->storage['offset'] = 0;
        }
        $this->storage['offset'] += $chunk;

        return $this->storage['offset'];
    }

    /**
     * @return shopKmsuppliersPluginSettingsUnactive
     */
    public function getSU()
    {
        return $this->storage['unactive_settings'];
    }

    /**
     * @return shopKmsuppliersPluginSettingsActive
     */
    public function getSA()
    {
        return $this->storage['active_settings'];
    }
}