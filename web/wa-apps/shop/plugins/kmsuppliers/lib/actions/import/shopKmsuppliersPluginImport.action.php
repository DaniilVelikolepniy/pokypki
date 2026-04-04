<?php

/**
 * Created by PhpStorm.
 * User: kirillmaramygin
 * Date: 25/02/15
 * Time: 15:26
 */
class shopKmsuppliersPluginImportAction extends waViewAction
{
    private $all_stocks;
    /** @var  shopKmsuppliersPluginSettings */
    private $settings;
    private $stock_settings;
    private $supplier_stock_settings;

    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $import_id = waRequest::request('id', false);
        if (!$import_id) {
            $this->view->assign('errors', 'Импорт не найден');
            return;
        }
        $skus_type = waRequest::request('skus', 'related');
        // Parameters for the list
        $search = urldecode(waRequest::request('search'));
        $start = waRequest::request('start', 0, 'int');
        $limit = waRequest::request('records', 50, 'int');
        $filter = json_decode(waRequest::request('filter', ''), true);
        $total_rows = true;

        $sim = new shopKmsuppliersPluginImportModel();
        $ssm = new shopStockModel();
        $import = $sim->getById($import_id);
        if (!$import) {
            $this->view->assign('errors', 'Импорт не найден');
            return;
        }
        $this->settings = new shopKmsuppliersPluginSettings($import_id);

        $stock_id = $this->settings->getStockId();
        $stock = false;
        if ($stock_id) {
            $stock = $ssm->getById($stock_id);
        }
        if ($stock) {
            $stock_names = array();
            foreach ($stock as $stck) {
                $stock_names[$stck['id']] = htmlspecialchars($stck['name']);
            }
        } else {
            $stock_names = array('По умолчанию');
        }

        $this->all_stocks = $ssm->getAll('id');

        $sm = new shopKmsuppliersPluginSupplierModel();
        $enabled_suppliers = $sm->getEnabled();

        $this->stock_settings = $this->settings->stockSettings();

        foreach ($enabled_suppliers as $enabled_supplier_id => $enabled_supplier) {
            $sup_set = $enabled_supplier['settings'];
            $this->supplier_stock_settings[$enabled_supplier_id]['ids'] = !empty($sup_set['stock_ids']) ? $sup_set['stock_ids'] : (!empty($this->stock_settings['ids']) ? $this->stock_settings['ids'] : array(0));
            $this->supplier_stock_settings[$enabled_supplier_id]['distribution'] = !isset($sup_set['stock_distribution']) ? shopKmsuppliersPluginImportSettingsModel::STOCKS_EQUAL : $sup_set['stock_distribution'];
        }


//        $import_log = $sil->getByField('import_id', $import_id);
        $suppliersIds = unserialize($import['suppliers'], ['allowed_classes' => false]);
        $skus = $this->getSkus(
            $import_id,
            $suppliersIds,
            $skus_type,
            $start,
            $limit,
            $search,
            $filter,
            $total_rows
        );
        $this->view->assign('articles', $skus);
        $this->view->assign('import', $import);
        $this->view->assign('settings_active', $this->settings->getActiveSkuSettings());
        $this->view->assign('settings_unactive', $this->settings->getUnactiveSkuSettings());
        $this->view->assign('settings', $this->settings);
        $this->view->assign('stock_name', implode(', ', $stock_names));
        $this->view->assign('stock_ids', $stock_id);
        $this->view->assign('skus', $skus_type);
        $this->view->assign('search_url_append', $search ? $search : '');
        $this->view->assign('search', $search);

        $suppliers = [];
        $sm = new shopKmsuppliersPluginSupplierModel();
        foreach ($suppliersIds as $suppliersId) {
            $splr = $sm->getById($suppliersId);
            $splr['settings'] = new shopKmsuppliersPluginSupplierSettings($splr['settings']);
            $splr['data'] = json_decode($splr['data'], 1);
            $suppliers[$suppliersId] = $splr;
        }

        $this->view->assign('suppliers', $suppliers);

