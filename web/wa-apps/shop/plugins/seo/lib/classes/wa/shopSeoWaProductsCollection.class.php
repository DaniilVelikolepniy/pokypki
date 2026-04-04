<?php

class shopSeoWaProductsCollection extends shopProductsCollection
{
    public function getPriceRangeWithoutZero()
    {
        $skus_alias = $this->addJoin([
            'table' => 'shop_product_skus',
            'on' => ':table.product_id = p.id',
            'where' => version_compare('8.17.0', wa()->getVersion('shop'), '<=')
                ? ':table.available > 0 AND :table.status > 0 AND :table.primary_price > 0'
                : ':table.available > 0 AND :table.primary_price > 0',
        ]);
        $select = "SELECT MIN({$skus_alias}.primary_price) min, MAX({$skus_alias}.primary_price) max ";
        $full_sql = $select . $this->getSQL();
        $data = $this->getModel()->query($full_sql)->fetch();

        return array(
            'min' => (double)(isset($data['min']) ? $data['min'] : 0),
            'max' => (double)(isset($data['max']) ? $data['max'] : 0),
        );
    }
}
