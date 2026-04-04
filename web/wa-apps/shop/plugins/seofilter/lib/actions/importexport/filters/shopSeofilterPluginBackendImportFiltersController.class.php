<?php

class shopSeofilterPluginBackendImportFiltersController extends shopSeofilterCsvImportController
{
    protected function init()
    {
        parent::init();

        $fields = shopSeofilterFilterFieldModel::getAllFields();
        $this->data['field_ids'] = array_keys($fields);
        $this->data['offset'] = $this->offset();
        $this->data['size'] = $this->size();
        $this->data['clear'] = $this->clear();
    }

    protected function getMap()
    {
        $source_map = [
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
        foreach ($fields as $field_id => $field_name) {
            $source_map["field_values:{$field_id}"] = "Поле №{$field_id}";
        }

        $header = $this->getHeader();
        $map = [];

        foreach ($header as $i => $column) {
            if (preg_match('/Поле №\d+/u', $column, $matches)) {
                $column = $matches[0];
            }

            $key = array_search($column, $source_map);

            if ($key) {
                $map[$key] = $i;
            }
        }

        return $map;
    }

    protected function isDone()
    {
        return $this->data['offset'] == $this->data['size'];
    }

    protected function step()
    {
        $imported_filter = $this->read();

        if (!is_null($imported_filter)) {
            $this->handleFilter($imported_filter);
        }

        $this->data['offset'] = $this->offset();

        return true;
    }

    protected function getInfo()
    {
        return array(
            'processId' => $this->processId,
            'offset' => $this->data['offset'],
            'size' => $this->data['size'],
        );
    }

    private function handleFilter($imported_filter)
    {
        $filter_ar = new shopSeofilterFilter();

        $filter_id = $imported_filter['id'];
        $filter = $filter_ar->getById($filter_id);
        if (!$filter) {
            return;
        }

        $this->updateStatus($filter, $imported_filter);
        $this->updateStorefronts($filter, $imported_filter);
        $this->updateCategories($filter, $imported_filter);
        $this->updateSeoName($filter, $imported_filter);
        $this->updateDefaultSort($filter, $imported_filter);
        $this->updateUrl($filter, $imported_filter);

        $filter->save();

        $this->saveFieldValues($filter, $imported_filter);
    }

    private function updateStatus(shopSeofilterFilter $filter, $imported_filter)
    {
        if (!array_key_exists('status', $imported_filter)) {
            return;
        }

        $status = strval($imported_filter['status']);
        if ($status === '1') {
            $filter->is_enabled = shopSeofilterFilter::ENABLED;
        } elseif ($status === '0') {
            $filter->is_enabled = shopSeofilterFilter::DISABLED;
        }
    }

    private function updateStorefronts(shopSeofilterFilter $filter, $imported_filter)
    {
        if (!array_key_exists('storefronts_encoded', $imported_filter) || !is_string($imported_filter['storefronts_encoded'])) {
            return;
        }

        $storefronts_encoded = trim($imported_filter['storefronts_encoded']);
        list($use_mode, $storefronts) = shopSeofilterImportexportHelper::decodeFilterUsage($storefronts_encoded);

        $filter->storefronts_use_mode = $use_mode;
        $filter->filter_storefronts = $storefronts;
    }

    private function updateCategories(shopSeofilterFilter $filter, $imported_filter)
    {
        if (!array_key_exists('categories_encoded', $imported_filter) || !is_string($imported_filter['categories_encoded'])) {
            return;
        }

        $categories_encoded = trim($imported_filter['categories_encoded']);
        list($use_mode, $category_ids) = shopSeofilterImportexportHelper::decodeFilterUsage($categories_encoded);

        $filter->categories_use_mode = $use_mode;
        $filter->filter_categories = $category_ids;
    }

    private function updateSeoName(shopSeofilterFilter $filter, $imported_filter)
    {
        if (!array_key_exists('seo_name', $imported_filter) || !is_string($imported_filter['seo_name'])) {
            return;
        }

        $filter->seo_name = trim($imported_filter['seo_name']);
    }

    private function updateDefaultSort(shopSeofilterFilter $filter, $imported_filter)
    {
        if (
            (!array_key_exists('default_product_sort', $imported_filter) || !is_string($imported_filter['default_product_sort']))
            && $this->data['clear'] != 'on'
        ) {
            return;
        }

        if ($this->data['clear'] == 'on') {
            $sort = empty($imported_filter['default_product_sort']) ? '' : trim($imported_filter['default_product_sort']);
            $filter->default_product_sort = $sort;
        } else {
            $sort = trim($imported_filter['default_product_sort']);
            if (array_key_exists($sort, shopSeofilterImportexportHelper::getAvailableFilterSortOptions())) {
                $filter->default_product_sort = $sort;
            }
        }
    }

    private function updateUrl(shopSeofilterFilter $filter, $imported_filter)
    {
        if (!array_key_exists('url', $imported_filter) || !is_string($imported_filter['url'])) {
            return;
        }

        $url = trim($imported_filter['url']);
        if ($url === '') {
            return;
        }

        $filter_model = new shopSeofilterFilterModel();
        $count = $filter_model
            ->select('COUNT(*)')
            ->where('id != :id', ['id' => $filter->id])
            ->where('url = :url', ['url' => $url])
            ->fetchField();

        $url_is_unique = intval($count) === 0;
        if ($url_is_unique) {
            $filter->url = $url;
        }
    }

    private function saveFieldValues(shopSeofilterFilter $filter, $imported_filter)
    {
        if (
            (!array_key_exists('field_values', $imported_filter) || !is_array($imported_filter['field_values']))
            && $this->data['clear'] !== 'on'
        ) {
            return;
        }

        $value_model = new shopSeofilterFilterFieldValueModel();
        $field_ids = $this->data['field_ids'];
        $values = array_fill_keys($field_ids, '');

        foreach ($field_ids as $field_id) {
            if (!array_key_exists($field_id, $imported_filter['field_values'])) {
                continue;
            }

            $value = $imported_filter['field_values'][$field_id];
            $values[$field_id] = is_string($value)
                ? trim($value)
                : '';
        }

        $value_model->setFilterValues($filter->id, $values);
    }
}
