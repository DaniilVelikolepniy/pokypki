<?php

/**
 * Class shopKmsuppliersPluginApplyService
 */
abstract class shopKmsuppliersPluginApplyService
{
    /**
     * @var shopKmsuppliersPluginApplyStorage
     */
    protected $storage;

    /**
     * @var array
     */
    protected $skus;

    /**
     * @var shopKmsuppliersPluginImportLogModel
     */
    protected $sil;

    /**
     * @var shopProductSkusModel
     */
    protected $sskum;

    /**
     * @var shopProductModel
     */
    protected $product_model;

    /**
     * @var array
     */
    protected $show_products = [];

    /**
     * @var array
     */
    protected $hide_products = [];

    /**
     * @var array
     */
    protected $default_products = [];

    /**
     * @var array
     */
    protected $update_data = [];

    /**
     * @var array
     */
    protected $savedProducts = [];

    /**
     * @return array
     */
    public function getSavedProducts()
    {
        return $this->savedProducts;
    }

    /**
     * @param array $savedProducts
     */
    public function setSavedProducts($savedProducts)
    {
        $this->savedProducts = $savedProducts;
    }


    /**
     * @return array
     */
    public function getUpdateData()
    {
        return $this->update_data;
    }

    /**
     * @param array $update_data
     */
    public function setUpdateData($update_data)
    {
        $this->update_data = $update_data;
    }

    /**
     * @return array
     */
    public function getShowProducts()
    {
        return $this->show_products;
    }

    /**
     * @param array $show_products
     */
    public function setShowProducts($show_products)
    {
        $this->show_products = $show_products;
    }

    /**
     * @return array
     */
    public function getHideProducts()
    {
        return $this->hide_products;
    }

    /**
     * @param array $hide_products
     */
    public function setHideProducts($hide_products)
    {
        $this->hide_products = $hide_products;
    }

    /**
     * @return array
     */
    public function getDefaultProducts()
    {
        return $this->default_products;
    }

    /**
     * @param array $default_products
     */
    public function setDefaultProducts($default_products)
    {
        $this->default_products = $default_products;
    }

    /**
     * shopKmsuppliersPluginApplyService constructor.
     *
     * @param $storage shopKmsuppliersPluginApplyStorage
     */
    public function __construct($storage)
    {
        $this->storage = $storage;

        $this->sil = new shopKmsuppliersPluginImportLogModel();
        $this->sskum = new shopProductSkusModel();
        $this->product_model = new shopProductModel();
    }

    /**
     * Проверяет всё ли закончилось
     *
     * @return bool
     */
    public function ready()
    {
        return $this->getStorage()->offset >= $this->getStorage()->total;
    }

    /**
     * @return bool
     */
    abstract public function start();

    /**
     * @return bool
     */
    abstract public function step();

    /**
     * @return bool
     */
    abstract public function finish();

    /**
     * @return shopKmsuppliersPluginApplyStorage
     */
    public function getStorage()
    {
        return $this->storage;
    }

    /**
     * @return array
     */
    public function getSkus()
    {
        return $this->skus;
    }
}