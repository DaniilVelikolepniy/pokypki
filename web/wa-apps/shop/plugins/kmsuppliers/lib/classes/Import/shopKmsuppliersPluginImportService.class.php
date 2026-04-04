<?php

class shopKmsuppliersPluginImportService
{
    /**
     * @var shopKmsuppliersPluginProduct[]
     */
    private $products;
    /**
     * @var shopKmsuppliersPluginImportLogModel
     */
    private $silm;
    /**
     * @var shopKmsuppliersPluginImportSkusModel
     */
    private $sis;
    /**
     * @var array
     */
    private $product_skus;
    /**
     * @var shopKmsuppliersPluginImportStorage
     */
    private $storage;

    /**
     * @var int размер чанка для артикулов вне импорта
     */
    private $outside_chunk;
    /**
     * @var bool|array идентификаторы складов
     */
    private $stock_ids;

    protected $need_break = false;

    /**
     * shopKmsuppliersPluginImportService constructor.
     *
     * @param $storage shopKmsuppliersPluginImportStorage
     */
    public function __construct($storage)
    {
        $this->storage = $storage;

        $this->silm = new shopKmsuppliersPluginImportLogModel();
        $this->sis = new shopKmsuppliersPluginImportSkusModel();

        $this->outside_chunk = $this->getStorage()->chunk * 2;
        $this->stock_ids = $this->getStorage()->stock_settings['change'] ? $this->getStorage()->stock_settings['ids'] : false;
    }

    /**
     * @return bool
     */
    public function start()
    {
        try {
            if ($this->getStorage()->offset < $this->getStorage()->products_total_count) {
                $this->saveInsideImportSkus();
//            $continue = $this->data['offset'] % 1000 !== 0;
            } else {
                // first step is finished: related skus saved - moving forward: saving last step flag
                if (!$this->getStorage()->finish_step) {
                    shopKmsuppliersPluginHelper::log(
                        "Import #{$this->getStorage()->import_id}. Trying to save skus not affected in this import",
                        false
                    );
                    $sil = new shopKmsuppliersPluginImportLogModel();
                    $this->getStorage()->out_sku_total_count = $sil->countOutsideImportLogProducts(
                        $this->getStorage()->import_id,
                        $this->stock_ids
                    );
                    $this->getStorage()->finish_step = true;
                    $this->need_break = true;
                } else {
                    $this->need_break = false;
                    $this->saveOutsideImportSkus();
//                $continue = $this->data['out_sku_offset'] % 1000 !== 0;
                }
            }
        } catch (waException $ex) {
            $this->getStorage()->errors = $ex->getMessage();
            shopKmsuppliersPluginHelper::log(
                "Import #{$this->getStorage()->import_id}. Error: " . $ex->getMessage() . PHP_EOL . $ex->getFullTraceAsString(),
                false
            );
            return false;
        }
        return true;
    }

    /**
     * Проверяет всё ли закончилось
     * @return bool
     */
    public function ready()
    {
        return $this->getStorage()->offset >= $this->getStorage()->products_total_count &&
            $this->getStorage()->finish_step &&
            $this->getStorage()->out_sku_offset >= $this->getStorage()->out_sku_total_count;
    }

    /**
     * @return shopKmsuppliersPluginImportStorage
     */
    public function getStorage()
    {
        return $this->storage;
    }

    /**
     * @param $compare
     * @param $choose_supplier
     *
     * @return bool
     */
    private function chooseSupplier($compare, &$choose_supplier)
    {
        if ($compare && $compare < $choose_supplier[$this->getStorage()->getSA()->supplier_choose]) {
            $choose_supplier[$this->getStorage()->getSA()->supplier_choose] = $compare;

            return true;
        }

        return false;
    }

