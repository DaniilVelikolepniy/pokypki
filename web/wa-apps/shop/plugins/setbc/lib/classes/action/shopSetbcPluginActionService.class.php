<?php


class shopSetbcPluginActionService extends shopSetbcPluginAction
{
    protected function applyServiceSet($action)
    {
        $model_product = new shopProductModel();
        $model_product_services = new shopProductServicesModel();
        $model_service_variants = new shopServiceVariantsModel();
        $model_service_types = new shopTypeServicesModel();
        $new_service_products = array();
        if (ifset($action['del_other'])) {
            $model_product_services->deleteByProducts($this->product_ids);
        }
        $service_ids = explode(',', $action['value']);
        $service_types = $model_service_types->where('service_id IN(?)', $service_ids)->fetchAll('service_id', 2);
        $service_products = $model_product_services->where('product_id in (?) AND service_id in (?)', $this->product_ids, $service_ids)->fetchAll('product_id', 2);
        if (!$services = $model_service_variants->where('service_id IN(?)', $service_ids)->fetchAll('service_id', 2)) {
            return;
        }
        $products = $model_product->getById($this->product_ids);
        foreach ($services as $service_id => $variants) {
            foreach ($products as $product_id => $product) {
                $is_set_product_service = false;
                if (in_array($product['type_id'], $service_types[$service_id])) {
                    $is_set_product_service = true;
                }
                if (!$is_set_product_service && isset($service_products[$product_id])) {
                    foreach ($service_products[$product_id] as $product_variant) {
                        if ($product_variant['service_id'] == $service_id) {
                            $is_set_product_service = true;
                            break;
                        }
                    }
                }
                if ($is_set_product_service) {
                    continue;
                }
                foreach ($variants as $variant) {
                    $new_service_products[] = array(
                        'product_id' => $product_id,
                        'service_id' => $service_id,
                        'service_variant_id' => $variant['id']
                    );
                }
            }
        }
        if ($new_service_products) {
            $model_product_services->multipleInsert($new_service_products);
        }
        $this->checkCorrectClassifiersValues('service', explode(',', $action['value']));
    }

    protected function applyServiceDel($action)
    {
        $model_product_services = new shopProductServicesModel();
        $model_product_services->deleteByProducts($this->product_ids, explode(',', $action['value']));
    }

    protected function correctBaseHtmlControl($action, &$params)
    {
        waHtmlControl::registerControl('SetbcMultiValue', array(
            'shopSetbcPluginHtmlControl',
            'getMultivalueHtmlControl'
        ));
        $model_service = new shopServiceModel();
        $services = $model_service->getAll();
        foreach ($services as $service) {
            $values[] = array(
                'value' => $service['id'],
                'title' => $service['name']
            );
        }
        $params['options'] = $this->sortArray($values, 'title');
        $params['type_value'] = $action['param'];
        $params['control_type'] = 'SetbcMultiValue';
    }
}