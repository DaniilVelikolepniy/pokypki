<?php

class shopSeofilterCatalogCacheQueuePushedItem
{
    private $filter_id;
    private $feature_values_count;
    private $range_feature_values_count;

    public function __construct($filter_id, $feature_values_count, $range_feature_values_count)
    {
        $this->filter_id = $filter_id;
        $this->feature_values_count = $feature_values_count;
        $this->range_feature_values_count = $range_feature_values_count;
    }

    public function getFilterId()
    {
        return $this->filter_id;
    }

    public function getFeatureValuesCount()
    {
        return $this->feature_values_count;
    }

    public function getRangeFeatureValuesCount()
    {
        return $this->range_feature_values_count;
    }
}
