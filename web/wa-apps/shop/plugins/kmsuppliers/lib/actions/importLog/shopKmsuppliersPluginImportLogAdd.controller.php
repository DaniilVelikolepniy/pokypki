<?php

/**
 * Created by PhpStorm.
 * User: kirillmaramygin
 * Date: 05/05/15
 * Time: 14:39
 */
class shopKmsuppliersPluginImportLogAddController extends waJsonController
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        // todo: refactor - same functionality as after Start
        $shop_sku_id = waRequest::post('shop_sku_id');
        $supplier_sku_id = waRequest::post('supplier_sku_id');
        $import_id = waRequest::post('import_id');

        if (!$shop_sku_id) {
//            $this->errors = 'no bidden product sku';
            $this->errors = 'Нет связанного артикула';

            return;
        }

        $sm = new shopKmsuppliersPluginSupplierModel();
        $all_sup = $sm->getAll('id');
        $sup_sku_m = new shopKmsuppliersPluginSkuModel();
        $supplier_sku = $sup_sku_m->getById($supplier_sku_id);

        $settings = new shopKmsuppliersPluginSettings($import_id);

        $stock_settings = $settings->stockSettings();
        $product = shopKmsuppliersPluginProductFactory::create(
            $supplier_sku['supplier_id'],
            $shop_sku_id,
            $stock_settings['change'] ? $stock_settings['id'] : false
        );
        if (!$product) {
//            $this->errors = 'no such sku in any price';
            $this->errors = 'Нет подходящих артикулов в обработанных прайс-листах';

            return;
        }
        $insert_ar_log = $insert_ar_sku = array();

        // check settings
        $settings = new shopKmsuppliersPluginSettings($import_id);

        $change_count = $settings->changeCount();
        $default_markup = $settings->getDefaultMarkup();

        // TODO: !!!!
        $product->getMarkups($default_markup); // let's get them and store in sku array
        foreach ($product->sku as $sku_id => $sku_val) {
            $brand = $product->brand['name'];

            $insert_ar_log = array(
                'import_id'              => $import_id,
                'product_sku_id'         => $sku_id,
                'current_purchase_price' => $sku_val['purchase_price'],
                'current_price'          => $sku_val['price'],
                'current_count'          => $sku_val['count'],
                'current_available'      => $sku_val['available'],
                'markup_rule_id'         => isset($sku_val['markups'][0]['id']) ? $sku_val['markups'][0]['id'] : 0,
                'justrelated'            => 1,
            );

            $purchase_price = PHP_INT_MAX;
            $chosen_supplier_sku = 0;
            foreach ($sku_val['supplier_sku'] as $supplier_sku_id => $supplier_sku_val) {
                $discount = unserialize($all_sup[$supplier_sku_val['supplier_id']]['discounts'], ['allowed_classes' => false]);
                $cur_discount = !empty($discount[$brand]) ? (1 - floatval($discount[$brand]) / 100) : 1;
                $supplier_sku_val['purchase_price'] = $supplier_sku_val['price'] * $cur_discount;
                // each sku can have several suppliers with their own discount
                if ($supplier_sku_val['purchase_price'] && $supplier_sku_val['purchase_price'] < $purchase_price) {
                    $purchase_price = $supplier_sku_val['purchase_price'];
                    $chosen_supplier_sku = $supplier_sku_id;
                }
                $count = $change_count ? $supplier_sku_val['count'] : null;
                // TODO: !!!!
                $price = $product->calculatePriceWithMarkup($sku_id, $supplier_sku_val['purchase_price']);

//                        if ($price) {
                $insert_ar_sku[] = array(
                    'import_id'       => $import_id,
                    'product_sku_id'  => $sku_id,
                    'supplier_sku_id' => $supplier_sku_id,
                    'purchase_price'  => $supplier_sku_val['purchase_price'],
                    'price'           => $price,
                    'count'           => $count,
                );
//                        }
            }
            $insert_ar_log['supplier_sku_id'] = $chosen_supplier_sku;
        }
        $sil = new shopKmsuppliersPluginImportLogModel();
        $sis = new shopKmsuppliersPluginImportSkusModel();
//        $current_import_log = $sil->getByField(
//            array(
//                'product_sku_id' => $shop_sku_id,
//                'import_id' => $import_id
//            )
//        );
//        $current_import_sku = $sis->getByField(
//            array(
//                'product_sku_id' => $sho p_sku_id,
//                'import_id' => $import_id
//            )
//        );
//        if ($current_import_log && ($current_import_sku['purchase_price'] == 0 || $current_import_sku['purchase_price'] > $insert_ar_sku['purchase_price'])) {
//            $insert_ar['id'] = $current_import_sku['id'];
        // todo: кривовато
        $log_id = $sil->insert($insert_ar_log, 1);
        foreach ($insert_ar_sku as $insert_sku) {
            $ski_id = $sis->insert($insert_sku, 1);
        }
        if ($log_id) {
            $this->response = $log_id;
        } else {
//            $this->errors = 'error insert';
            $this->errors = 'Ошибка Insert в таблицу import_log';
        };
//        }
    }
}
