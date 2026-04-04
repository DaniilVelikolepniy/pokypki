<?php

class shopSeofilterLinks
{
    protected $storefront;
    protected $category_id;
    protected $category;
    protected $disabled_links_model;
    protected $disabled_extends_model;
    protected $group_links_model;
    protected $seofilter_filter_feature_value_model;
    protected $seofilter_filter_feature_value_range_model;
    protected $tree_settings;
    protected $filter_storage;
    protected $settings;

    protected $route;
    protected $filter = false;

    public function __construct($storefront, $category_id)
    {
        $this->storefront = $storefront;
        $this->category_id = $category_id;
        $this->disabled_links_model = new shopSeofilterDisabledLinksModel();
        $this->disabled_extends_model = new shopSeofilterDisabledExtendsModel();
        $this->group_links_model = new shopSeofilterGroupLinksModel();
        $this->seofilter_filter_feature_value_model = new shopSeofilterFilterFeatureValueModel();
        $this->seofilter_filter_feature_value_range_model = new shopSeofilterFilterFeatureValueRangeModel();
        $this->tree_settings = new shopSeofilterFilterTreeSettings();
        $this->filter_storage = new shopSeofilterFiltersStorage();
        $this->settings = shopSeofilterBasicSettingsModel::getSettings();
    }

    private function getCategory()
    {
        if (!isset($this->category)) {
            $this->category = (new shopCategoryModel())->getById($this->category_id);
        }

        return $this->category;
    }

    private function getUrlType()
    {
        $route = $this->getRoute();

        return is_array($route) && array_key_exists('url_type', $route)
            ? $route['url_type']
            : '0';
    }

    private function getRoute()
    {
        if (!isset($this->route)) {
            $routing = wa()->getRouting();
            $this->route = $routing->getRoute();
        }

        return $this->route;
    }

    public function useFilter()
    {
        $this->filter = true;
    }

    public function getLinks()
    {
        return $this->fetchFiltersFromNewCache();
    }

    private function fetchFiltersFromNewCache()
    {
        if ($this->storefront === '*') {
            $filters_collection = new shopSeofilterLinksCachedCategoryFiltersCollection();

            $filters_iterator = $filters_collection
                ->setCategoryId($this->category_id)
                ->createIterator();
        } else {
            $storefront_config_repository = new shopSeofilterWaStorefrontConfigRepository();
            $cache_repository = new shopSeofilterCatalogCacheRepository();

            $storefront_config = $storefront_config_repository->getStorefrontConfig($this->storefront);

            $filters_iterator = $cache_repository->getCategoriesFiltersCollection()
                ->setCategoryId($this->category_id)
                ->setProductTypesHash($storefront_config->getProductTypesHash())
                ->setStorefront($storefront_config->getStorefront())
                ->setShownOutOfStock($storefront_config->isShowOutOfStock())
                ->createIterator();
        }

        $settings = shopSeofilterBasicSettingsModel::getSettings();
        $filter_url = new shopSeofilterFilterUrl($settings->url_type, $this->getUrlType());
        $filters = [];

        foreach ($filters_iterator as $filter) {
            $filter = $this->filter_storage->getById($filter->getId());

            if (!$filter || !$this->tree_settings->isFilterEnabled($this->storefront, $this->category_id, $filter)) {
                continue;
            }

            $filters[] = $filter;
        }

        if (count($filters) === 0) {
            return [];
        }

        foreach ($filters as $filter) {
            $link = [];

            $link['id'] = $filter->id;
            $link['label'] = $filter->seo_name;
            $link['url'] = $filter->url;
            $link['frontend_url'] = $filter_url->getFrontendPageUrl($this->getCategory(), $filter->url);
            $link['filter_params'] = $this->getFilterParams($filter->id);

            $links[] = $link;
        }

        $this->filter($links);

        if ($this->getLinksSort() === 'name') {
            usort($links, [$this, 'compareLinksByLabel']);
        }

        return $links;
    }

