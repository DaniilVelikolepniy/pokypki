<?php

class shopCategorywithsizePlugin extends shopPlugin
{
    protected function service()
    {
        return new shopCategorywithsizePluginCategoryService();
    }

    public function backendCategoryDialog($params)
    {
        return $this->service()->backendCategoryDialog($params);
    }

    public function frontendProductsCollection(&$params)
    {
        return $this->service()->frontendProductsCollection($params);
    }

    public function frontendCategory($params)
    {
        return $this->service()->frontendCategory($params);
    }

    public function frontendProduct($params)
    {
        return $this->service()->frontendProduct($params);
    }
}
