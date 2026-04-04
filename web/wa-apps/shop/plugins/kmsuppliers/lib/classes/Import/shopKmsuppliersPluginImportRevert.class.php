<?php

/**
 * Class shopKmsuppliersPluginImportRevert
 */
class shopKmsuppliersPluginImportRevert extends shopKmsuppliersPluginApplyService
{
    /**
     * @inheritdoc
     */
    public function start()
    {
        (new shopKmsuppliersPluginImportModel())->updateById(
            $this->getStorage()->import['id'],
            [
                'status' => shopKmsuppliersPluginImportModel::STATUS_REVERT_PROCESSING,
                'user_id' => wa()->getEnv() === 'cli' ? -1 : wa()->getUser()->getId(),
            ]
        );

        shopKmsuppliersPluginHelper::log(
            sprintf(
                "Import #%d. ===== REVERT BEGIN. USED: %d Kb / %s sec =====\n",
                $this->getStorage()->import['id'],
                (memory_get_usage(false) - $this->getStorage()->memory_a) / 1024,
                date('s', time() - $this->getStorage()->time_a)
            ),
            false
        );

        if ($this->getStorage()->settings->use_custom_events) {
            $eventData = ['process' => $this];
            wa()->event('kmsuppliers.revert_start', $eventData);
        }

        return true;
    }

