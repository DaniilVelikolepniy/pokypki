<?php

class shopRegionsCityMetaTitleOptimizer extends shopRegionsMetaTitleOptimizer
{
    protected function getTemplate()
    {
        $settings = shopRegionsSettings::getInstance();

        return $settings->meta_title;
    }

    protected function getReplacer()
    {
        return new shopRegionsCityReplacesSet($this->getTemplateView());
    }
}
