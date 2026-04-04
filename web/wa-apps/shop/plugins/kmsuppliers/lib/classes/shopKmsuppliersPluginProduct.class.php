<?php

// todo: снести к чертям и сделать норм: -отдельный класс на наценки (omg $this->data['sku'][$sku_id]['supplier_sku'][$ssku_id]['markups'][$j]), -наценки в поставщиках - ссылки на наценки для всего товара

/***
 * Class shopKmsuppliersPluginProduct
 * @property array $sku
 */
class shopKmsuppliersPluginProduct
{
    private $data = array();

    /**
     * @var shopKmsuppliersPluginMarkupModel
     */
    private static $markupModel;

    /**
     * @var shopKmsuppliersPluginSkuModel
     */
    protected static $skuModel;

    /**
     * Constructs object with specified fields
     * <pre>  product['sku'][sku_id]
     *          ['id']
     *          ['sku']
     *          ['name']
     *          ['price']
     *          ['purchase_price']
     *          ['count']
     *          ['supplier_sku']
     *              ['id']
     *              ['article']
     *              ['description']
     *              ['group']
     *              ['price']
     *              ['count']
     *              ['other_fields']        </pre>
     *
     * @param array $data
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    public function __get($name)
    {
        if (array_key_exists($name, $this->data)) {
            return $this->data[$name];
        }

        return false;
    }

    public function __set($name, $value)
    {
        $this->data[$name] = $value;
    }

    /**
     * @return shopKmsuppliersPluginMarkupModel
     */
    protected function getMarkupModel()
    {
        if (self::$markupModel === null) {
            self::$markupModel = new shopKmsuppliersPluginMarkupModel();
        }

        return self::$markupModel;
    }

    /**
     * @return shopKmsuppliersPluginSkuModel
     */
    protected function getSkuModel()
    {
        if (self::$skuModel === null) {
            self::$skuModel = new shopKmsuppliersPluginSkuModel();
        }

        return self::$skuModel;
    }

    /**
     * Get markups for current product
     */
    public function getMarkups($default_markup, $suppliers_default_markup)
    {
        // markup can base on different ids: sku, category, set, type, brand
        $markups = $this->getMarkupModel()->getStructedInfo($this);
        foreach ($this->sku as $sku_id => $sku_val) {
            // define first markup
            foreach ($markups as $markup_type => $markups_type) {
                if (!is_array($markups_type)) {
                    continue;
                }

                // sku can have several markups with one type
                foreach ($markups_type as $markup_id => $markup) {
                    // пропускаем наценку в другой валюте
                    if ($this->currency !== $markup['currency']) {
                        continue;
                    }

                    // проверяем условие (если есть)
                    $sids = $this->checkMarkupCondition($markup, $this->data['sku'][$sku_id]);

                    if (!$sids) {
                        continue;
                    }

                    /* наценка на все ИЛИ id этого типа наценки есть в связях */
                    if ($markup_type === 'all' || array_intersect($markup['rel_id'], array_keys($this->data[$markup_type]))) {
                        $this->data['sku'][$sku_id]['markups'][$markup_id] = $markup;
                        foreach ($this->data['sku'][$sku_id]['supplier_sku'] as $ssku_id => $ssku) {
                            if ($sids === true || in_array($ssku['supplier_id'], $sids)) {
                                $this->data['sku'][$sku_id]['supplier_sku'][$ssku_id]['markups'][$markup_id] = &$this->data['sku'][$sku_id]['markups'][$markup_id];
                            }
                        }
                    }
                }
            }
            $j = -1;

            // add suppliers default markup
            foreach ($suppliers_default_markup as $sid => $markup) {
                $this->data['sku'][$sku_id]['markups'][$j] = $markup;
                foreach ($this->data['sku'][$sku_id]['supplier_sku'] as $ssku_id => $ssku) {
                    if ($ssku['supplier_id'] == $sid) {
                        $this->data['sku'][$sku_id]['supplier_sku'][$ssku_id]['markups'][$j] = &$this->data['sku'][$sku_id]['markups'][$j];
                    }
                }
                $j--;
            }

            // add default markup
            $this->data['sku'][$sku_id]['markups'][0] = $default_markup;
            foreach ($this->data['sku'][$sku_id]['supplier_sku'] as $ssku_id => $ssku) {
                $this->data['sku'][$sku_id]['supplier_sku'][$ssku_id]['markups'][0] = &$this->data['sku'][$sku_id]['markups'][0];
            }
        }
    }

