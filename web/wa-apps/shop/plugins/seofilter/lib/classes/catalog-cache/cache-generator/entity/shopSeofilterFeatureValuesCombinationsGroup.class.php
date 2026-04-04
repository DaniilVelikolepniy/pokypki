<?php

class shopSeofilterFeatureValuesCombinationsGroup
{
    private $combinations;

    /**
     * @param shopSeofilterFeatureValuesCombination[] $combinations
     */
    public function __construct($combinations)
    {
        $this->combinations = $combinations;
    }

    /**
     * @return shopSeofilterFeatureValuesCombination[]
     */
    public function getCombinations()
    {
        return $this->combinations;
    }
}