    /**
     * @inheritdoc
     */
    public function step()
    {
        $this->skus = $this->sil->getSkusForSave(
            $this->getStorage()->import['id'],
            $this->getStorage()->offset,
            $this->getStorage()->chunk
        );

        if ($this->skus) {
            // check settings
            /** @var shopKmsuppliersPluginSettings $settings */
            $settings = $this->getStorage()->settings;

            /** @var shopKmsuppliersPluginSettingsActive $active_settings */
            $active_settings = $settings->getActiveSkuSettings();
            /** @var shopKmsuppliersPluginSettingsUnactive $unactive_settings */
            $unactive_settings = $settings->getUnactiveSkuSettings();
            $settings_stock_ids = $settings->isStockChosen();

//                $stock_settings = shopKmsuppliersPluginHelper::stockSettings($id);
//                $change_pur_price = shopKmsuppliersPluginHelper::changePurchasePrice($id);
//                $change_price = shopKmsuppliersPluginHelper::changePrice($id);
//                $hide_product = shopKmsuppliersPluginHelper::hideProduct($id);

            $next = $this->getStorage()->offset + $this->getStorage()->chunk;
            shopKmsuppliersPluginHelper::log(
                "Import #{$this->getStorage()->import['id']}. Revert {$this->getStorage()->offset}-{$next}: begin updating skus",
                false
            );
            $total_time_b = time();

            foreach ($this->skus as $sku) {
//                    $products[$sku['product_id']] = array(
//                        'id' => $sku['product_id'],
//                        'status' => $sku['current_status']
//                    );
                $this->savedProducts[$sku['product_id']] = $sku['product_id'];

                $sku['current_other_fields'] = json_decode($sku['current_other_fields'], true);
                $sku['current_counts'] = json_decode($sku['current_counts'], true);

                $data = [];

                //v for active skus
                if ($sku['supplier_sku_id']) {
                    if ($active_settings->purchase_price_change) {
                        $data['purchase_price'] = $sku['current_purchase_price'];
                    }
                    if ($active_settings->price_change) {
                        $data['price'] = $sku['current_price'];
                        if (isset($sku['current_other_fields']['old_price'])) {
                            $data['compare_price'] = floatval($sku['current_other_fields']['old_price']);
                        }
                    } else {
                        $data['price'] = $sku['price'];
                    }
                    if ($active_settings->stock_change) {
//                            $count = $sku['current_count'];
//                            if ($active_settings['stock_usecount']) { // if we use count from price
//                                $count = $sku['current_count'];
//                            }
                        $stocks_count = [];

                        $supplier_stocks = $this->getStorage()->suppliers[$sku['supplier_id']]['settings']['stock_ids'];
                        $restoreCount = true;
                        foreach ($sku['current_counts'] as $stock_id => $stock_count) {
                            $stocks_count[$stock_id] = ($stock_count !== null ? $stock_count : '');
                            if ($stocks_count[$stock_id] !== '') {
                                $restoreCount = false;
                            }
                        }

                        if ($supplier_stocks[0] == 0 || $restoreCount) { /* если у поставщика не сохранены склады - обновление count */
                            $stocks_count[0] = $sku['current_count'];
                            if (!empty($this->getStorage()->suppliers[$sku['supplier_id']]['settings']['stock_null'])) {
                                //  и тут же можем склады обнули ть, типа иначе несоответствие сумму по складам с общем количеством TODO? настройка ПОЛНОЕ ОБНУЛЕНИЕ!!!!1)
//                            $data['count'] = $count;
                                $data['restoreStocks'] = $sku;
                            }
                        }

                        $data['stock'] = $stocks_count;
                    }
                    if ($active_settings->available) {
                        $data['available'] = $sku['current_available'];
                    }
                    if ($active_settings->show_product) {
                        if ($sku['current_status']) {
                            $show_products[] = $sku['product_id'];
                        } else {
                            $hide_products[] = $sku['product_id'];
                        }
                    }
                } else {
//                        if ($unactive_settings['zero_price']) {
                    $data['price'] = isset($sku['current_price']) ? $sku['current_price'] : $sku['price'];
//                        }
//                        else {
//                            $data['price'] = $sku['price'];
//                        }
                    if ($unactive_settings->zero_count) {
                        $stocks_count = [];
                        if (empty($settings_stock_ids)) {/* если в настройках не сохранены склады по-умолчанию - восстановим общее количество */
                            $stocks_count = [0 => $sku['current_count'] !== null ? $sku['current_count'] : ''];
                            if (!empty($this->getStorage()->suppliers[$sku['supplier_id']]['settings']['stock_null'])) {
                                //  и тут же можем склады обнули ть, типа иначе несоответствие сумму по складам с общем количеством TODO? настройка ПОЛНОЕ ОБНУЛЕНИЕ!!!!1)
//                            $data['count'] = $count;
                                $data['restoreStocks'] = $sku;
                            }
                        } else {
                            foreach ($sku['current_counts'] as $stock_id => $stock_count) {
                                if (in_array($stock_id, $settings_stock_ids)) {
                                    $stocks_count[$stock_id] = ($stock_count !== null ? $stock_count : '');
                                }
                            }
                        }
                        $data['stock'] = $stocks_count;
                    }
                    if ($unactive_settings->unavailable) {
                        $data['available'] = $sku['current_available'];
                    }
                    if ($unactive_settings->hide_product) {
                        if ($sku['current_status']) {
                            $this->show_products[$sku['product_id']] = $sku['product_id'];
                        } else {
                            $this->hide_products[$sku['product_id']] = $sku['product_id'];
                        }
                    }
                }

                if ($sku['current_default'] && ($unactive_settings->zero_count || $unactive_settings->zero_price || $unactive_settings->unavailable)) {
                    $products['show'][$sku['product_id']]['sku_id'] = $sku['product_sku_id'];
                }

                $total_time_c = time();
                shopKmsuppliersPluginHelper::log(
                    "Import #{$this->getStorage()->import['id']}. Revert: end updating skus: "
                    .(date('s', $total_time_c - $total_time_b))
                    ." sec",
                    false
                );

                if ($data) {
                    $this->update_data[$sku['product_sku_id']] = $data;
                }
            }

            if ($this->getStorage()->settings->use_custom_events) {
                $eventData = ['process' => $this];
                wa()->event('kmsuppliers.revert_step', $eventData);
            }

            foreach ($this->update_data as $skuId => $updateDatum) {
                if (isset($updateDatum['restoreStocks'])) {
                    $this->restoreStocks($updateDatum['restoreStocks']);

                    unset($this->update_data[$skuId]['restoreStocks']);
                }

                try {
                    if ($this->sskum->update($skuId, $updateDatum)) {
    //                        $this->getStorage()->ok[] = $sku['product_sku_id'];
                    } else {
    //                        $this->getStorage()->error[] = $sku['product_sku_id'];
                    }
                } catch (waException $waException) {
                    shopKmsuppliersPluginHelper::log(sprintf('Error on revert sku %d', $skuId), false);
                    shopKmsuppliersPluginHelper::log(print_r($updateDatum, 1), false);
                    shopKmsuppliersPluginHelper::log($waException->getMessage(), false);
                    shopKmsuppliersPluginHelper::log($waException->getTraceAsString(), false);
                }

                $this->getStorage()->count++;
            }

//                if ($hide_product) {
//                    $this->updateProductsStatus();
//                }
//                $this->product_model->correctCount();
            foreach ($this->default_products as $default_product_id => $default_product) {
                $this->product_model->updateById($default_product_id, $default_product);
            }

            if ($active_settings->show_product) {
                $this->product_model->updateByField('id', $this->show_products, ['status' => 1]);
                shopKmsuppliersPluginHelper::log(
                    "Import #{$this->getStorage()->import['id']}. Revert {$this->getStorage()->offset}-{$next}: show products: "
                    .count($show_products),
                    false
                );
            }

            if ($unactive_settings->hide_product) {
                $this->product_model->updateByField('id', $this->hide_products, ['status' => 0]);
                shopKmsuppliersPluginHelper::log(
                    "Import #{$this->getStorage()->import['id']}. Revert {$this->getStorage()->offset}-{$next}: hide products: "
                    .count($hide_products),
                    false
                );
            }

            if ($settings->getProductSaveEvent()) {
                foreach ($this->savedProducts as $savedProductId) {
                    (new shopProduct($savedProductId))->save([], false);
                }
            }

            $this->getStorage()->offset += count($this->skus);

            return true;
        }

//        $this->getStorage()->errors = array('Нет артикулов для отмены');

        return false;
    }