    /**
     * Get smallest possible purchase price from all suppliers
     *
     * @param       $sku_id
     * @param array $suppliers
     *
     * @return array
     */
    public function getBestSupplierSkuAndPurchasePrice($sku_id, $suppliers = array())
    {
        // define sku group to calculate discount
        // define only by brand for now
        $brand = $this->data['brand']['name'];

        $purchase_price = PHP_INT_MAX;
        $chosen_supplier_sku = 0;
        foreach ($this->data['sku'][$sku_id]['supplier_sku'] as $supplier_sku_id => $supplier_sku_val) {
            $discount = unserialize($suppliers[$supplier_sku_val['supplier_id']]['discounts'], ['allowed_classes' => false]);
            $cur_discount = !empty($discount[$brand]) ? (1 - floatval($discount[$brand]) / 100) : 1;
            $cur_purchase_price = $supplier_sku_val['price'] * $cur_discount;
            if ($cur_purchase_price < $purchase_price) {
                $purchase_price = $cur_purchase_price;
                $chosen_supplier_sku = $supplier_sku_id;
            }
        }

        return array('supplier_sku_id' => $chosen_supplier_sku, 'purchase_price' => $purchase_price);
    }

    /**
     * Calculates price with markup which has max priority
     *
     * @param int $sku_id
     * @param int $purchase_price
     *
     * @return float
     */
    public function calculatePriceWithMarkup(
        $sku_id,
        $supplier_sku_id,
        $purchase_price,
        &$used_markup,
        $settings = array()
    ) {
        $price = $this->data['sku'][$sku_id]['price'];
        $calculated_price = $price;
        $used_markup = 0;

        $priceOrder = explode(',', $settings['settings']['price_order']);
        while ($priceOrder) {
            $column = array_shift($priceOrder);
            // если это РРЦ и она есть
            if ($settings['settings']['column_primary_price'] == $column && $settings['primary_price']) {
                $primary_price = (float)$settings['primary_price'];
                // todo: need to check if purchase
//            $purchase_price = $settings['primary_price'];

                // if we need to check what is lower
                if ($settings['use_price_with_markup_if_bigger_than_prices_price'] || $settings['apply_markup_to_primary_price']) {
                    $base_price = $settings['apply_markup_to_primary_price'] ? $primary_price : $purchase_price;
                    $calculated_price = $this->calculateMarkup(
                        $price,
                        $base_price,
                        $sku_id,
                        $this->data['sku'][$sku_id]['supplier_sku'][$supplier_sku_id]['markups'],
                        $used_markup
                    );

                    if ($settings['use_price_with_markup_if_bigger_than_prices_price']) {
                        $calculated_price = max($calculated_price, $primary_price);
                    }
                } else {
                    $calculated_price = $primary_price;
                }

                return $calculated_price;
            }

            // потом смотрим зачеркнутую цену
            if ($settings['settings']['column_old_price'] == $column && $settings['old_price']) {
                return $settings['old_price'];
            }
        }

        // сначала поймем в каком порядке цены определять
        // если в настройках поставщика нет порядка определния цены - тогда по-умолчанию работаем с ценой закупки
        $calculated_price = $this->calculateMarkup(
            $price,
            $purchase_price,
            $sku_id,
            $this->data['sku'][$sku_id]['supplier_sku'][$supplier_sku_id]['markups'],
            $used_markup
        );

        return $calculated_price;
    }

    private function calculateMarkup($price, $purchase_price, $sku_id, $markups, &$used_markup)
    {
        // как же это убого
        foreach ($markups as $used_markup => $markup) {
            /* отдельно приходится првоерять на наценку на артикул, так как на каждый артикул
            можно свою наценку ставить, а, например, категория или тип - они одинаковые для всех артикулов */
            if (isset($markup['type']) && $markup['type'] === 'sku' && in_array($sku_id, $markup['rel_id'])) {
                break;
            }
            if (!isset($markup['type']) || $markup['type'] !== 'sku') {
                break;
            }
        }
        $calculated_price = $price;
        if ($markup) {
            if ($markup['fix_price'] != 0) {
                $calculated_price = $markup['fix_price'];
            } elseif ($markup['fix_markup'] != 0) {
                $calculated_price = $purchase_price + $markup['fix_markup'];
            } elseif ($markup['percent_markup'] != 0) {
                $calculated_price = $purchase_price * (1 + floatval($markup['percent_markup']) / 100);
                $calculated_price = $this->checkMinMaxMarkup($markup, $calculated_price, $purchase_price);
            }
//            } else { // default markup
//                if ($markup['percent_markup']) {
//                    $price = $purchase_price * (1 + $markup['percent_markup'] / 100);
//                }
//            }
            $calculated_price = $this->roundPrice($markup, $calculated_price);

            $calculated_price = $this->checkLower($markup, $calculated_price, $purchase_price);
        }

        return floatval($calculated_price);
    }

