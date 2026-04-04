<?php

class shopSeofilterFeatureValuesCombination
{
    private $filter_id;
    private $feature_values;

    public function __construct($filter_id, $feature_values)
    {
        $this->filter_id = $filter_id;
        $this->feature_values = $feature_values;
    }

    public function getFilterId()
    {
        return $this->filter_id;
    }

    public function getFeatureValues()
    {
        return $this->feature_values;
    }

    /**
     * @param $feature_id
     * @param $value_id
     * @return array
     * @throws shopSeofilterNoFeatureValueInCombination
     */
    public function getFeatureValuesWithoutOneValue($feature_id, $value_id)
    {
        $feature_values = $this->getFeatureValues();

        if (
            !isset($feature_values[$feature_id])
            || !isset($feature_values[$feature_id][$value_id])
        ) {
            throw new shopSeofilterNoFeatureValueInCombination();
        }

        unset($feature_values[$feature_id][$value_id]);

        return $feature_values;
    }

    /**
     * @param $feature_id
     * @return array
     * @throws shopSeofilterNoFeatureValueInCombination
     */
    public function getFeatureValuesWithoutOneFeature($feature_id)
    {
        $feature_values = $this->getFeatureValues();

        if (!isset($feature_values[$feature_id])) {
            throw new shopSeofilterNoFeatureValueInCombination();
        }

        unset($feature_values[$feature_id]);

        return $feature_values;
    }
}
