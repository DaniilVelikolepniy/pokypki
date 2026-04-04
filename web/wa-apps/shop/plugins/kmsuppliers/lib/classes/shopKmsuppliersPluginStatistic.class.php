<?php

/**
 * Class shopKmsuppliersPluginStatistic
 *
 * @property integer $import
 * @property integer $import_log
 * @property integer $import_skus
 * @property integer $markup
 * @property integer $sku
 * @property integer $supplier
 */
class shopKmsuppliersPluginStatistic
{
    /**
     * @var waModel
     */
    protected $model;

    protected $tables;

    public function __construct()
    {
        $this->tables = array('import', 'import_log', 'import_skus', 'markup', 'sku', 'supplier', 'import_history');
    }

    protected function getModel()
    {
        if ($this->model === null) {
            $this->model = new waModel();
        }
        return $this->model;
    }

    public function __get($name)
    {
        if (in_array($name, $this->tables)) {
            return $this->getTotal($name);
        }
    }

    public function __set($name, $value)
    {
    }

    public function __isset($name)
    {
        return false;
    }

    protected function getTotal($table)
    {
        return $this->getModel()->query('SELECT count(*) FROM shop_kmsuppliers_' . $table)->fetchField();
    }
}