    private function checkMinMaxMarkup($markup, $price, $purchase_price)
    {
        if ($markup['min_markup'] != 0 && ($price - $purchase_price < $markup['min_markup'])) {
            return $purchase_price + $markup['min_markup'];
        }
        if ($markup['max_markup'] != 0 && ($price - $purchase_price > $markup['max_markup'])) {
            return $purchase_price + $markup['max_markup'];
        }

        return $price;
    }

    /**
     * @param array $markup markup info from db
     * @param array $sku product sku info
     * @param array $params
     *
     * @return bool|array supplier ids which are matched conditions or false if no condition matched
     */
    private function checkMarkupCondition($markup, $sku, $params = array())
    {
        // подходит априори
        if (empty($markup['condition']['enable'])) {
            return true;
        }

        $param_match = array();
        if (!empty($markup['condition']['param'])) {
            switch ($markup['condition']['param']) {
                case 'price':
                    $price = floatval($sku[$markup['condition']['param']]);
                    if ($this->calculateCondition($markup['condition'], $price)) {
                        foreach ($sku['supplier_sku'] as $supplier_sku) {
                            $param_match[] = $supplier_sku['supplier_id'];
                        }
                    }
                    break;
                // new purchase price, not saved in shop sku
                case 'purchase_price':
                    foreach ($sku['supplier_sku'] as $supplier_sku) {
                        $price = floatval($supplier_sku['purchase_price']);
                        if ($this->calculateCondition($markup['condition'], $price)) {
                            $param_match[] = $supplier_sku['supplier_id'];
                        }
                    }
                    break;
                case 'count':
                    foreach ($sku['supplier_sku'] as $supplier_sku) {
                        $count = $supplier_sku['count'];
                        if ($this->calculateCondition($markup['condition'], $count)) {
                            $param_match[] = $supplier_sku['supplier_id'];
                        }
                    }
                    break;
            }

            // if no param condition matched - no need to continue
            if (empty($param_match)) {
                return false;
            }
        }

        $supplier_match = array();
        if (!empty($markup['condition']['supplier'])) { // check supplier
            foreach ($sku['supplier_sku'] as $supplier_sku) { // for each supplier sku
                if ($supplier_sku['supplier_id'] == $markup['condition']['supplier']) { // if condition matches
                    $supplier_match[] = $supplier_sku['supplier_id']; // just add to matches
                }
            }

            // if no supplier condition matched - no need to continue
            if (empty($supplier_match)) {
                return false;
            }
        }

        if (!empty($param_match) && !empty($supplier_match)) {
            $match = array_intersect($param_match, $supplier_match);
        } elseif (!empty($param_match)) {
            $match = $param_match;
        } elseif (!empty($supplier_match)) {
            $match = $supplier_match;
        } else {
            $match = false;
        }

        return $match;
    }

    private function calculateCondition($condition, $price)
    {
        $operation = !empty($condition['operation']) ? $condition['operation'] : null;
        $operation2 = !empty($condition['operation2']) ? $condition['operation2'] : null;
        $value = (isset($condition['value']) && $condition['value'] >= 0) ? shopKmsuppliersPluginHelper::floatVal($condition['value']) : null;
        $value2 = (isset($condition['value2']) && $condition['value2'] >= 0) ? shopKmsuppliersPluginHelper::floatVal($condition['value2']) : null;

        if ($operation !== null && $value !== null) {
            $match = shopKmsuppliersPluginHelper::evaluateCompare($operation, $value, $price);
            if ($operation2 !== null && $value2 !== null && $match) {
                $match = shopKmsuppliersPluginHelper::evaluateCompare($operation2, $value2, $price);
            }
        } else {
            $match = false;
        }

        return $match;
    }

    private function roundPriceUp($markup, $price)
    {
        if ($markup['round_to'] < 1) {
            return ceil($price);
        } else {
            return ceil($price / $markup['round_to']) * $markup['round_to'];
        }
    }

    private function roundPriceDown($markup, $price)
    {
        if ($markup['round_to'] < 1) {
            return floor($price);
        } else {
            return floor($price / $markup['round_to']) * $markup['round_to'];
        }
    }

    private function roundPrice($markup, $price)
    {
        if ($markup['round']) {
            $direction = 'roundPrice' . ($markup['round'] == 1 ? 'Up' : 'Down');

            return $this->$direction($markup, $price);
        }

        return $price;
    }

