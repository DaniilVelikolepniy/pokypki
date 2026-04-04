<?
class shopPashok
{
    public function getMainFilterParams($catID)
    {
        $category_model = new shopCategoryModel();
        $category = $category_model->getById($catID);

        if ($category['filter']) {
            $filter_ids = explode(',', $category['filter']);
            $feature_model = new shopFeatureModel();
            $features = $feature_model->getById(array_filter($filter_ids, 'is_numeric'));
            if ($features) {
                $features = $feature_model->getValues($features);
            }
            // if static category
            if (!$category['type']) {
                $product_features_model = new shopProductFeaturesModel();
                if ($category['include_sub_categories']) {
                    $cids = $category_model->descendants($category, true)->select('id')->where('type = ' . shopCategoryModel::TYPE_STATIC)->fetchAll(null, true);
                    $category_values = $product_features_model->getValuesByCategory($cids);
                } else {
                    $category_values = $product_features_model->getValuesByCategory($category['id']);
                }
            }

            $filters = array();
            foreach ($filter_ids as $fid) {
                if ($fid == 'price') {
                    $filters['price'] = true;
                } elseif (isset($features[$fid])) {
                    if ($category['type'] || isset($category_values[$fid])) {
                        $filters[$fid] = $features[$fid];
                        if (false && ($filters[$fid]['type'] == shopFeatureModel::TYPE_BOOLEAN)) {
                            unset($filters[$fid]['values'][0]);
                        } else {
                            if (isset($category_values[$fid])) {
                                foreach ($filters[$fid]['values'] as $v_id => $v) {
                                    if (!in_array($v_id, $category_values[$fid])) {
                                        unset($filters[$fid]['values'][$v_id]);
                                    }
                                }
                            }
                        }
                    }
                }
            }

            return $filters;
        }
    }

    public function countFilteredProducts() {
        $collection = new shopProductsCollection($hash,array('filters'=>true));
        return $collection->count();
    }
}
