<?php

/**
 * Class shopRegionsSettings
 * @property bool $auto_select_city_enable
 * @property bool $same_proposed_city_enable
 * @property bool $hide_category_visibility_block
 * @property bool $hide_storefronts_links
 * @property bool $hide_blog_post_routes
 * @property bool $ip_analyzer_enable
 * @property string $ip_detect_mode
 * @property string $ip_detect_sxgeo_api_key
 * @property string $dadata_api_key
 * @property string $dadata_secret_key
 * @property string $dadata_countries
 * @property bool $window_group_by_letter_enable
 * @property bool $window_popular_enable
 * @property bool $window_regions_sidebar_enable
 * @property bool $window_search_enable
 * @property bool $group_by_domain
 * @property bool $load_default_css_enable
 * @property bool $load_default_js_enable
 * @property bool $load_jquery_cookie_enable
 * @property bool $load_jquery_suggestions_enable
 * @property string $meta_title
 * @property string $meta_description
 * @property string $meta_keywords
 * @property string $window_columns
 * @property string $window_header
 * @property string $window_sort
 * @property string $window_subheader
 * @property string $ip_city_confirm_window_header_template
 * @property string $unregistered_city_behavior
 * @property bool $switch_to_unregistered_city_enabled
 * @property bool $switch_to_city_settlement_enabled
 */
class shopRegionsSettings
{
    const IP_DETECT_MODEL_SXGEO_LOCAL = 'SXGEO_LOCAL';
    const IP_DETECT_MODEL_SXGEO_API = 'SXGEO_API';
    const IP_DETECT_MODEL_DADATA_API = 'DADATA_API';

    const UNREGISTERED_CITY_BEHAVIOR_DEFAULT_CLUSTER = 'DEFAULT_CLUSTER';
    const UNREGISTERED_CITY_BEHAVIOR_CLOSEST = 'CLOSEST';
    const UNREGISTERED_CITY_BEHAVIOR_DEFAULT_CURRENT = 'DEFAULT_CURRENT';
    const UNREGISTERED_CITY_BEHAVIOR_DEFAULT_CLOSEST = 'DEFAULT_CLOSEST';

