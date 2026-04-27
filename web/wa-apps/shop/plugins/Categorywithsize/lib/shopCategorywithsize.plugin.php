<?php

class shopCategorywithsizePlugin extends shopPlugin
{
    public function frontendProducts(&$params)
    {
        if (empty($params['products']) || !is_array($params['products'])) {
            return;
        }

        $category = $this->resolveCurrentCategory();
        if (!$category || empty($category['name'])) {
            return;
        }

        $target_size = $this->normalizeDigits($category['name']);
        if (count($target_size) !== 2) {
            return;
        }

        $category_id = (int)$category['id'];

        $products = &$params['products'];
        $missing_sku_product_ids = array();
        $skus_by_product = array();

        foreach ($products as $product_id => $product) {
            if (!empty($product['skus']) && is_array($product['skus'])) {
                $skus_by_product[$product_id] = array_values($product['skus']);
            } else {
                $missing_sku_product_ids[] = (int)$product_id;
            }
        }

        if ($missing_sku_product_ids) {
            $sku_model = new shopProductSkusModel();
            $all_skus = $sku_model->getByField('product_id', $missing_sku_product_ids, true);
            foreach ((array)$all_skus as $sku) {
                $skus_by_product[$sku['product_id']][] = $sku;
            }
        }

        foreach ($products as $product_id => &$product) {

            if (empty($skus_by_product[$product_id])) {
                continue;
            }

            $matched_sku_id = null;
            $matched_price = null;
            $matched_compare_price = null;

            foreach ($skus_by_product[$product_id] as $sku) {
                $sku_size = $this->normalizeDigits(ifset($sku, 'name', ''));

                if ($sku_size !== $target_size) {
                    continue;
                }

                $matched_sku_id = (int)$sku['id'];
                $matched_price = (float)$sku['price'];
                $matched_compare_price = (float)ifset($sku, 'compare_price', 0);
                break;
            }

            if (!$matched_sku_id) {
                continue;
            }

            $product['price'] = $matched_price;
            $product['min_price'] = $matched_price;
            $product['max_price'] = $matched_price;
            $product['price_min'] = $matched_price;
            $product['price_max'] = $matched_price;
            $product['compare_price'] = $matched_compare_price;
            $product['min_compare_price'] = $matched_compare_price;
            $product['max_compare_price'] = $matched_compare_price;

            if (!empty($product['skus'])) {
                foreach ($product['skus'] as &$sku) {
                    if ((int)$sku['id'] === $matched_sku_id) {
                        $sku['price'] = $matched_price;
                        $sku['compare_price'] = $matched_compare_price;
                    }
                }
                unset($sku);
            }

            if (!empty($product['frontend_url'])) {
                $product['frontend_url'] = $this->buildSkuUrl($product['frontend_url'], $matched_sku_id);
            }

        }

        unset($product);
    }

    private function resolveCurrentCategory()
    {
        $view_category = wa()->getView()->getVars('category');
        if (is_array($view_category) && !empty($view_category['id']) && !empty($view_category['name'])) {
            return $view_category;
        }

        $category_id = (int)waRequest::param('category_id');
        if ($category_id <= 0) {
            return array();
        }

        return $this->getCategoryById($category_id);
    }

    private function getCategoryById($category_id)
    {
        static $category_model;
        if (!$category_model) {
            $category_model = new shopCategoryModel();
        }
        return $category_model->getById((int)$category_id);
    }

    private function normalizeDigits($value)
    {
        $value = (string)$value;
        preg_match_all('/\d+/u', $value, $matches);

        if (empty($matches[0])) {
            return array();
        }

        return array_map('intval', $matches[0]);
    }

    private function buildSkuUrl($url, $sku_id)
    {
        $parts = parse_url($url);
        if ($parts === false) {
            return $url;
        }

        $parts['query'] = http_build_query(array('sku' => (int)$sku_id));

        return $this->buildUrl($parts);
    }

    private function buildUrl(array $parts)
    {
        $url = '';

        if (!empty($parts['scheme'])) {
            $url .= $parts['scheme'] . '://';
        }

        if (!empty($parts['host'])) {
            $url .= $parts['host'];
        }

        if (!empty($parts['port'])) {
            $url .= ':' . $parts['port'];
        }

        if (!empty($parts['path'])) {
            $url .= $parts['path'];
        }

        if (!empty($parts['query'])) {
            $url .= '?' . $parts['query'];
        }

        if (!empty($parts['fragment'])) {
            $url .= '#' . $parts['fragment'];
        }

        return $url;
    }

}
