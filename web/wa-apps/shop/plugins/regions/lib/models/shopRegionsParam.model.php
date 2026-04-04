<?php

class shopRegionsParamModel extends waModel
{
    protected $table = 'shop_regions_param';

    public static function getAllParams()
    {
        $model = new self();

        return $model
            ->select('id,name')
            ->order('sort ASC')
            ->fetchAll('id', true);
    }

    public function deleteAll()
    {
        return $this->query('DELETE FROM `' . $this->table . '`');
    }
}
