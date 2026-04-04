<?php

class shopSeofilterCatalogCacheQueueRepository
{
    private $cache_queue_model;
    private $cache_queue_param_model;

    public function __construct()
    {
        $this->cache_queue_model = new shopSeofilterCatalogCacheQueueModel();
        $this->cache_queue_param_model = new shopSeofilterCatalogCacheQueueParamModel();
    }

    public function deleteAll()
    {
        $this->cache_queue_model->truncate();
        $this->cache_queue_param_model->truncate();
    }
}
