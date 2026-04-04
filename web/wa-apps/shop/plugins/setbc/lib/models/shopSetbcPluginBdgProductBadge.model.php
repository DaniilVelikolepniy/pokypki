<?php

class shopSetbcPluginBdgProductBadgeModel extends shopBdgPluginProductBadgeModel
{

    public function setProductsBadges($product_ids, $badges_ids)
    {
        $data = $this->prepareData($product_ids, $badges_ids);
        $this->multipleInsert($data);
        $this->updateCode();
    }

    public function delProductsBadges($product_ids, $badges_ids = array())
    {
        if($badges_ids) {
            $data = $this->prepareData($product_ids, $badges_ids);
            foreach ($data as $value) {
                $this->deleteByField($value);
            }
        } else{
            $this->deleteByField('product_id', $product_ids);
        }
        $this->updateCode();
    }

    protected function prepareData($product_ids, $badges_ids)
    {
        is_string($product_ids) ? $product_ids = explode(',', $product_ids) : $product_ids;
        is_string($badges_ids) ? $badges_ids = explode(',', $badges_ids) : $badges_ids;
        $data = array();
        foreach ($product_ids as $product_id) {
            foreach ($badges_ids as $badge_id) {
                $data[] = array(
                    'product_id' => $product_id,
                    'badge_id' => $badge_id
                );
            }
        }
        return $data;
    }
}