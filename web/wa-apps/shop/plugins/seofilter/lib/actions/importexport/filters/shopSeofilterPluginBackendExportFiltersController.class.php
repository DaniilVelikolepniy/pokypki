<?php

class shopSeofilterPluginBackendExportFiltersController extends shopSeofilterCsvExportController
{
    protected function init()
    {
        parent::init();

        $this->buildFiltersQueue();

        $this->data['fields'] = shopSeofilterFilterFieldModel::getAllFields();
    }

    private function buildFiltersQueue()
    {
        $filter_model = new shopSeofilterFilterModel();

        $filter_ids = [];
        foreach ($filter_model->select('id')->query() as $row) {
            $filter_ids[] = $row['id'];
        }

        $this->data['filter_ids'] = $filter_ids;
        $this->data['offset'] = 0;
    }

    protected function getMap()
    {
        $map = [
            'id' => 'Id',
            'status' => 'Статус фильтра',
            'storefronts_encoded' => 'Витрины',
            'categories_encoded' => 'Категории',
            'features' => 'Характеристики (только чтение)',
            'seo_name' => 'SEO наименование',
            'default_product_sort' => 'Сортировка товаров',
            'url' => 'URL',
        ];

        $fields = shopSeofilterFilterFieldModel::getAllFields();
        foreach ($fields as $field_id => $name) {
            $map["field_values:{$field_id}"] = "Поле №{$field_id}: {$name}";
        }

        return $map;
    }

    protected function isDone()
    {
        return $this->isFiltersQueueEmpty();
    }

    protected function step()
    {
        $filter_id = $this->getFilterIdFromQueue();
        $exported_filter = $this->getExportedFilter($filter_id);
        if ($exported_filter) {
            $this->write($exported_filter);
        }
        $this->popFiltersQueue();

        return true;
    }

    private function getFilterIdFromQueue()
    {
        return $this->data['filter_ids'][$this->data['offset']];
    }

    private function popFiltersQueue()
    {
        $this->data['offset']++;
    }

    private function isFiltersQueueEmpty()
    {
        return $this->data['offset'] === count($this->data['filter_ids']);
    }

    protected function getInfo()
    {
        return [
            'processId' => $this->processId,
            'offset' => $this->data['offset'],
            'filters_count' => count($this->data['filter_ids']),
        ];
    }

    private function getExportedFilter($filter_id)
    {
        $filter_ar = new shopSeofilterFilter();
        $filter = $filter_ar->getById($filter_id);

        if (!$filter) {
            return null;
        }

        return [
            'id' => $filter->id,
            'status' => $filter->is_enabled,
            'storefronts_encoded' => shopSeofilterImportexportHelper::encodeFilterUsage($filter->storefronts_use_mode, $filter->filter_storefronts),
            'categories_encoded' => shopSeofilterImportexportHelper::encodeFilterUsage($filter->categories_use_mode, $filter->filter_categories),
            'features' => shopSeofilterImportexportHelper::formatFeatureValues($filter->featureValues, $filter->featureValueRanges),
            'seo_name' => $filter->seo_name,
            'default_product_sort' => $filter->default_product_sort,
            'url' => $filter->url,
            'field_values' => $filter->fields,
        ];
    }
}
