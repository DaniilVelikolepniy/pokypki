<?php

/**
 *Сopyright "WA-Master ©"
 *Plugin for framework "Webasyst Shop Script"
 *The author of the plugin 'Snooper'- "snooper@ylig.ru"
 */
class shopArticleupdaterPluginBackendController extends waController
{

    protected $key;
    protected $data;
    protected $settings;
    protected $products = [];
    protected $skus_model;
    protected $product_model;
    protected $shop_features_model;
    protected $shop_product_features_model;
    protected $category_model;
    protected $app_settings_model;
    protected $category;
    protected $is_premium;

    public function __construct($data = [])
    {
        $this->is_premium = shopArticleupdaterLicensing::checkIsPremium();
        $this->data = ifempty($data, waRequest::post());
        $this->settings = wa()->getPlugin('articleupdater')->getSettings();
        $this->key = array('shop', 'articleupdater');
        $this->product_model = new shopProductModel();
        $this->skus_model = new shopProductSkusModel();
        $this->shop_features_model = new shopFeatureModel();
        $this->shop_product_features_model = new shopProductFeaturesModel();
        $this->category_model = new shopCategoryModel();
        $this->app_settings_model = new waAppSettingsModel();
    }

    public function getList()
    {
        $skus = $this->skus_model->select('id,sku,sort')->where("product_id = i:getList", $this->data)->order('sort')->fetchAll();
        return [
            'url' => wa_backend_url() . 'shop/products/' . $this->data['getList'] . '/sku/',
            'skus' => $skus,
        ];
    }

    public function execute()
    {
        if (ifempty($this->data['getList'])) {
            $this->data = $this->getList();
        } else {
            $this->data['locale'] = shopArticleupdaterPlugin::langJS();
            if (isset($this->data['auto'])) {
                $this->app_settings_model->set($this->key, 'auto', $this->data['auto']);
            }
            if (isset($this->data['showList']) && $this->is_premium) {
                $this->app_settings_model->set($this->key, 'showList', $this->data['showList']);
            }
            $this->data['options'] = [
                ['id' => 'text', 'value' => _wp("Text")],
                ['id' => 'product_id', 'value' => _wp("Product ID")],
                ['id' => 'sku_id', 'value' => _wp("Article ID")],
                ['id' => 'category_id', 'value' => _wp("Category ID")],
                ['id' => 'category_name', 'value' => _wp("Category name")],
                ['id' => 'sku_sort', 'value' => _wp("Serial number of the article")],
            ];

            if ($this->is_premium) {
                foreach ($this->shop_features_model->getFeatures('name', null, 'code', true) as $code => $feature) {
                    if ($feature['type'] == 'varchar' && !$feature['multiple']) {
                        $this->data['options'][] = ['id' => 'feature|' . $code, 'value' => $feature['name']];
                    }
                }
            }
            if (isset($this->data['settings']) && !ifempty($this->data['clear'])) {
                $this->settings = $this->data['settings'];
                foreach ($this->settings as $setting => $value) {
                    if (!ifempty($value)) {
                        continue;
                    }
                    if ($setting == 'elements') {
                        $value = json_decode($value, true);
                        foreach ($value as $id => $element) {
                            unset($element['id']);
                            if (!ifempty($element['length'])) {
                                unset($element['length']);
                            }
                            $element['register'] = ifempty($element['register'], 0);
                            $element['translate'] = ifempty($element['translate'], 0);
                            $value[$id] = $element;
                        }
                    }
                    if (is_array($value)) {
                        $value = json_encode($value);
                    }
                    $this->app_settings_model->set($this->key, $setting, $value);
                }
            } else {
                $this->data['settings'] = $this->settings;
            }
            if (isset($this->data['update']) || isset($this->data['clear'])) {
                $this->data['update'] = $this->update();
            }
        }

        echo json_encode($this->data);
    }

    public function update()
    {
        if ($hash = waRequest::post('hash', null, waRequest::TYPE_STRING_TRIM)) {
            $collection = new shopProductsCollection(urldecode($hash));
            $offset = 0;
            $count = 100;
            $total_count = $collection->count();
            $collection->orderBy('id');
            while ($offset < $total_count) {
                $this->products = $collection->getProducts('id,category_id', $offset, $count);
                if ($this->products) {
                    $this->processing();
                }
                $offset += count($this->products);
            }
        } else {
            $product_ids = ifempty($this->data['product_id'], []);
            if (!$product_ids) {
                return false;
            }
            $this->products = $this->product_model->select('id,category_id')->where('id IN (i:ids)', array('ids' => $product_ids))->fetchAll('id');
            if ($this->products) {
                $this->processing();
            }
        }
        return true;
    }

