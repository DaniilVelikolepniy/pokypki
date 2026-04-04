<?php

class shopKmsuppliersPluginImportSave extends shopKmsuppliersPluginApplyService
{
    /**
     * @inheritdoc
     */
    public function start()
    {
        (new shopKmsuppliersPluginImportModel())->updateById(
            $this->getStorage()->import['id'],
            [
                'status' => shopKmsuppliersPluginImportModel::STATUS_SAVE_PROCESSING,
                'user_id' => wa()->getEnv() === 'cli' ? -1 : wa()->getUser()->getId(),
            ]
        );

        shopKmsuppliersPluginHelper::log(
            sprintf(
                "Import #%d. ===== SAVE BEGIN. USED: %d Kb / %s sec =====\n",
                $this->getStorage()->import['id'],
                (memory_get_usage(false) - $this->getStorage()->memory_a) / 1024,
                date('s', time() - $this->getStorage()->time_a)
            ),
            false
        );

        if ($this->getStorage()->settings->use_custom_events) {
            $eventData = ['process' => $this];
            wa()->event('kmsuppliers.save_start', $eventData);
        }

        return true;
    }

    /**
     * @inheritdoc
     */
    public function step()
    {
        shopKmsuppliersPluginHelper::log(sprintf('Import #%d. New step.', $this->getStorage()->import['id']), false);

        $time = [time()];
        $memory = [memory_get_usage(false)];
        // check settings
        /** @var shopKmsuppliersPluginSettings $settings */
        $settings = $this->getStorage()->settings;

        /** @var shopKmsuppliersPluginSettingsActive $active_settings */
        $active_settings = $settings->getActiveSkuSettings();

        $this->skus = $this->sil->getSkusForSave(
            $this->getStorage()->import['id'],
            $this->getStorage()->offset,
            $this->getStorage()->chunk,
            $active_settings->stock_count_sum
        );

        $time[] = time();
        $memory[] = memory_get_usage(false);
        shopKmsuppliersPluginHelper::log(
            sprintf(
                'Import #%d. End fetch data. Got %d skus. %s sec, %s kb',
                $this->getStorage()->import['id'],
                count($this->skus),
                date('s', abs(prev($time) - end($time))),
                abs(prev($memory) - end($memory))/1024
            ),
            false
        );

        if ($this->skus) {
            /** @var shopKmsuppliersPluginSettingsUnactive $unactive_settings */
            $unactive_settings = $settings->getUnactiveSkuSettings();
            $settings_stock_ids = $settings->isStockChosen();
//                $change_pur_price = shopKmsuppliersPluginHelper::changePurchasePrice();
//                $change_price = shopKmsuppliersPluginHelper::changePrice();
//                $hide_product = shopKmsuppliersPluginHelper::hideProduct();

            $next = $this->getStorage()->offset + $this->getStorage()->chunk;
            shopKmsuppliersPluginHelper::log(
                sprintf(
                    'Import #%s. Save %s-%s: begin updating skus ',
                    $this->getStorage()->import['id'],
                    $this->getStorage()->offset,
                    $next
                ),
                false
            );

            foreach ($this->skus as $sku) {
                $this->savedProducts[$sku['product_id']] = $sku['product_id'];

                $data = [];

                // for active skus
                $sku['other_fields'] = json_decode($sku['other_fields'], true);

                if ($sku['supplier_sku_id']) {
                    if ($active_settings->purchase_price_change) {
                        $data['purchase_price'] = $sku['purchase_price'];
                    }

                    if ($active_settings->price_change) {
                        $data['price'] = $sku['price'];
                        if (!empty($sku['other_fields']['old_price']) && $sku['other_fields']['old_price'] > $sku['price']) {
                            $data['compare_price'] = (float)$sku['other_fields']['old_price'];
                        }
                    } else {
                        $data['price'] = $sku['current_price'];
                    }

                    if ($active_settings->stock_change) {
                        // работаем с выбранным артикулом поставщика
                        $count = ''; // empty string = infinity

                        if ($active_settings->stock_usecount) { // if we use count from price
                            $count = ($sku['count'] === null ? '' : $sku['count']); // если был null - значит бесконечность - значит '' (shopProductSkusModel::castStock)
                        }

                        $sku['current_counts'] = json_decode($sku['current_counts'], true);

                        // сначала посчитаем для выбранного поставщика

                        // потом для всех остальных количество по их складам

                        // потом в зависимоти от типа суммирования добавим к складам выбранного
                        // или раскидаем по всем складам, которые были в поставщиках импорта

                        $suppliersInImport = $this->getStorage()->suppliers;
                        $selectedSupplier = $suppliersInImport[$sku['supplier_id']];

                        // посчитаем остатки у выбранного поставщика
                        /** @var shopKmsuppliersPluginSupplierSettings $selectedSupplier['settings'] */
                        $stocksCount = $this->calculateStockCount(
                            $selectedSupplier['settings']->getStockIds(),
                            $count,
                            $selectedSupplier['settings']->getStockDistribution()
                        );

                        /*
                         * суммирование остатков:
                         */
                        if ($active_settings->stock_count_sum) {
                            /** @var array $stocksCountFinal просуммированые остатки поставщика по складам */
                            $stocksCountFinal = [];
                            $suppliersAllStocks = [];
                            $countAllSumm = 0;

                            // посчитаем остатки у всех поставщиков, которые участвовали в импорте (кроме выбранного)
                            // получим массив с данными о количестве на каждом складе
                            if (isset($sku['count_sum']) && is_array($sku['count_sum'])) {
                                foreach ($sku['count_sum'] as $countSupplierId => $countSupplier) {
                                    if (!isset($suppliersInImport[$countSupplierId])) {
                                        continue; // нет такой поставщика в настройках
                                    }

                                    $currentCountSupplier = $suppliersInImport[$countSupplierId];
                                    /** @var shopKmsuppliersPluginSupplierSettings $currentCountSupplier ['settings'] */
                                    if ($currentCountSupplier['settings']->getStockNotSum()) {
                                        continue; // в настройках поставщика включено не суммировать
                                    }

                                    $suppliersAllStocks[$countSupplierId] = $this->calculateStockCount(
                                        $currentCountSupplier['settings']->getStockIds(),
                                        $countSupplier,
                                        $currentCountSupplier['settings']->getStockDistribution()
                                    );
                                }

                                // мержим общее количество $stocksCountFinal и количество выбранного поставщика $stocksCount
//                                $suppliersAllStocks[$selectedSupplier['id']] = $stocksCount;

                                // заранее посчитаем сумму остатков по складам и общую для двух вариантов суммирования
                                foreach ($suppliersAllStocks as $countSupplierId => $countSupplierStocks) {
                                    foreach ($countSupplierStocks as $countSupplierStockId => $countSupplierStockCount) {
                                        if (!array_key_exists($countSupplierStockId, $stocksCountFinal)) {
                                            $stocksCountFinal[$countSupplierStockId] = 0;
                                        }

                                        // если бесконечно, то и ничего + не надо
                                        if (!$this->countIsInfinity($stocksCountFinal[$countSupplierStockId])) {
                                            if ($this->countIsInfinity($countSupplierStockCount)) {
                                                $stocksCountFinal[$countSupplierStockId] = '';
                                            } else {
                                                $stocksCountFinal[$countSupplierStockId] += $countSupplierStockCount;
                                            }
                                        }

                                        if ($this->countIsInfinity($countSupplierStockCount) || $this->countIsInfinity($countAllSumm)) {
                                            $countAllSumm = '';

                                            continue;
                                        }

                                        $countAllSumm += $countSupplierStockCount;
                                    }
                                }
                            }

                            switch ($active_settings->stock_count_sum_type) {
                                case shopKmsuppliersPluginSettingsActive::STOCK_COUNT_SUM_RESPECT_SUPPLIER_STOCK_TYPE:
                                    $stocksCount = $stocksCountFinal;

                                    break;

                                case shopKmsuppliersPluginSettingsActive::STOCK_COUNT_SUM_AS_SELECTED_SUPPLIER_TYPE:
                                default:
                                    $stocksCount = $this->calculateStockCount(
                                        $selectedSupplier['settings']->getStockIds(),
                                        $countAllSumm,
                                        $selectedSupplier['settings']->getStockDistribution()
                                    );

                                    break;
                            }
                        }

                        // если у выбранного поставщика или в результате суммирования остатков других оказалось так,
                        // что есть 0 склад (а 0 склад значит обновление общего количества), то тут уж ничего не поделаешь -
                        // надо обновлять общее количество, так как невозможно обновить общее и отдельно по складам
                        if (isset($stocksCount[0])) {
                            $stocks_count[0] = array_sum($stocksCount);
                            if ($selectedSupplier['settings']->getStockNull()) {
                                // сразу надо удалить информацию о складах, иначе потом она не сохраниться @see shopProductSkusModel::writeOffCount
                                $data['clearStocks'] = $sku;
                            }
                        }

                        // в настройках импорта установлено прибавление и у текущего поставщика тоже
                        if ($active_settings->stock_add_count && $selectedSupplier['settings']->getStockAddCount()) {
                            foreach ($stocksCount as $stockId => $stocksCnt) {
                                if (!isset($sku['current_counts'][$stockId])) {
                                    $stocksCount[$stockId] += $sku['current_count'];
                                } else {
                                    $stocksCount[$stockId] += $sku['current_counts'][$stockId];
                                }
                            }
                        }

                        $data['stock'] = $stocksCount;
                    }
                    if ($active_settings->available) {
                        $data['available'] = 1;
                    }
                    if ($active_settings->show_product) {
                        $this->show_products[$sku['product_id']] = $sku['product_id'];
                    }
                } else {
                    if ($unactive_settings->zero_price) {
                        $data['price'] = 0;
                    } else {
                        $data['price'] = $sku['current_price'];
                    }
                    if ($unactive_settings->zero_count) {
                        $sku['current_counts'] = json_decode($sku['current_counts'], true);

                        if (empty($settings_stock_ids)) { /* если в настройках не сохранены склады по-умолчанию - обнуляем общее количество */
                            $stocks_count = [0 => 0];
                            if (!empty($this->getStorage()->suppliers[$sku['supplier_id']]['settings']['stock_null'])) {
                                // сразу надо удалить информацию о складах, иначе потом она не сохраниться @see shopProductSkusModel::writeOffCount
                                $data['clearStocks'] = $sku;
                            }
                        } else { /* иначе обновим склады из настроек по-умолчанию */
                            $stocks_count = array_combine(
                                array_values($settings_stock_ids),
                                array_fill(0, count($settings_stock_ids), 0)
                            );
                        }
                        $data['stock'] = $stocks_count;
                    }

                    if ($unactive_settings->unavailable) {
                        $data['available'] = 0;
                    }
                    if ($unactive_settings->hide_product) {
                        $this->hide_products[$sku['product_id']] = $sku['product_id'];
                    }
                }
                // если мы обнуляем артикул, то может так оказаться что скроется артикул по-умолчанию
                // тогда надо выбрать новый
                if ($sku['default_sku']
                    && ($unactive_settings->zero_count
                        || $unactive_settings->zero_price
                        || $unactive_settings->unavailable)
                ) {
                    $this->default_products[$sku['product_id']] = ['sku_id' => $sku['product_sku_id']];
                }

                if ($data) {
                    $this->update_data[$sku['product_sku_id']] = $data;
                }
            }

            $time[] = time();
            $memory[] = memory_get_usage(false);
            shopKmsuppliersPluginHelper::log(
                sprintf(
                    'Import #%d. End process data. %s sec, %s kb',
                    $this->getStorage()->import['id'],
                    date('s', abs(prev($time) - end($time))),
                    abs(prev($memory) - end($memory))/1024
                ),
                false
            );

            if ($this->getStorage()->settings->use_custom_events) {
                $eventData = ['process' => $this];
                wa()->event('kmsuppliers.save_step', $eventData);

                $time[] = time();
                $memory[] = memory_get_usage(false);
                shopKmsuppliersPluginHelper::log(
                    sprintf(
                        'Import #%d. Custom events kmsuppliers.save_step done. %s sec, %s kb',
                        $this->getStorage()->import['id'],
                        date('s', abs(prev($time) - end($time))),
                        abs(prev($memory) - end($memory))/1024
                    ),
                    false
                );
            }

            foreach ($this->update_data as $skuId => $updateDatum) {
                if (isset($updateDatum['clearStocks'])) {
                    $this->clearStocks($updateDatum['clearStocks']);

                    unset($this->update_data[$skuId]['clearStocks']);
                }

                try {
                    if ($this->sskum->update($skuId, $updateDatum)) {
//                        $this->getStorage()->ok[] = $sku['product_sku_id'];
                    } else {
//                        $this->getStorage()->error[] = $sku['product_sku_id'];
                    }
                } catch (waException $waException) {
                    shopKmsuppliersPluginHelper::log(sprintf('Error on save sku %d', $skuId), false);
                    shopKmsuppliersPluginHelper::log(print_r($updateDatum, 1), false);
                    shopKmsuppliersPluginHelper::log($waException->getMessage(), false);
                    shopKmsuppliersPluginHelper::log($waException->getTraceAsString(), false);
                }

                $this->getStorage()->count++;
            }

            $time[] = time();
            $memory[] = memory_get_usage(false);
            shopKmsuppliersPluginHelper::log(
                sprintf(
                    'Import #%d. Save %d-%d: end updating skus. %s sec, %s kb',
                    $this->getStorage()->import['id'],
                    $this->getStorage()->offset,
                    $next,
                    date('s', abs(prev($time) - end($time))),
                    abs(prev($memory) - end($memory))/1024
                ),
                false
            );


//              comment because correct already executed from sku->update
//                foreach($products as $id){
//                    $product_model->correct($id);
//                }
            // todo: event?

            $this->sil->updateByField(
                'import_id',
                $this->getStorage()->import['id'],
                ['justrelated' => 0]
            );

            foreach ($this->default_products as $default_product_id => $default_product) {
                $this->product_model->updateById($default_product_id, $default_product);
            }

            if ($unactive_settings->hide_product) {
                if ($unactive_settings->check_nonbind_skus) {
                    $availableProductSkus = $this->sskum->getByField(['product_id'=> $this->hide_products, 'available'=>1], true);
                    if ($availableProductSkus) {
                        foreach ($availableProductSkus as $availableProductSku) {
                            unset($this->hide_products[$availableProductSku['product_id']]);
                        }
                    }
                }

                $this->product_model->updateByField('id', $this->hide_products, ['status' => 0]);
                shopKmsuppliersPluginHelper::log(
                    "Import #{$this->getStorage()->import['id']}. Save {$this->getStorage()->offset}-{$next}: hide products: "
                    .count($this->hide_products),
                    false
                );
            }

            if ($active_settings->show_product) {
                $this->product_model->updateByField('id', $this->show_products, ['status' => 1]);
                shopKmsuppliersPluginHelper::log(
                    "Import #{$this->getStorage()->import['id']}. Save {$this->getStorage()->offset}-{$next}: show products: "
                    .count($this->show_products),
                    false
                );
            }

            if ($settings->getProductSaveEvent()) {
                foreach ($this->savedProducts as $savedProductId) {
                    (new shopProduct($savedProductId))->save([], false);
                }

                $time[] = time();
                $memory[] = memory_get_usage(false);
                shopKmsuppliersPluginHelper::log(
                    sprintf(
                        'Import #%d. Product save event done. %s sec, %s kb',
                        $this->getStorage()->import['id'],
                        date('s', abs(prev($time) - end($time))),
                        abs(prev($memory) - end($memory))/1024
                    ),
                    false
                );
            }

            $this->getStorage()->offset += count($this->skus);


            // show all & immediately hide all with zero price or zero count
//                    $product_model->exec(
//                        "UPDATE shop_product sp SET sp.status = 1"
//                    );
//                    $product_model->exec(
//                        "UPDATE shop_product sp
//                         JOIN shop_product_skus sps ON sps.product_id = sp.id
//                         SET sp.status = 0
//                         WHERE sps.price = 0 OR sp.count = 0"
//                    ) ;
//                }

            return true;
        }

//        $this->getStorage()->errors = array('Нет артикулов для сохранения');

        return false;
    }