        shopKmsuppliersPluginHelper::assignPagination($this->view, $start, $limit, $total_rows);
    }

    // todo: лучше бы оно возвращало объекты
    private function getSkus($import_id, $suppliers_ids, $type, $start, $limit, $search, $filter, &$total_rows)
    {
        $ss = new shopKmsuppliersPluginSkuModel();
        $sil = new shopKmsuppliersPluginImportLogModel();

        $result = false;
        switch ($type) {
            case 'excluded':
            case 'unrelated':
                if ($this->settings->save_full_import_history) {
                    $result = $ss->getSuppliersSkusWithHistory($import_id, $suppliers_ids, $type, $start, $limit, $search, $total_rows);
                } else {
                    $result = $ss->getSuppliersSkus($suppliers_ids, $type, $start, $limit, $search, $total_rows);
                }
                break;
            case 'notinimport':
                $result = $sil->getSuppliersSkusNotInImport($import_id, $start, $limit, $search, $total_rows);
                break;
            case 'out':
                $result = $sil->getImportLogOutSkus($import_id, $start, $limit, $search, $filter, $total_rows);

                foreach ($result as $sku_id => $sku) {
                    $result[$sku_id]['product_sku_current_counts'] = json_decode($sku['product_sku_current_counts'], true);
                    foreach ($result[$sku_id]['product_sku_current_counts'] as $sku_stock_id => $sku_stock_count) {
                        // для неактивных артикулов мы смотрим только на общие настройки складов
                        if (in_array($sku_stock_id, $this->stock_settings['ids'])) {
                            $result[$sku_id]['product_sku_current_counts'][$sku_stock_id] = array(
                                'name'  =>  isset($this->all_stocks[$sku_stock_id]) ? $this->all_stocks[$sku_stock_id]['name'] : "Склад",
                                'count' => $sku_stock_count,
                            );
                        }
                    }
                    if (in_array(0, $this->stock_settings['ids'])) {
                        // если вдруг не выбрано складов в общих настройках - нужно для отображения что будет изменено общее количество
                        $result[$sku_id]['product_sku_current_counts'][0] = array(
                            'name'  => 'Количество',
                            'count' => $sku['product_sku_current_count'],
                        );
                    }
                }
                break;
            case 'related':
                $result = $sil->getImportLogSkus($import_id, $start, $limit, $search, $filter, $total_rows);

                foreach ($result as $sku_id => $sku) {
                    $result[$sku_id]['supsku'] = &$result[$sku_id]['supplier_skus'][$result[$sku_id]['supplier_sku_id']];
//                    $result[$sku_id]['product_sku_current_counts'] = $this->getSkuStocks(
//                        $sku['product_sku_current_count'],
//                        json_decode($sku['product_sku_current_counts'], true),
//                        $sku['supplier_skus'][$sku['supplier_sku_id']]['supplier_id']
//                    );
//                    foreach ($result[$sku_id]['product_sku_current_counts'] as $sku_stock_id => $sku_stock_count) {
//                        $result[$sku_id]['product_sku_current_count'][$sku_stock_id] = array(
//                            'name'  => isset($this->all_stocks[$sku_stock_id]) ? $this->all_stocks[$sku_stock_id]['name'] : "Склад",
//                            'count' => $sku_stock_count,
//                        );
//                    }
//                    // если вдруг для поставщика не выбрано складов - нужно для отображения что будет изменено общее количество
//                    $result[$sku_id]['product_sku_current_count'][0] = array(
//                        'name'  => "Количество",
//                        'count' => $sku['product_sku_current_count'],
//                    );
                    $product_current_count = json_decode($sku['product_sku_current_counts'], true);
                    foreach ($sku['supplier_skus'] as $supplier_sku_id => $supplier_sku) {
                        $result[$sku_id]['supplier_skus'][$supplier_sku_id]['counts'] = $this->getSkuStocks(
                            $sku['product_sku_current_count'],
                            $product_current_count,
                            $supplier_sku['supplier_id'],
                            $supplier_sku['product_sku_count']
                        );
//                        $result[$sku_id]['supplier_skus'][$supplier_sku_id]['stock_ids'] = $this->supplier_stock_settings[$supplier_sku['supplier_id']];
                    }
                }
        }
        return $result;
    }

    /**
     * @param $count int
     * @param $count_stocks array
     * @param $supplier_stocks array
     */
    private function getSkuStocks($count, $count_stocks, $supplier_id, $supplier_count)
    {
        if (!isset($this->supplier_stock_settings[$supplier_id])) {
            return array();
        }
        $stocks_info = array();
        $supplier_stock = $this->supplier_stock_settings[$supplier_id];

        $total_stocks = count($supplier_stock['ids']);
        $per_stock = round($supplier_count / $total_stocks);

        foreach ($supplier_stock['ids'] as $supplier_stock_id) {
            if ($supplier_stock_id == 0) { /* если для выбранного поставщика не выбран склад - то есть меняется общее количество */
                $stocks_info[$supplier_stock_id] = array(
                    'name'           => 'Количество',
                    'count'          => $count,
                    'supplier_count' => $supplier_count,
                );
            } elseif (array_key_exists($supplier_stock_id, $count_stocks)) {
                /* если для выбранного поставщика сохранены склады - то брать их */
                if ($supplier_stock['distribution'] == shopKmsuppliersPluginImportSettingsModel::STOCKS_DISTRIBUTE) {
                    $stocks_info[$supplier_stock_id] = array(
                        'name'           => isset($this->all_stocks[$supplier_stock_id]) ? $this->all_stocks[$supplier_stock_id]['name'] : "Склад",
                        'count'          => $count_stocks[$supplier_stock_id],
                        'supplier_count' => $per_stock,
                    );
                    $supplier_count -= $per_stock;
                } else {
                    $stocks_info[$supplier_stock_id] = array(
                        'name'           => isset($this->all_stocks[$supplier_stock_id]) ? $this->all_stocks[$supplier_stock_id]['name'] : "Склад",
                        'count'          => $count_stocks[$supplier_stock_id],
                        'supplier_count' => $supplier_count,
                    );
                }
            }
        }
        if ($supplier_stock['distribution'] == shopKmsuppliersPluginImportSettingsModel::STOCKS_DISTRIBUTE) {
            $stocks_info[$supplier_stock_id]['supplier_count'] += $supplier_count;
        }
        return $stocks_info;
    }
}