    /**
     * @param $sku array
     *
     * @return bool
     */
    private function somethingChanged($sku)
    {
        $current_counts = null;
        foreach ($sku['current_counts'] as $item) {
            if ($item !== null) {
                $current_counts += $item;
            } else {
                $current_counts = null;
                break;
            }
        }

//        waLog::log(
//            sprintf(
//                "sku: %s\ncurrent_counts: %s\nunactive settings: %s\n",
//                print_r($sku, 1),
//                $current_counts,
//                print_r($this->getStorage()->getSU(), 1)
//            ),
//            'somethingChanged'
//        );

        return ($this->getStorage()->getSU()->zero_count && ($current_counts > 0 || $current_counts === null)) /* if change sku stock count AND and old value is not zero OR */
            || ($this->getStorage()->getSU()->zero_price && $sku['current_price'] > 0) /* if change sku price AND and old value is not zero OR */
            || ($this->getStorage()->getSU()->unavailable && $sku['current_available'] > 0) /* if change sku availability AND and old value is not zero OR */
            || ($this->getStorage()->getSU()->hide_product && $sku['current_status'] > 0); /* if change sku stock count OR and old value is not zero OR */
//                || (($this->data->US->unavailable || $this->data->US->zero_count || $this->data->US->zero_price) && $sku['product_sku_id'] == $sku['default_sku_id'])

    }

    /**
     * Здесь мы сохраняем артикулы, которых не было в прайс листах, но в зависимости от настроек для них
     * что-то должно поменяться (однулиться цена или количество, скрыться из каталога и тд). Причем,
     * например если артикул уже имеет нулевую цену, то нет смысла его сохранять, так как цена не изменится.
     *
     * Save to temp table current import data
     *
     * @throws waException
     */
    protected function saveOutsideImportSkus()
    {
        shopKmsuppliersPlugin::printPerformanceLog(__METHOD__);

        $this->product_skus = $this->silm->getOutsideImportLogProducts2(
            $this->getStorage()->import_id,
            $this->stock_ids,
            $this->getStorage()->out_sku_offset,
            $this->outside_chunk
        );
        shopKmsuppliersPluginHelper::log(
            "Unactive skus count: " . count($this->product_skus),
            $this->getStorage()->detailed_log_filename ?: false
        );

        shopKmsuppliersPlugin::printPerformanceLog(__METHOD__);

        $result = array();
        $unactiveSkusType = $this->getStorage()->getSU()->type;

        foreach ($this->product_skus as $sku) {
            // based on unactive skus settings
            if ($this->somethingChanged($sku)) {
                if ($unactiveSkusType != shopKmsuppliersPluginSettingsUnactive::SKUS_ALL) {
                    // если в настройках стоит только связанные артикулы с артикулами поставщиков
                    // shopKmsuppliersPluginSettingsUnactive::SKUS_BINDED_WITH_SUPPLIERS
                    // но у этого артикула нет ни одного ВКЛЮЧЕННОГО и НЕ УДАЛЕНОГО связанного поставщика
                    // - пропускаем его - он НЕ неактивный
                    $activeSuppliers = [];
                    foreach ($sku['suppliers'] as $supplierId => $supplierEnabledAndNotDeleted) {
                        if ($supplierEnabledAndNotDeleted) {
                            $activeSuppliers[] = $supplierId;
                        }
                    }

                    if (!$activeSuppliers) {
                        continue;
                    }

                    // если в настройках стоит только связанные артикулы с артикулами поставщиков из текущего импорта
                    // или все ВКЛЮЧЕННЫЕ и НЕ УДАЛЕНЫЕ связанные поставщики не участвовали в импорта
                    // - пропускаем его - он НЕ неактивный
                    if ($unactiveSkusType == shopKmsuppliersPluginSettingsUnactive::SKUS_BINDED_WITH_THIS_IMPORT_SUPPLIERS
                        && !array_intersect($activeSuppliers, $this->getStorage()->supplier_ids)) {
                        continue;
                    }
                }

                // ИЛИ по-умолчанию все артикула магазина, включая даже несвязанные с артикулами поставщиков
                $result[] = array(
                    'import_id'              => $this->getStorage()->import_id,
                    'product_sku_id'         => $sku['product_sku_id'],
                    'supplier_sku_id'        => 0,
                    'markup_rule_id'         => null,
                    'current_purchase_price' => $sku['current_purchase_price'],
                    'current_price'          => $sku['current_price'],
                    'current_count'          => $sku['current_count'],
                    'current_counts'         => json_encode($sku['current_counts']),
                    'current_available'      => (int)$sku['current_available'],
                    'current_status'         => (int)$sku['current_status'],
                    'current_default'        => ($sku['product_sku_id'] == $sku['default_sku_id']) ? 1 : 0,
                    'justrelated'            => 0,
                    'ignore'                 => 0,
                );
            }
        }

        if ($result) {
            if ($this->getStorage()->settings->use_custom_events) {
                $eventData = [
                    'step'    => 'save_out_skus',
                    'skus'    => &$result,
                    'process' => $this,
                ];
                wa()->event('kmsuppliers.import_step', $eventData);
            }

            $this->silm->multipleInsert($result);
        }

        if (!$this->product_skus) {
            $this->getStorage()->out_sku_offset = $this->getStorage()->out_sku_total_count;
        }

        shopKmsuppliersPluginHelper::log(
            sprintf(
                'Import #%s. Saved unactive skus: %s, start %s, from %s, chunk %s',
                $this->getStorage()->import_id,
                count($result),
                $this->getStorage()->out_sku_total_count,
                $this->getStorage()->out_sku_offset,
                $this->outside_chunk
            ),
            false
        );

        $this->getStorage()->setOutSkuOffset($this->outside_chunk);

        unset($this->product_skus);

        shopKmsuppliersPlugin::printPerformanceLog(__METHOD__);
    }