    public function getGroupedLinks()
    {
        $links = $this->getLinks();

        $compare_storefront = $this->getCompareStorefront();

        $group_links = [];

        $group_links_rows = $this->group_links_model
            ->select('*')
            ->where('storefront = :storefront', ['storefront' => $compare_storefront])
            ->where('category_id = :category_id', ['category_id' => $this->category_id])
            ->query();

        foreach ($group_links_rows as $group_links_row) {
            $group_links[$group_links_row['filter_id']][$group_links_row['filter_url']] = $group_links_row;
        }

        $grouped_links = [];

        foreach ($links as $link) {
            $group_link = ifset($group_links, $link['id'], $link['url'], null);

            $group_key = -1;
            $group_title = '';
            $sort = 0;

            if ($group_link) {
                $group_key = $group_link['title_sort'];
                $group_title = $group_link['title'];
                $sort = $group_link['sort'];
            }

            if (!array_key_exists($group_key, $grouped_links)) {
                $grouped_links[$group_key] = [
                    'title' => $group_title,
                    'group_key' => $group_key,
                    'links' => [],
                ];
            }

            $link['sort'] = $sort;

            $grouped_links[$group_key]['links'][] = $link;
        }

        $grouped_links_ = [];
        $group_keys = array_keys($grouped_links);
        sort($group_keys);

        foreach ($group_keys as $group_key) {
            if ($group_key == '-1') {
                continue;
            }

            $links_sorted = $grouped_links[$group_key]['links'];

            if ($this->getLinksSort() === 'manual') {
                usort($links_sorted, [$this, 'compareLinksBySort']);
            } elseif ($this->getLinksSort() === 'name') {
                usort($links_sorted, [$this, 'compareLinksByLabel']);
            }

            $grouped_links_[] = [
                'title' => $grouped_links[$group_key]['title'],
                'group_key' => $group_key,
                'links' => $links_sorted,
            ];
        }

        if (isset($grouped_links['-1'])) {
            $links_sorted = $grouped_links['-1']['links'];

            if ($this->getLinksSort() === 'name') {
                usort($links_sorted, [$this, 'compareLinksByLabel']);
            }

            $grouped_links_[] = [
                'title' => $grouped_links['-1']['title'],
                'group_key' => '-1',
                'links' => $links_sorted,
            ];
        }

        return $grouped_links_;
    }

    private function getLinksSort()
    {
        static $links_sort;

        if (!isset($links_sort)) {
            $links_sort = $this->getLinksSortWithoutCache();
        }

        return $links_sort;
    }

    private function getLinksSortWithoutCache()
    {
        $links_sort_by_storefront = $this->settings->links_sort;

        if (isset($links_sort_by_storefront[$this->storefront])) {
            return $links_sort_by_storefront[$this->storefront];
        }

        if (isset($links_sort_by_storefront['*'])) {
            return $links_sort_by_storefront['*'];
        }

        return 'manual';
    }

    private function compareLinksBySort($a, $b)
    {
        return $a['sort'] - $b['sort'];
    }

    private function compareLinksByLabel($a, $b)
    {
        return strcmp($a['label'], $b['label']);
    }

    private function getCompareStorefront()
    {
        $compare_storefront = '*';

        if ($this->storefront !== '*') {
            try {
                $disabled_extends_row = $this->disabled_extends_model->getByField('storefront', $this->storefront);

                if (!empty($disabled_extends_row)) {
                    $compare_storefront = $this->storefront;
                }
            } catch (waException $e) {
            }
        }

        return $compare_storefront;
    }

    private function filter(&$links)
    {
        if (!$links || !$this->filter) {
            return;
        }

        $compare_storefront = $this->getCompareStorefront();

        $disabled_urls = [];

        $disabled_urls_query = $this->disabled_links_model
            ->select('filter_url')
            ->where('storefront = :storefront', ['storefront' => $compare_storefront])
            ->where('category_id = :category_id', ['category_id' => $this->category_id]);

        $disabled_urls_rows = $disabled_urls_query->query();

        foreach ($disabled_urls_rows as $disabled_links_row) {
            $disabled_urls[] = $disabled_links_row['filter_url'];
        }

        if (!$disabled_urls) {
            $links = [];
            return;
        }

        $links = array_filter(
            $links,
            function ($link) use ($disabled_urls) {
                return in_array($link['url'], $disabled_urls);
            }
        );
    }

    private function getFilterParams($filter_id)
    {
        $sql = '
SELECT ffv.feature_id, f.code, ffv.value_id
FROM shop_seofilter_filter_feature_value AS ffv
	JOIN shop_feature AS f
		ON f.id = ffv.feature_id
WHERE ffv.filter_id = :filter_id;
';

        $params = [];

        foreach ($this->group_links_model->query($sql, ['filter_id' => $filter_id]) as $row) {
            $code = $row['code'];

            if (!array_key_exists($code, $params)) {
                $params[$code] = [];
            }

            $params[$code][] = $row['value_id'];
        }

        $sql = '
SELECT f.code, ffr.type, ffr.begin, ffr.end, ffr.unit
FROM shop_seofilter_filter_feature_value_range AS ffr
	LEFT JOIN shop_feature AS f
		ON f.id = ffr.feature_id
WHERE ffr.filter_id = :filter_id;
';

        $price_rows = $this->group_links_model->query($sql, ['filter_id' => $filter_id]);

        foreach ($price_rows as $range_row) {
            $begin = $range_row['begin'];
            $end = $range_row['end'];

            if ($range_row['type'] === 'price') {
                if ($begin > 0) {
                    $params['price_min'] = $begin;
                }

                if ($end) {
                    $params['price_max'] = $end;
                }
            } else {
                $code = $range_row['code'];

                if (!array_key_exists($code, $params)) {
                    $params[$code] = [];
                }

                $is_set = false;

                if ($begin > 0) {
                    $params[$code]['min'] = $begin;
                    $is_set = true;
                }

                if ($end) {
                    $params[$code]['max'] = $end;
                    $is_set = true;
                }

                if ($range_row['unit'] && $is_set) {
                    $params[$code]['unit'] = $range_row['unit'];
                }
            }
        }

        return $params;
    }
}