    // вся затея чтобы 2 раза подряд не вызывать correct, так как нельзя одновременно и удалить со складов и выставить общее количество (вроде)
    private function clearStocks($sku)
    {
        /**
         * @var shopProductStocksLogModel
         */
        static $log_model = null;
        /**
         * @var shopProductStocksModel
         */
        static $product_stocks_model = null;

        if (!is_array($sku['current_counts'])) {
            return;
        }

        if (!$log_model) {
            $log_model = new shopProductStocksLogModel();
        }

        if (!$product_stocks_model) {
            $product_stocks_model = new shopProductStocksModel();
        }

        foreach ($sku['current_counts'] as $supplier_current_stock_id => $supplier_current_stock_count) {
            $product_stocks_model->deleteById(
                [
                    'sku_id'   => $sku['product_sku_id'],
                    'stock_id' => $supplier_current_stock_id,
                ]
            );

            $log_model->add(
                [
                    'product_id'   => $sku['product_id'],
                    'sku_id'       => $sku['product_sku_id'],
                    'stock_id'     => $supplier_current_stock_id,
                    'before_count' => $supplier_current_stock_count,
                    'after_count'  => null,
                ]
            );
        }
    }

    private function updateProductsStatus()
    {
        foreach ($this->product_model->getAll() as $product) {
            $prdct = new shopProduct($product['id']);
            $status = 0;
            foreach ($prdct->skus as $sku) {
                if ($sku['price'] > 0) {
                    $status = 1;
                    break;
                }
            }
            $prdct->status = $status;
            $prdct->save();
        }

    }

