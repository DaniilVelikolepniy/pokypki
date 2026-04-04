<?php

class shopSeofilterPluginBackendLinksSettingsAction extends shopSeofilterBackendViewAction
{
    protected $disabled_links_model;
    protected $disabled_extends_model;
    protected $group_links_model;

    public function __construct($params = null)
    {
        parent::__construct($params);

        $this->disabled_links_model = new shopSeofilterDisabledLinksModel();
        $this->disabled_extends_model = new shopSeofilterDisabledExtendsModel();
        $this->group_links_model = new shopSeofilterGroupLinksModel();
    }

    public function preExecute()
    {
        if (!waLicensing::check('shop/plugins/seofilter')->isPremium()) {
            throw new waException('Доступ запрещен', 403);
        }

        parent::preExecute();
    }

    public function execute()
    {
        $this->left_sidebar['pages']['links']['current'] = true;

        $plugin = wa('shop')->getPlugin('seofilter');
        $plugin_url = $plugin->getPluginStaticUrl();

        $this->view->assign('plugin_url', $plugin_url);

        $storefronts = $this->getAllStorefronts();
        $categories = $this->getAllCategories();

        $links = [];
        $settings = shopSeofilterBasicSettingsModel::getSettings();

        $this->view->assign('links', $links);
        $this->view->assign('storefronts', $storefronts);
        $this->view->assign('categories', array_values($categories));
        $this->view->assign('is_seofilter_enabled', $settings->is_enabled);

        $disabled_links = [];
        $disabled_links_rows = $this->disabled_links_model->getAll();

        foreach ($disabled_links_rows as $disabled_links_row) {
            $disabled_links[$disabled_links_row['storefront']][$disabled_links_row['category_id']][] = [
                'filter_id' => $disabled_links_row['filter_id'],
                'filter_url' => $disabled_links_row['filter_url'],
            ];
        }

        $this->view->assign('disabled_links', $disabled_links);

        $disabled_extends = [];
        $disabled_extends_rows = $this->disabled_extends_model->getAll();

        foreach ($disabled_extends_rows as $disabled_extends_row) {
            $disabled_extends[] = $disabled_extends_row['storefront'];
        }

        $this->view->assign('disabled_extends', $disabled_extends);

        $group_links = [];
        $group_links_rows = $this->group_links_model
            ->select('*')
            ->order('category_id, title_sort, title, sort')
            ->query();

        $prev_category_id = null;
        $prev_title = null;
        $prev_title_sort = null;
        $sort_fixed = 0;
        $title_sort_fixed = 0;

        foreach ($group_links_rows as $group_links_row) {
            if ($prev_category_id !== null && $group_links_row['category_id'] != $prev_category_id) {
                $title_sort_fixed = 0;
                $sort_fixed = 0;
            } elseif (
                $prev_title !== null && $prev_title_sort !== null
                && ($group_links_row['title'] != $prev_title || $group_links_row['title_sort'] != $prev_title_sort)
            ) {
                $title_sort_fixed++;
                $sort_fixed = 0;
            }

            $group_links[$group_links_row['storefront']][$group_links_row['category_id']][] = [
                'title' => $group_links_row['title'],
                'filter_id' => $group_links_row['filter_id'],
                'filter_url' => $group_links_row['filter_url'],
                'sort' => $sort_fixed,
                'title_sort' => $title_sort_fixed,
            ];

            $sort_fixed++;

            $prev_category_id = $group_links_row['category_id'];
            $prev_title = $group_links_row['title'];
            $prev_title_sort = $group_links_row['title_sort'];
        }

        $this->view->assign('group_links', $group_links);
        $this->view->assign('sort', $settings->links_sort);
    }

    private function getSiblingsLinks($storefronts, $category_ids)
    {
        $links = [];

        $storefronts[] = '*';

        foreach ($storefronts as $s) {
            foreach ($category_ids as $c) {
                $links[$s][$c] = (new shopSeofilterLinks($s, $c))->getLinks();
            }
        }

        return $links;
    }

    private function getAllStorefronts()
    {
        $routing = wa()->getRouting();
        $domains = $routing->getByApp('shop');
        $urls = [];

        foreach ($domains as $domain => $routes) {
            foreach ($routes as $route) {
                if ((!method_exists($routing, 'isAlias') || !$routing->isAlias($domain)) and isset($route['url'])) {
                    $urls[] = $domain . '/' . $route['url'];
                }
            }
        }

        return $urls;
    }

    private function getAllCategories()
    {
        $sql = "SELECT * FROM shop_category WHERE status = 1";
        return (new shopCategoryModel())->query($sql)->fetchAll('id');
    }
}
