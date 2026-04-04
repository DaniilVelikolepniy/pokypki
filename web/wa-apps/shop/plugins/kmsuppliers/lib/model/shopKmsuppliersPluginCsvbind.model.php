<?php

class shopKmsuppliersPluginCsvbindModel extends waModel
{
    protected $table = 'shop_kmsuppliers_csvbind';

    public function clear($id)
    {
        return $this->deleteByField('supplier_id', $id);
    }

    public function countSupplier($id)
    {
        return $this->countByField('supplier_id', $id);
    }

    public function deleteArticle($article_id)
    {
        return $this->exec("DELETE skc FROM {$this->table} skc
                          INNER JOIN shop_kmsuppliers_sku sks 
                            ON sks.article = skc.article 
                            AND sks.supplier_id = skc.supplier_id 
                            AND sks.id = i:article_id",
            array(
                'article_id'  => $article_id,
            ));
    }
}