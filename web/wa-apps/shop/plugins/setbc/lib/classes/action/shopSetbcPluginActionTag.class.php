<?php


class shopSetbcPluginActionTag extends shopSetbcPluginAction
{
    private function processing($action)
    {
        $model_tag = new shopTagModel();
        $model_p_tag = new shopProductTagsModel();
        $tag_ids = explode(',', $action['value']);
        $tags = $model_tag->getByField('id', $tag_ids, 'name');
        $tags_name = array_keys($tags);
        switch ($action['act']) {
            case 'clear':
                $model_p_tag->deleteByProducts($this->product_ids);
                break;
            case 'set':
                foreach ($this->product_ids as $product_id) {
                    if (isset($action['del_other'])) {
                        $model_p_tag->deleteByProducts($this->product_ids);
                    }
                    $model_p_tag->addTags($product_id, $tags_name);
                }
                break;
            case 'del':
                $model_p_tag->delete($this->product_ids, $tag_ids);
                break;
        }
    }

    protected function applyTagSet($action)
    {
        $this->processing($action);
    }

    protected function applyTagDel($action)
    {
        $this->processing($action);
    }

    protected function applyTagClear($action)
    {
        $this->processing($action);
    }

    protected function correctBaseHtmlControl($action, &$params)
    {
        waHtmlControl::registerControl('SetbcMultiValue', array(
            'shopSetbcPluginHtmlControl',
            'getMultivalueHtmlControl'
        ));
        $model_tag = new shopTagModel();
        $tags = $model_tag->getAll('id');
        foreach ($tags as $tag) {
            $values[] = array(
                'value' => $tag['id'],
                'title' => $tag['name']
            );
        }
        $params['options'] = $this->sortArray($values, 'title');
        $params['type_value'] = $action['param'];
        $params['control_type'] = 'SetbcMultiValue';
    }
}