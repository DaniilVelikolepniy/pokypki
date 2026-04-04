<?php

/*
 * @author Gaponov Igor <gapon2401@gmail.com>
 */

class shopTinycompressModel extends waModel
{

    protected $table = 'shop_tinycompress';

    public function getCompressedImages($product_ids = null)
    {
        $images = array();
        $sql = "SELECT * FROM {$this->table}";
        if (is_array($product_ids)) {
            $sql .= " WHERE product_id IN ('" . implode("','", $this->escape($product_ids, 'int')) . "')";
        } elseif ($product_ids) {
            $sql .= " WHERE product_id = '" . (int) $product_ids . "'";
        }
        foreach ($this->query($sql) as $r) {
            $images[$r['product_id']][$r['image_id']][] = $r['filename'];
        }
        return $images;
    }

}