    private static $instance;
    private static $bool_setting_names = array(
        'ip_analyzer_enable' => 1,
        'same_proposed_city_enable' => 1,
        'auto_select_city_enable' => 1,
        'hide_storefronts_links' => 1,
        'hide_category_visibility_block' => 1,
        'hide_blog_post_routes' => 1,
        'window_group_by_letter_enable' => 1,
        'window_regions_sidebar_enable' => 1,
        'window_popular_enable' => 1,
        'window_search_enable' => 1,
        'group_by_domain' => 1,
        'load_jquery_cookie_enable' => 1,
        'switch_to_unregistered_city_enabled' => 1,
        'switch_to_city_settlement_enabled' => 1,
        'load_default_css_enable' => 1,
        'load_default_js_enable' => 1,
        'load_jquery_suggestions_enable' => 1,
    );
    private static $default_settings = array(
        'auto_select_city_enable' => true,
        'same_proposed_city_enable' => true,
        'hide_category_visibility_block' => true,
        'hide_storefronts_links' => true,
        'hide_blog_post_routes' => false,
        'ip_analyzer_enable' => false,
        'ip_detect_mode' => self::IP_DETECT_MODEL_SXGEO_LOCAL,
        'ip_detect_sxgeo_api_key' => '',
        'dadata_api_key' => '',
        'dadata_secret_key' => '',
        'dadata_countries' => '',
        'group_by_domain' => false,
        'window_group_by_letter_enable' => true,
        'window_popular_enable' => false,
        'window_regions_sidebar_enable' => false,
        'window_search_enable' => true,
        'meta_title' => '{$title}',
        'meta_description' => '{$meta_description}',
        'meta_keywords' => '{$meta_keywords}',
        'window_columns' => 3,
        'window_header' => 'Укажите свой город',
        'window_sort' => 'name',
        'window_sort_all' => 'name',
        'window_subheader' => 'От этого зависит стоимость доставки и варианты оплаты в ваш регион',
        'ip_city_confirm_window_header_template' => '{$ip_city.name} ваш город?',
        'unregistered_city_behavior' => self::UNREGISTERED_CITY_BEHAVIOR_DEFAULT_CLUSTER,
        'switch_to_unregistered_city_enabled' => false,
        'switch_to_city_settlement_enabled' => false,
        'load_default_css_enable' => true,
        'load_default_js_enable' => true,
        'load_jquery_suggestions_enable' => true,
    );

    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            $settings = new self(
                new shopRegionsSettingsModel(),
                new shopRegionsPageTemplateModel(),
                new shopRegionsPageTemplateExcludedStorefrontModel(),
                new shopRegionsParamModel()
            );
            $settings->load();
            self::$instance = $settings;
        }

        return self::$instance;
    }

    private $settings_model;
    private $page_template_model;
    private $page_template_excluded_storefront_model;
    private $param_model;

    private $settings;
    private $params;
    private $active_page_urls = [];

    public function __construct(
        shopRegionsSettingsModel $settings_model,
        shopRegionsPageTemplateModel $page_template_model,
        shopRegionsPageTemplateExcludedStorefrontModel $page_template_excluded_storefront_model,
        shopRegionsParamModel $param_model
    ) {
        $this->settings_model = $settings_model;
        $this->page_template_model = $page_template_model;
        $this->page_template_excluded_storefront_model = $page_template_excluded_storefront_model;
        $this->param_model = $param_model;
    }

    public function load()
    {
        $settings = self::$default_settings;

        foreach ($this->settings_model->getAll('name') as $name => $row) {
            $settings[$name] = isset(self::$bool_setting_names[$name])
                ? $row['value'] == '1'
                : $row['value'];
        }

        $this->settings = $settings;
        $this->correct();
        $this->params = $this->param_model->order('`sort` ASC')->fetchAll();
    }

    private function correct()
    {
        $plugin_helper = shopRegionsPlugin::getHelper();

        if (!$plugin_helper->isPremium()) {
            $this->settings['switch_to_unregistered_city_enabled'] = false;
        }
    }

    public function __isset($name)
    {
        return isset($this->settings[$name]);
    }

    public function __get($name)
    {
        return ifset($this->settings[$name], '');
    }

    public function __set($name, $value)
    {
        $data = array(
            'name' => $name,
            'value' => $value,
        );

        if (isset(self::$bool_setting_names[$name])) {
            $data['value'] = !!$value ? '1' : '0';
        }

        if ($this->settings_model->insert($data, waModel::INSERT_ON_DUPLICATE_KEY_UPDATE) !== false) {
            $this->settings[$name] = isset(self::$bool_setting_names[$name])
                ? !!$value
                : $value;
        }
    }

    public function getParams()
    {
        return $this->params;
    }

    public function get($name = null)
    {
        return $name === null
            ? $this->settings
            : $this->$name;
    }

    public function update($settings)
    {
        foreach (self::$bool_setting_names as $bool_option_name => $_) {
            $this->$bool_option_name = false;
        }

        foreach ($settings as $name => $value) {
            $this->$name = $value;
        }
    }

    public function getPageTemplate($url)
    {
        $row = $this->page_template_model->getByField('url', is_string($url) ? trim($url) : $url);

        return $row
            ? $row['content']
            : null;
    }

    public function getPageTemplates()
    {
        $page_template_excluded_storefront_model = new shopRegionsPageTemplateExcludedStorefrontModel();
        $page_templates = array();

        foreach ($this->page_template_model->select('*')->query() as $template) {
            $page_url = $template['url'];

            $template['ignore_default'] = $template['ignore_default'] == shopRegionsPageTemplateModel::IGNORE_DEFAULT;
            $template['excluded_storefronts'] = array();

            $query = $page_template_excluded_storefront_model
                ->select('storefront')
                ->where('page_url = :page_url', array('page_url' => $page_url))
                ->query();
            foreach ($query as $row) {
                $template['excluded_storefronts'][$row['storefront']] = true;
            }

            $page_templates[$page_url] = $template;
        }

        return $page_templates;
    }

    public function updatePageTemplates(array $page_templates)
    {
        $excluded_storefronts_data = array();

        $existing_urls = $this->page_template_model->select('url')->fetchAll('url');

        foreach ($page_templates as $url => $page_attributes) {
            $excluded_storefronts_data[$url] = $page_attributes['excluded_storefronts'];
            unset($existing_urls[$url]);

            $page_template_data = array(
                'url' => $url,
                'content' => $page_attributes['content'],
                'ignore_default' => $page_attributes['ignore_default'],
            );

            $this->page_template_model->insert($page_template_data, waModel::INSERT_ON_DUPLICATE_KEY_UPDATE);
        }

        $this->page_template_model->deleteByField('url', array_keys($existing_urls));
        $this->page_template_excluded_storefront_model->save($excluded_storefronts_data);
    }

    public function getActivePageUrls($storefront)
    {
        if (!array_key_exists($storefront, $this->active_page_urls)) {
            $this->active_page_urls[$storefront] = $this->getActivePageUrlsWithoutCache($storefront);
        }

        return $this->active_page_urls[$storefront];
    }

    private function getActivePageUrlsWithoutCache($storefront)
    {
        $excluded_page_url_rows = $this->page_template_excluded_storefront_model
            ->select('page_url')
            ->where('storefront = :storefront', array('storefront' => $storefront))
            ->fetchAll('page_url');

        $excluded_page_urls = array_keys($excluded_page_url_rows);

        $where = array(
            '`content` <> \'\''
        );
        $params = array();

        if (count($excluded_page_urls)) {
            $where[] = '`url` NOT IN (s:excluded_urls)';
            $params['excluded_urls'] = $excluded_page_urls;
        }

        $sql = '
	SELECT `url`, `ignore_default`
	FROM `' . $this->page_template_model->getTableName() . '`
	';

        $sql .= 'WHERE ' . implode(' AND ', $where);

        return $this->page_template_model->query($sql, $params)->fetchAll();
    }

    public function toArray()
    {
        $array = [];

        foreach (self::$default_settings as $key => $_) {
            $array[$key] = $this->$key;
        }

        return $array;
    }
}
