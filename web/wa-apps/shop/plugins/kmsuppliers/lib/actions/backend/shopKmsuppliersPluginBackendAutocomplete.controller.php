<?php

class shopKmsuppliersPluginBackendAutocompleteController extends shopBackendAutocompleteController
{
    /**
     * @param      $q
     * @param null $limit
     *
     * @return array
     * @throws waException
     */
    public function productsAutocomplete($q, $limit = null)
    {
        $products = parent::productsAutocomplete($q, $limit);
        if (!$products) {
            return $products;
        }
        $settings = new shopKmsuppliersPluginSettings();
        if ($settings->autocomplete_feature_id) {
            $features = new shopFeatureModel();
            $product_ids = array();
            foreach ($products as $product) {
                $product_ids[] = $product['id'];
            }
            $feature = $features->getById($settings->autocomplete_feature_id);
            $model = $features::getValuesModel($feature['type']);
            $values = $model->getProductValues($product_ids, $feature['id']);
            foreach ($products as &$product) {
                if (!empty($values[$product['id']])) {
                    $product['value'] .= ' (' . $values[$product['id']] . ')';
                }
            }
        }

        return $products;
    }
}