<?php

/**
 * Class shopKmsuppliersPluginProductFactory
 */
class shopKmsuppliersPluginProductFactory
{
    /**
     * @param array        $suppliers Suppliers ids
     * @param integer|bool $product_sku_id Product SKU id
     * @param integer|bool $stock_id Shop stock id
     *
     * @return shopKmsuppliersPluginProduct[]|shopKmsuppliersPluginProduct|bool
     */
    public static function create($suppliers, $product_sku_id = false, $stock_id = false)
    {
        $skm = new shopKmsuppliersPluginSkuModel();
        $import_articles = $skm->getFullInfo($suppliers, $product_sku_id, $stock_id);
        $products = array();
        foreach ($import_articles as $value) {
            // product[name]
            $products[$value['product_id']]['name'] = $value['product_name'];
            // product[id]
            $products[$value['product_id']]['id'] = $value['product_id'];

            // product[type][type_id] = array('type_id' => , 'type_name' => )
            if (!isset($products[$value['product_id']]['type'])) {
                if ($value['type_id']) {
                    $products[$value['product_id']]['type'] = array(
                        'id'   => $value['type_id'],
                        'name' => $value['type_name'],
                    );
                    $products[$value['product_id']]['ids'][$value['type_id']] = $value['type_name'];
                } else {
                    $products[$value['product_id']]['type'] = false;
                }
            }

            // product[brand][brand_id] = array('id' => , 'name' => )
            if (!isset($products[$value['product_id']]['brand'])) {
                if ($value['feature_id']) {
                    $products[$value['product_id']]['brand'][$value['feature_value_id']] = array(
                        'id'   => $value['feature_id'],
                        'name' => $value['feature_value'],
                    );
                    $products[$value['product_id']]['ids'][$value['feature_value_id']] = $value['feature_value'];
                } else {
                    $products[$value['product_id']]['brand'] = false;
                }
            }

            if (!isset($products[$value['product_id']]['sku'][$value['product_sku_id']])) {
                if ($value['product_sku_id']) {
                    $products[$value['product_id']]['sku'][$value['product_sku_id']] = array(
                        'id'             => $value['product_sku_id'],
                        'sku'            => $value['product_sku_sku'],
                        'name'           => $value['product_sku_name'],
                        'price'          => $value['product_sku_price'],
                        'count'          => $value['product_sku_count'],
                        'purchase_price' => $value['product_sku_purchase_price'],
                    );
                    $products[$value['product_id']]['ids'][$value['product_sku_id']] = $value['product_sku_sku'];
                } else {
                    if (!isset($products[$value['product_id']]['sku'])) {
                        $products[$value['product_id']]['sku'] = false;
                    }
                }
            }

            if (!isset($products[$value['product_id']]['sku'][$value['product_sku_id']]['supplier_sku'][$value['supplier_sku_id']])) {
                if ($value['supplier_sku_id']) {
                    $products[$value['product_id']]['sku'][$value['product_sku_id']]['supplier_sku'][$value['supplier_sku_id']] = array(
                        'id'            => $value['supplier_sku_id'],
                        'article'       => $value['supplier_sku_article'],
                        'description'   => $value['supplier_sku_description'],
                        'group'         => $value['supplier_sku_group'],
                        'price'         => $value['supplier_sku_price'],
                        'count'         => $value['supplier_sku_count'],
                        'row'           => $value['supplier_sku_row'],
                        'supplier_id'   => $value['supplier_id'],
                        'supplier_name' => $value['supplier_name'],
                    );
                } else {
                    if (!isset($products[$value['product_id']]['sku'][$value['product_sku_id']]['supplier_sku'])) {
                        $products[$value['product_id']]['sku'][$value['product_sku_id']]['supplier_sku'] = false;
                    }
                }
            }
            // product[category][category_id] = array('id' => , 'name' => )
            if (!isset($products[$value['product_id']]['category'][$value['category_id']])) {
                if ($value['category_id']) {
                    $products[$value['product_id']]['category'][$value['category_id']] = array(
                        'id'   => $value['category_id'],
                        'name' => $value['category_name'],
                    );
                    $products[$value['product_id']]['ids'][$value['category_id']] = $value['category_name'];
                } else {
                    if (!isset($products[$value['product_id']]['category'])) {
                        $products[$value['product_id']]['category'] = false;
                    }
                }
            }
            // product[category][set_id] = array('id' => , 'name' => )
            if (!isset($products[$value['product_id']]['set'][$value['set_id']])) {
                if ($value['set_id']) {
                    $products[$value['product_id']]['set'][$value['set_id']] = array(
                        'id'   => $value['set_id'],
                        'name' => $value['set_name'],
                    );
                    $products[$value['product_id']]['ids'][$value['set_id']] = $value['set_name'];
                } else {
                    if (!isset($products[$value['product_id']]['set'])) {
                        $products[$value['product_id']]['set'] = false;
                    }
                }
            }
        }
        if (!$products) {
            return false;
        }
        foreach ($products as $id => $product) {
            $products[$id] = new shopKmsuppliersPluginProduct($product);
        }
        if ($product_sku_id) {
            return array_pop($products);
        }

        return $products;
    }
}