    /**
     * @inheritdoc
     */
    public function finish()
    {
        (new shopKmsuppliersPluginImportModel())->updateById(
            $this->getStorage()->import['id'],
            [
                'status'  => shopKmsuppliersPluginImportModel::STATUS_SAVED,
                'user_id' => wa()->getEnv() === 'cli' ? -1 : wa()->getUser()->getId(),
            ]
        );

        shopKmsuppliersPluginHelper::log(
            sprintf(
                "Import #%d. ===== SAVE END. USED: %d Kb / %s sec =====\n",
                $this->getStorage()->import['id'],
                (memory_get_usage(false) - $this->getStorage()->memory_a) / 1024,
                date('s', time() - $this->getStorage()->time_a)
            ),
            false
        );

        if ($this->getStorage()->settings->use_custom_events) {
            $eventData = ['process' => $this];
            wa()->event('kmsuppliers.save_finish', $eventData);
        }

        return true;
    }

    /**
     * @param $supplier
     * @param $count
     *
     * @return array|false
     */
    private function calculateStockCount($supplierStocks, $count, $distributionType)
    {
        $stocks_count = [];

        /* обновим склады из настроек поставщика */
        switch ($distributionType) {
            case shopKmsuppliersPluginSupplierSettings::STOCKS_DISTRIBUTION_DISTRIBUTE:
                if ($this->countIsInfinity($count)) {
                    $per_stock = $count;
                } else {
                    $total_stocks = count($supplierStocks);
                    $per_stock = round($count / $total_stocks);
                }

                // размажем примерно поровну между выбранными складами
                foreach ($supplierStocks as $supplier_stock_id) {
                    $stocks_count[$supplier_stock_id] = $per_stock;
                    $count -= $per_stock;
                }

                $stocks_count[$supplier_stock_id] += $count;

                break;

            case shopKmsuppliersPluginSupplierSettings::STOCKS_DISTRIBUTION_EQUAL:
            default:
                $stocks_count = array_combine(
                    array_values($supplierStocks),
                    array_fill(0, count($supplierStocks), $count)
                );
        }

        return $stocks_count;
    }

    /**
     * @param $count
     *
     * @return bool
     */
    private function countIsInfinity($count)
    {
        return $count === null || $count === '';
    }
}
