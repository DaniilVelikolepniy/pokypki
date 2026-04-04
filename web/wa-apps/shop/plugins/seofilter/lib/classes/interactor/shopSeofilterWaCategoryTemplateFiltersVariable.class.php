<?php

class shopSeofilterWaCategoryTemplateFiltersVariable
{
    private $template_filters;
    private $is_smartfilters_format = false;

    private function __construct(&$template_filters)
    {
        $this->template_filters = $template_filters;
        $this->is_smartfilters_format = $this->detectSmartfiltersFormat($template_filters);
    }

    /**
     * @param $template_filters
     * @return bool
     */
    private function detectSmartfiltersFormat(&$template_filters)
    {
        if (!is_array($template_filters)) {
            return false;
        }

        foreach (array_keys($template_filters) as $key) {
            if (!wa_is_int($key) && $key !== 'price') {
                return true;
            }
        }

        return false;
    }

    /**
     * экономия памяти
     * @param array $template_filters
     * @return shopSeofilterWaCategoryTemplateFiltersVariable
     */
    public static function buildByValueReference(&$template_filters)
    {
        return new self($template_filters);
    }

    public function getValue()
    {
        return $this->template_filters;
    }

    public function isEmpty()
    {
        return !is_array($this->template_filters) || count($this->template_filters) === 0;
    }

    public function haveFeatureValue($feature_id, $value_id)
    {
        $key = $this->getTemplateFiltersKey($feature_id);

        return isset($this->template_filters[$key]) && isset($this->template_filters[$key]['values'][$value_id]);
    }

    public function addSeofilterUrl($feature_id, $value_id, $filter_id, $filter_frontend_url)
    {
        $key = $this->getTemplateFiltersKey($feature_id);

        $this->template_filters[$key]['seofilter'][$value_id] = [
            'filter_id' => $filter_id,
            'frontend_url' => $filter_frontend_url,
        ];
    }

    public function getFilterUrl($feature_id, $value_id)
    {
        $key = $this->getTemplateFiltersKey($feature_id);

        return ifset($this->template_filters, $key, 'seofilter', $value_id, 'frontend_url', null);
    }

    private function getTemplateFiltersKey($feature_id)
    {
        if ($feature_id === 'price') {
            return 'price';
        }

        if ($this->is_smartfilters_format) {
            $feature = shopSeofilterFilterFeatureValuesHelper::getFeatureById($feature_id);

            if ($feature) {
                return $feature->code;
            }
        }

        return $feature_id;
    }
}
