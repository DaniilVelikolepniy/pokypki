<?php

class shopRegionsCityMetaKeywordsOptimizer extends shopRegionsMetaKeywordsOptimizer
{
    protected function getTemplate()
    {
        $settings = shopRegionsSettings::getInstance();

        return $settings->meta_keywords;
    }

    protected function getReplacer()
    {
        return new shopRegionsCityReplacesSet($this->getTemplateView());
    }
}
