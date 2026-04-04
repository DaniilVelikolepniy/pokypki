<?php


class shopSetbcPluginConditionService extends shopSetbcPluginCondition
{
    protected function check($condition)
    {
        $model_service = new shopServiceModel();
        $model_product = new shopProductModel();
        $model_product_service = new shopProductServicesModel();
        $model_type_services = new shopTypeServicesModel();
        $service_ids = explode(',', $this->escapeData($condition['value']));
        switch ($condition['cond']) {
            case 'EMPTY':
            case 'NOT EMPTY':
                $services = $model_service->getAll('id');
                $service_ids = array_keys($services);
                $condition['cond'] == 'EMPTY' ? $cond = 'NOT IN' : $cond = 'IN';
                break;
            case 'NOT IN':
            case 'IN':
                $services = $model_service->getByField(array('id' => $service_ids), 'id');
                $cond = $condition['cond'];
                break;
        }
        if (!$services) {
            throw new waException();
        }
        $product_services = array_keys($model_product_service->getByField(array('service_id' => $service_ids, 'status' => 1), 'product_id'));
        $type_services = array_keys($model_type_services->getByField(array('service_id' => $service_ids), 'type_id'));
        $product_ids = array_merge($product_services, array_keys($model_product->getByField(array('type_id' => $type_services), 'id')));
        $this->condition_collection->addWhere('p.id ' . $cond . '(' . shopSetbcPluginHelper::escapeIds($product_ids) . ')');
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        waHtmlControl::registerControl('SetbcMultiValue', array(
            'shopSetbcPluginHtmlControl',
            'getMultivalueHtmlControl'
        ));
        $params['control_type'] = 'SetbcMultiValue';
        if ($params['disabled']) {
            $params['additionals'][] = 'disabled';
        }
    }

    protected function getHtmlControlValues($condition, &$params)
    {
        return array(
            array('value' => 'IN', 'title' => shopSetbcPluginTextHelper::OPTION_ASSIGNED),
            array('value' => 'NOT IN', 'title' => shopSetbcPluginTextHelper::OPTION_NOT_ASSIGNED),
            array('value' => 'NOT EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_NOT_EMPTY),
            array('value' => 'EMPTY', 'title' => shopSetbcPluginTextHelper::OPTION_EMPTY)
        );
    }

    public static function getValues()
    {
        $model_service = new shopServiceModel();
        $services = $model_service->getAll();
        foreach ($services as $service) {
            $values[] = array(
                'value' => $service['id'],
                'title' => $service['name']
            );
        }
        return shopSetbcPluginWorker::sortArray($values, 'title');
    }
}