    private function checkLower($markup, $price, $purchase_price)
    {
        if ($purchase_price > $price) {
            return $markup['allow_lower'] ? $price : $purchase_price;
        }

        return $price;
    }

    /**
     * Get all related with given product sku suppliers skus
     *
     * @param int $sku_id
     *
     * @return array
     */
    public function getRelatedSuppliersSku($sku_id)
    {
        return $this->data['sku'][$sku_id]['supplier_sku'];
    }

    /**
     * @param array        $suppliers Suppliers ids
     * @param integer|bool $product_sku_id Product SKU id
     * @param integer|bool $stock_id Shop stock id
     *
     * @return shopKmsuppliersPluginProduct[]|shopKmsuppliersPluginProduct
     */
    public function generate($suppliers, $stocks, $product_sku_id = false, $offset = 0, $limit = false, $import_id = 0)
    {
        // get extended info about each suppliers sku
        $time = [time()];
        $memory = [memory_get_usage(false)];
        $import_articles = $this->getSkuModel()->getFullInfo($suppliers, $product_sku_id, $offset, $limit, $import_id);
        $time[] = time();
        $memory[] = memory_get_usage(false);
        shopKmsuppliersPluginHelper::log(
            sprintf(
                'End data fetch: %d Kb / %s sec',
                ($memory[1] - $memory[0])/1024,
                date('s', $time[1] - $time[0])
            ),
            false
        );

        $products = array();
        foreach ($import_articles as $import_article) {
            foreach ($import_article as $value) {
                // product[name]
                $products[$value['product_id']]['name'] = $value['product_name'];
                // product[id]
                $products[$value['product_id']]['id'] = $value['product_id'];
                // product[status]
                $products[$value['product_id']]['status'] = $value['status'];
                // product[currency]
                $products[$value['product_id']]['currency'] = $value['product_currency'];
                // product[default_sku_id]
                $products[$value['product_id']]['default_sku_id'] = $value['product_default_sku_id'];

                // product[type][type_id] = array('type_id' => , 'type_name' => )
                if (!isset($products[$value['product_id']]['type'])) {
                    if ($value['type_id']) {
                        $products[$value['product_id']]['type'][$value['type_id']] = array(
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
                            'count_stocks'   => $stocks,
                            'purchase_price' => $value['product_sku_purchase_price'],
                            'available'      => $value['product_sku_available'],
                            'other_fields'   => array(
                                'old_price' => $value['product_sku_compare_price'],
                            ),
                        );
                        $products[$value['product_id']]['ids'][$value['product_sku_id']] = $value['product_sku_sku'];
                    } else {
                        if (!isset($products[$value['product_id']]['sku'])) {
                            $products[$value['product_id']]['sku'] = false;
                        }
                    }
                }

                if ($value['product_sku_stock_id'] !== null) {
                    $products[$value['product_id']]['sku'][$value['product_sku_id']]['count_stocks'][$value['product_sku_stock_id']] = $value['product_sku_count_stocks'];
                } else {
                    $products[$value['product_id']]['sku'][$value['product_sku_id']]['count_stocks'] = array_fill_keys(
                        array_keys($stocks),
                        $value['product_sku_count_stocks']
                    );
                }
//                $products[$value['product_id']]['sku'][$value['product_sku_id']]['count'][]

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
                            'other_fields'  => $value['supplier_sku_other_fields']
                                ? json_decode($value['supplier_sku_other_fields'], true)
                                : '',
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
        }

        $time[] = time();
        $memory[] = memory_get_usage(false);
        shopKmsuppliersPluginHelper::log(
            sprintf(
                'End data processing: %d Kb / %s sec',
                ($memory[2] - $memory[1])/1024,
                date('s', $time[2] - $time[1])
            ),
            false
        );

        if (!$products) {
            return array();
        }
        foreach ($products as $id => $product) {
            $products[$id] = new shopKmsuppliersPluginProduct($product);
        }

        $time[] = time();
        $memory[] = memory_get_usage(false);
        shopKmsuppliersPluginHelper::log(
            sprintf(
                'End objects creating: %d Kb / %s sec',
                ($memory[3] - $memory[2])/1024,
                date('s', $time[3] - $time[2])
            ),
            false
        );

        if ($product_sku_id) {
            return array_pop($products);
        }

        unset($import_articles);

        return $products;
    }

    public function saveSupplierSkuPurchasePrice($sku_id, $supplier_sku_id, $price)
    {
        $this->data['sku'][$sku_id]['supplier_sku'][$supplier_sku_id]['purchase_price'] = $price;
    }
}
