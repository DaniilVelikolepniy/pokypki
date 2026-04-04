<?php

class shopSeofilterCatalogCacheQueueItem
{
    private $filter_id;
    private $feature_values;
    private $range_feature_values;

    public function __construct($filter_id, $feature_values, $range_feature_values)
    {
        $this->filter_id = intval($filter_id);
        $this->feature_values = $feature_values;
        $this->range_feature_values = $range_feature_values;
    }

    /**
     * @return int
     */
    public function getFilterId()
    {
        return $this->filter_id;
    }

    /**
     * @return array
     */
    public function getFeatureValues()
    {
        return $this->feature_values;
    }

    /**
     * @return array
     */
    public function getRangeFeatureValues()
    {
        return $this->range_feature_values;
    }

    public function isFilterWithRangeValues()
    {
        return count($this->range_feature_values) > 0;
    }

    public function getFeatureValuesCount()
    {
        return $this->countValues($this->feature_values);
    }

    private function countValues($feature_values)
    {
        $count = 0;

        foreach ($feature_values as $values) {
            $count += count($values);
        }

        return $count;
    }

    public function isValidFilter()
    {
        $ar = new shopSeofilterFilter();
        return $ar->getById($this->filter_id);
    }
}