    private function restoreStocks($sku)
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
            if ($supplier_current_stock_count !== null) { /* не место бесконечности там, не место */
                $product_stocks_model->insert(
                    [
                        'sku_id'     => $sku['product_sku_id'],
                        'count'      => $supplier_current_stock_count,
                        'product_id' => $sku['product_id'],
                        'stock_id'   => $supplier_current_stock_id,
                    ],
                    waModel::INSERT_IGNORE
                );
            }

            $log_model->add(
                [
                    'product_id'   => $sku['product_id'],
                    'sku_id'       => $sku['product_sku_id'],
                    'stock_id'     => $supplier_current_stock_id,
                    'before_count' => null,
                    'after_count'  => $supplier_current_stock_count,
                ]
            );
        }
    }

    /**
     * @inheritdoc
     */
    public function finish()
    {
        $si = new shopKmsuppliersPluginImportModel();
        $si->updateById(
            $this->getStorage()->import['id'],
            [
                'status'  => shopKmsuppliersPluginImportModel::STATUS_REVERTED,
                'user_id' => wa()->getEnv() === 'cli' ? -1 : wa()->getUser()->getId(),
            ]
        );

        shopKmsuppliersPluginHelper::log(
            sprintf(
                "Import #%d. ===== REVERT END. USED: %d Kb / %s sec =====\n",
                $this->getStorage()->import['id'],
                (memory_get_usage(false) - $this->getStorage()->memory_a) / 1024,
                date('s', time() - $this->getStorage()->time_a)
            ),
            false
        );

        if ($this->getStorage()->settings->use_custom_events) {
            $eventData = ['process' => $this];
            wa()->event('kmsuppliers.revert_finish', $eventData);
        }

        return true;
    }
}