    public function processing($add = array())
    {
        $return = [];
        $category_id = 0;
        if (isset($this->data['hash'])) {
            $category_id = preg_replace("/[^0-9]/", '', $this->data['hash']);
            $this->category = $this->category_model->getById($category_id);
        }
        if (isset($add['skus']) && $add['skus']) {
            $this->data['add'] = true;
            $this->products = $this->product_model->select('id,category_id')->where('id IN (i:ids)', array('ids' => $add['product_id']))->fetchAll('id');
            $skus = $this->skus_model->select('id,product_id,sku,sort')->where("id IN (i:ids)", array('ids' => array_keys($add['skus'])))->fetchAll('id');
        } else {
            $skus = $this->products ? $this->skus_model->select('id,product_id,sku,sort')->where("product_id IN (i:ids)", array('ids' => array_keys($this->products)))->fetchAll('id') : [];
        }
        foreach ($skus as $sku) {
            if (isset($this->data['update']) || $add) {
                if (ifempty($this->data['productSave']) && ifempty($sku['sku'])) {
                    continue;
                }
                $elements = [];
                $product = $this->products[$sku['product_id']];
                $product['category_id'] = is_numeric($category_id) && $category_id > 0 ? $category_id : ifset($product['category_id'], 0);
                $features = $this->shop_product_features_model->getValues($sku['product_id'], $sku['id']);
                $elements_array = is_array($this->settings['elements']) ? $this->settings['elements'] : json_decode($this->settings['elements'], true);
                foreach ($elements_array as $element) {
                    $value = null;
                    if (in_array($element['field'], ['text', 'category_name', 'product_id', 'sku_id', 'category_id', 'sku_sort'])) {
                        switch ($element['field']) {
                            case 'category_name':
                                $category = $this->category ? $this->category : $this->category_model->getById($product['category_id']);
                                $value = ifempty($category['name']);
                                break;
                            case 'product_id':
                                $value = $this->addition($sku['product_id']);
                                break;
                            case 'category_id':
                                $value = $this->addition($product['category_id']);
                                break;
                            case 'sku_id':
                                $value = $this->addition($sku['id']);
                                break;
                            case 'sku_sort':
                                $value = $this->addition($sku['sort']);
                                break;
                            case 'text':
                                $value = $element['value'];
                                break;
                        }
                    } else {
                        $field = explode('|', $element['field']);
                        $type = null;
                        if (count($field) > 1) {
                            $type = $field[0];
                            $field = $field[1];
                        } else {
                            $field = $field[0];
                        }
                        if ($type == 'feature') {
                            $value = ifempty($features[$field]);
                        }
                    }

                    if (ifempty($value)) {
                        if (ifempty($element['register'])) {
                            $value = mb_strtoupper($value, "utf-8");
                        } else {
                            $value = mb_strtolower($value, "utf-8");
                        }
                        if (ifempty($element['translate'])) {
                            $value = $this->translate($value);
                        }
                        if (ifempty($element['length'])) {
                            $value = mb_substr($value, 0, $element['length'], "utf-8");
                        }
                    }
                    $elements[] = $value;
                }
                $return[$sku['id']] = implode('', $elements);
                $this->skus_model->updateById($sku['id'], ['sku' => implode('', $elements)]);
            }
            if (isset($this->data['clear'])) {
                $return[$sku['id']] = NULL;
                $this->skus_model->updateById($sku['id'], ['sku' => NULL]);
            }
        }
        return $return;
    }

    public function addition($str, $pad = 0)
    {
        return str_pad($str, $this->settings['min_id_count'], $pad, STR_PAD_LEFT);
    }

    public function translate($str)
    {
        $translate = array(
            'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e',
            'ё' => 'yo', 'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'j', 'к' => 'k',
            'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r',
            'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'x', 'ц' => 'c',
            'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sh', 'ь' => '', 'ы' => 'y', 'ъ' => '',
            'э' => 'e', 'ю' => 'yu', 'я' => 'ya', 'А' => 'A', 'Б' => 'B', 'В' => 'V',
            'Г' => 'G', 'Д' => 'D', 'Е' => 'E', 'Ё' => 'YO', 'Ж' => 'Zh', 'З' => 'Z',
            'И' => 'I', 'Й' => 'J', 'К' => 'K', 'Л' => 'L', 'М' => 'M', 'Н' => 'N',
            'О' => 'O', 'П' => 'P', 'Р' => 'R', 'С' => 'S', 'Т' => 'T', 'У' => 'U',
            'Ф' => 'F', 'Х' => 'X', 'Ц' => 'C', 'Ч' => 'CH', 'Ш' => 'SH', 'Щ' => 'SH',
            'Ь' => '', 'Ы' => 'Y', 'Ъ' => '', 'Э' => 'E', 'Ю' => 'YU', 'Я' => 'YA',
        );
        return strtr($str, $translate);
    }
}