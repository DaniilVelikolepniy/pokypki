<?php


class shopSetbcPluginActionType extends shopSetbcPluginAction
{
    protected function apply($action)
    {
        $model_product = new shopProductModel();
        $model_product->updateByField(array(
            'id' => $this->product_ids
        ), array(
            'type_id' => $action['value']
        ));
        $this->checkCorrectClassifiersValues('type', explode(',', $action['value']));
    }

    protected function correctBaseHtmlControl($action, &$params)
    {
        $model_type = new shopTypeModel();
        $types = $model_type->getAll('id');
        foreach ($types as $type) {
            $values[] = array(
                'value' => $type['id'],
                'title' => $type['name']
            );
        }
        if ($values) {
            $values = $this->sortArray($values, 'title');
        }
        $params['options'] = array_merge(array(array('value' => 'no_value', 'title' => shopSetbcPluginTextHelper::OPTION_SELECT_VALUE)), $values);
        $params['control_type'] = waHtmlControl::SELECT;
    }
}