    protected function saveInsideImportSkus()
    {
        shopKmsuppliersPluginHelper::log(
            sprintf(
                'Import #%s. Start: %s. From: %s. Chunk: %s.',
                $this->getStorage()->import_id,
                $this->getStorage()->offset,
                $this->getStorage()->products_total_count,
                $this->getStorage()->chunk
            ),
            false
        );

        $memory_a = memory_get_usage(false);
        $time_a = time();

        // create products with extended options
        $this->products = (new shopKmsuppliersPluginProduct([]))->generate(
            $this->getStorage()->supplier_ids,
            $this->getStorage()->stocks,
            false,
            $this->getStorage()->offset,
            $this->getStorage()->chunk,
            $this->getStorage()->import_id
        );

        $memory_b = memory_get_usage(false);
        $time_b = time();

        shopKmsuppliersPluginHelper::log(
            "Import #{$this->getStorage()->import_id}. End products generating: "
            . (($memory_b - $memory_a) / 1024) . " Kb / "
            . date('s', $time_b - $time_a) . " sec / "
            . count($this->products),
            false
        );

        $insert_ar_log = array();
        $insert_ar_ssku = array();

        if ($this->products) { // save data from current import to import log

            shopKmsuppliersPluginHelper::log("\n\nForeach generated product", $this->getStorage()->detailed_log_filename);
            // for each product
            foreach ($this->products as $id => $product) {
                /* @var $product shopKmsuppliersPluginProduct */

                // will calculate purchase price for every related suppliers sku
                foreach ($product->sku as $sku_id => $sku_val) {
                    // save previous sku data
                    $default_sku_id = $product->default_sku_id;
                    $insert_ar_log[$sku_id] = array(
                        'import_id'              => $this->getStorage()->import_id,
                        'product_sku_id'         => $sku_id,
                        'current_purchase_price' => $sku_val['purchase_price'],
                        'current_price'          => $sku_val['price'],
                        'current_count'          => $sku_val['count'],
                        'current_counts'         => json_encode($sku_val['count_stocks']),
                        'current_available'      => $sku_val['available'],
                        'current_status'         => $product->status,
                        'current_default'        => ($default_sku_id == $sku_id) ? 1 : 0,
                        'other_fields'           => json_encode($sku_val['other_fields']),
                    );

                    // getting purchase price, count, price from each matched supplier for further compare and choose the best one
                    foreach ($sku_val['supplier_sku'] as $supplier_sku_id => $supplier_sku_val) {
                        $sku_supplier = $this->getStorage()->all_sup[$supplier_sku_val['supplier_id']];

                        $purchase_markup = !empty($sku_supplier['settings']['purchase_markup'])
                            ? (1 + (float)$sku_supplier['settings']['purchase_markup'] / 100)
                            : 1;
                        $cur_discount = !empty($sku_supplier['discounts'][$supplier_sku_val['group']])
                            ? (1 - (float)$sku_supplier['discounts'][$supplier_sku_val['group']] / 100)
                            : (!empty($sku_supplier['settings']['discount'])
                                ? (1 - (float)$sku_supplier['settings']['discount'] / 100)
                                : 1);
//                            $supplier_sku_val['purchase_price'] = $supplier_sku_val['price'] * $cur_discount;
                        $product->saveSupplierSkuPurchasePrice(
                            $sku_id,
                            $supplier_sku_id,
                            $supplier_sku_val['price'] * $cur_discount * $purchase_markup
                        );
                    }
                }

                // each product can have several sku
                // each sku can have personal markup
                $product->getMarkups(
                    $this->getStorage()->default_markup,
                    $this->getStorage()->suppliers_default_markup
                ); // let's get them and store in sku array

                shopKmsuppliersPluginHelper::log(
                    "Product: " . print_r($product, 1),
                    $this->getStorage()->detailed_log_filename
                );

                // now we have all information and can calculate price for each sku based on markups
                foreach ($product->sku as $sku_id => $sku_val) {
                    $chosen_params = array(
                        'supplier_sku' => 0,
                        'markup'       => 0,
                    );
                    $choose_supplier = array(
                        shopKmsuppliersPluginHelper::SUPPLIER_CHOOSE_MAX_DELTA          => PHP_INT_MAX,
                        shopKmsuppliersPluginHelper::SUPPLIER_CHOOSE_MAX_PRICE          => PHP_INT_MAX,
                        shopKmsuppliersPluginHelper::SUPPLIER_CHOOSE_MIN_PURCHASE_PRICE => PHP_INT_MAX,
                        shopKmsuppliersPluginHelper::SUPPLIER_CHOOSE_MIN_PRICE          => PHP_INT_MAX,

                    );
                    // each supplier sku for the given product sku

                    shopKmsuppliersPluginHelper::log(
                        "Product sku: " . $sku_id . " => " . print_r($sku_val, 1),
                        $this->getStorage()->detailed_log_filename
                    );

                    // getting purchase price, count, price from each matched supplier for futher compare and choose the best one
                    foreach ($sku_val['supplier_sku'] as $supplier_sku_id => $supplier_sku_val) {
                        $sku_supplier = $this->getStorage()->all_sup[$supplier_sku_val['supplier_id']];

                        // если включена настройка изменения количества из прайса, то подразумевается, что в соответствующей
                        // ячейке будет количество или пуста - пуста может быть заменена до этого на количество (если есть соответствующее правило ":100"),
                        // но может и нет - тогда воспринимаем этого как бесконечность (null)
                        $count = $this->getStorage()->change_count ? ($supplier_sku_val['count'] === '' ? null : $supplier_sku_val['count']) : null;
                        $settings_for_price_calculation = [
                            'apply_markup_to_primary_price' => !empty($sku_supplier['settings']['advanced']['apply_markup_to_primary_price']),
                            //                                'use_markup_with_primary_price' => isset($sku_supplier['settings']['advanced']['use_markup_with_primary_price']) ? true : false,
                            'use_markup_with_primary_price' => false,
                            'use_price_with_markup_if_bigger_than_prices_price' => !empty($sku_supplier['settings']['advanced']['use_price_with_markup_if_bigger_than_prices_price']),
                            'primary_price' => $supplier_sku_val['other_fields']['primary_price'] ?? 0,
                            'old_price' => $supplier_sku_val['other_fields']['old_price'] ?? 0,
                            'settings' => $sku_supplier['settings'],
                        ];
                        $used_markup = 0;
                        $price = $product->calculatePriceWithMarkup(
                            $sku_id,
                            $supplier_sku_id,
                            $sku_val['supplier_sku'][$supplier_sku_id]['purchase_price'],
                            $used_markup,
                            $settings_for_price_calculation
                        );

                        // todo: ?? krivoboko
                        if (!empty($sku_supplier['settings']['column_count']) /* если в настройках поставщика указан столбец с количеством */
                            && !empty($this->getStorage()->getSA()->supplier_choose_zero_count) /* в общих настройках стоит "Не выбирать поставщика, если в прайс-листе количество = 0" */
                            && (!$supplier_sku_val['count'] && $supplier_sku_val['count'] !== null) /* в прайсе не было указано количество или кол-во=0 */
                        ) { // пропускаем такой артикул
                        } else {
                            // сразу выберем первого поставщика - таким образом избавимся от ситуации когда почему-то не выбран ни один постащик
                            // a если поставщик один в принципе, то и выбирать не приходится - берем его
                            if (!$chosen_params['supplier_sku']) {
                                $chosen_params = array(
                                    'supplier_sku' => $supplier_sku_id,
                                    'markup'       => $used_markup,
                                );
                            }
                            // если у артикула больше 1 поставщика - тогда уже смотрим настройки и цены закупки
                            if (count($sku_val['supplier_sku']) > 1) {
                                switch ($this->getStorage()->getSA()->supplier_choose) {
                                    case shopKmsuppliersPluginHelper::SUPPLIER_CHOOSE_MAX_PRICE:
                                        $to_compare = -$price;
                                        break;
                                    case shopKmsuppliersPluginHelper::SUPPLIER_CHOOSE_MIN_PRICE:
                                        $to_compare = $price;
                                        break;
                                    case shopKmsuppliersPluginHelper::SUPPLIER_CHOOSE_MIN_PURCHASE_PRICE:
                                        $to_compare = $sku_val['supplier_sku'][$supplier_sku_id]['purchase_price'];
                                        break;
                                    case shopKmsuppliersPluginHelper::SUPPLIER_CHOOSE_MAX_DELTA:
                                    default:
                                        $to_compare = -($price - $sku_val['supplier_sku'][$supplier_sku_id]['purchase_price']);
                                        break;
                                }
                                // если указано не использовать поставщика - то пропустим
                                // иначе сравним че как
                                if (empty($sku_supplier['settings']['notuse'])
                                    && $this->chooseSupplier(
                                        $to_compare,
                                        $choose_supplier
                                    )) {
                                    $chosen_params = array(
                                        'supplier_sku' => $supplier_sku_id,
                                        'markup'       => $used_markup,
                                    );
                                }
                            }

//                        if ($price) { todo: ??
                            // save sku for each matched supplier with calculated purchase price, price & count
                            $insert_ar_ssku[$supplier_sku_id] = array(
                                'import_id'       => $this->getStorage()->import_id,
                                'product_sku_id'  => $sku_id,
                                'supplier_sku_id' => $supplier_sku_id,
                                'purchase_price'  => $sku_val['supplier_sku'][$supplier_sku_id]['purchase_price'],
                                'price'           => $price,
                                'count'           => $count,
                                'default_sku'     => 0,
                                'markup_id'       => $used_markup,
                                'other_fields'    => json_encode($sku_val['supplier_sku'][$supplier_sku_id]['other_fields']),
                            );
                            shopKmsuppliersPluginHelper::log(
                                "Supplier sku with calculated price/count: " . print_r($insert_ar_ssku[$supplier_sku_id],
                                    1),
                                $this->getStorage()->detailed_log_filename
                            );
//                        }
                        }
                    }
                    // if no supplier was chosen
                    if (!$chosen_params['supplier_sku']) {
                        unset($insert_ar_log[$sku_id]);
                    } else {
                        $insert_ar_log[$sku_id]['markup_rule_id'] = $chosen_params['markup'];
                        $insert_ar_log[$sku_id]['supplier_sku_id'] = $chosen_params['supplier_sku'];
                    }
                }

                // надо проверить есть ли в оставленных артикула артикул по-умолчанию
                if (!isset($insert_ar_log[$product->default_sku_id])) {
                    // если нет, то значит такой артикул может быть неактивным
                    // и в зависимости от настроек мы может обнулить цену у него
                    // но при этом надо тогда поменять артикул товара по-умолчанию
                    // пусть это будет первый из списка.. пока что
                    $this->product_skus = $product->sku;
                    $sku_default_id = reset($this->product_skus);
                    $sku_default_id = reset($sku_default_id['supplier_sku']);
                    if (isset($insert_ar_ssku[$sku_default_id['id']])) {
                        $insert_ar_ssku[$sku_default_id['id']]['default_sku'] = 1;
                    }
                }

                $this->getStorage()->setOffset();
            }

            if ($this->getStorage()->settings->use_custom_events) {
                $eventData = [
                    'step'             => 'save_in_skus',
                    'data_import_log'  => $insert_ar_log,
                    'data_import_skus' => $insert_ar_ssku,
                    'process'          => $this
                ];
                wa()->event('kmsuppliers.import_step', $eventData);
            }

            $time_c = time();
            $memory_c = memory_get_usage(false);

            shopKmsuppliersPluginHelper::log(
                sprintf(
                    'Import #%s. End product processing: %s / %s',
                    $this->getStorage()->import_id,
                    date('s', $time_c - $time_b),
                    $memory_c - $memory_b
                ),
                false
            );
            shopKmsuppliersPluginHelper::log(
                sprintf(
                    'Import #%s. Rows for shop_suppliers_import_log : %s',
                    $this->getStorage()->import_id,
                    count($insert_ar_log)
                ),
                false
            );
            shopKmsuppliersPluginHelper::log(
                "Import #{$this->getStorage()->import_id}. Rows for shop_suppliers_import_skus : " . count($insert_ar_ssku),
                false
            );


            // for history
            try {
                shopKmsuppliersPluginHelper::log(
                    "Import #{$this->getStorage()->import_id}. Trying to save calculated data",
                    false
                );

                if (($updated = $this->silm->multipleInsert(array_values($insert_ar_log)))
                    && ($updated2 = $this->sis->multipleInsert(array_values($insert_ar_ssku)))
                ) {
                    if ($updated instanceof waDbResultInsert) {
                        shopKmsuppliersPluginHelper::log(
                            "Import #{$this->getStorage()->import_id}. Skus affected in this import shop_suppliers_import_log: " . $updated->affectedRows(),
                            false
                        );
                    }
                    if ($updated2 instanceof waDbResultInsert) {
                        shopKmsuppliersPluginHelper::log(
                            "Import #{$this->getStorage()->import_id}. Skus affected in this import shop_suppliers_import_skus: " . $updated2->affectedRows(),
                            false
                        );
                    }
                } else {
//                    $this->errors = 'error insert';
                    $this->getStorage()->errors = 'Ошибка Insert в таблица import_log';
                };

                unset($insert_ar_log, $insert_ar_ssku);
            } catch (waException $e) {
                $this->getStorage()->errors = $e->getMessage();
                shopKmsuppliersPluginHelper::log(
                    "Import #{$this->getStorage()->import_id}. Start: error: " . $e->getMessage(),
                    false
                );
            }
        }

        unset($this->products);
    }

    public function finish()
    {
        (new shopKmsuppliersPluginImportModel())->updateById(
            $this->getStorage()->import_id,
            [
                'status' => shopKmsuppliersPluginImportModel::STATUS_IN_PROGRESS,
                'user_id' => wa()->getEnv() === 'cli' ? -1 : wa()->getUser()->getId(),
            ]
        );

        // save for history
        if ($this->getStorage()->settings->save_full_import_history) {
            $ihm = new shopKmsuppliersPluginImportHistoryModel();
            $ihm->addFromCurrentImport($this->getStorage()->import_id);
        }

        // reset temp table with current prices data
//        $icm = new shopKmsuppliersPluginImportCurrentModel();
//        $icm->resetCurrentImport();

        if ($this->getStorage()->settings->use_custom_events) {
            $eventData = ['process' => $this];
            wa()->event('kmsuppliers.import_finish', $eventData);
        }
    }

    /**
     * @return bool
     */
    public function isNeedBreak()
    {
        return $this->need_break;
    }
}