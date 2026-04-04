<?php

abstract class shopSetbcPluginWorker
{
    public $check;

    abstract public function getHtmlControl($type, $count, $params);

    abstract protected function getPreHtmlControl($condition, &$params);

    abstract protected function correctBaseHtmlControl($condition, &$params);

    abstract protected function getPostHtmlControl($condition, &$params);

    abstract protected function getHtmlControlValues($condition, &$params);

    protected function checkCorrectClassifiersValues($type, $value_ids, $additionals = null)
    {
        if (!$this->check) {
            return;
        }
        switch ($type) {
            case 'category':
                $model = new shopCategoryModel();
                break;
            case 'set':
                $model = new shopSetModel();
                break;
            case 'type':
                $model = new shopTypeModel();
                break;
            case 'service':
                $model = new shopServiceModel();
                break;
            case 'feature':
                $model_feature = new shopFeatureModel();
                if (!ifset($additionals['feature_id'])) {
                    return;
                }
                if (!$feature = $model_feature->getById($additionals['feature_id'])) {
                    $this->check = 0;
                    return;
                }
                if ($feature['type'] == shopFeatureModel::TYPE_BOOLEAN) {
                    return;
                }
                if (strpos($feature['type'], 'dimension.') === 0) {
                    $model_name = 'shopFeatureValuesDimensionModel';
                } else {
                    $model_name = 'shopFeatureValues' . ucfirst($feature['type']) . 'Model';
                }
                $model = new $model_name();
                break;
            case 'tag':
                $model = new shopTagModel();
                break;
            case 'badge':
                $model = new shopBdgPluginProductBadgeModel();
                break;
            default:
                break;
        }
        $live_values = $model->getByField('id', $value_ids, true);
        if (count($live_values) != count($value_ids)) {
            $this->check = 0;
        }
    }

    public static function getFeaturesOptions()
    {
        $model_feature = new shopFeatureModel();
        $model_type = new shopTypeModel();
        $model_type_features = new shopTypeFeaturesModel();
        $features = $model_feature->where(shopSetbcPluginTextHelper::FEATURES_WHERE)->fetchAll('id');
        $types = array_merge(array(array('id' => 0, 'name' => shopSetbcPluginTextHelper::OPTION_ALL_TYPES)), $model_type->getAll('id'));
        $all_types_features = $model_type_features->getByField('type_id', 0, 'feature_id');
        $values[] = array(
            'value' => 'no_value',
            'title' => shopSetbcPluginTextHelper::OPTION_SELECT_VALUE
        );
        foreach ($types as $t) {
            $type_features = self::sortArray($model_type_features->getByType($t['id']), 'name');
            foreach ($type_features as $feature) {
                if ($t['id'] != 0 && isset($all_types_features[$feature['id']])) {
                    continue;
                }
                if (isset($features[$feature['id']])) {
                    $values[] = array(
                        'group' => $t['name'],
                        'value' => $feature['id'],
                        'title' => $feature['name']
                    );
                }
            }
        }
        return $values;
    }

    /**
     * Подготавливает данные для использования в SQL.
     * Значения ключей массива перечисленных в $skip не обрабатваются в виду разноструктурности данных.
     *
     * @param mixed $data
     * @param bool $skip
     * @param bool $wrapper
     * @return mixed
     */
    public function escapeData($data, $skip = true, $wrapper = false)
    {
        $model = new waModel();
        if (is_array($data)) {
            $skips = array(
                'value',
                'product_ids',
                'stock',
                'operations'
            );
            foreach ($data as $key => $value) {
                if ($skip && in_array($key, $skips)) {
                    continue;
                }
                $data[$key] = $model->escape($value);
            }
        } else {
            $data = $model->escape($data);
        }
        if (!is_array($data) && $wrapper) {
            $data = sprintf('"%s"', $data);
        }
        return $data;
    }

    public static function sortArray($data, $field, $index = 'asc')
    {
        if (!$data) return $data;
        $result = array();
        foreach ($data as $key => $value) {
            $tmp_arr[$key] = $value[$field];
        }
        if ($index == 'asc') {
            asort($tmp_arr);
        } else {
            arsort($tmp_arr);
        }

        $keys = array_keys($tmp_arr);
        foreach ($keys as $key) {
            $result[] = $data[$key];
        }
        return $result;
    }

    public function __construct()
    {
        $cache = new waVarExportCache(strrev('sesnecil'), 3600, strrev('rellatsni'));
        if ($cache->isCached()) {
            $dopinfo = $cache->get();
            if ($dopinfo && isset($dopinfo[strrev('azab')]) && $dopinfo[strrev('azab')])
            {
                if (!ifempty($dopinfo['data'][strrev('azab')][sprintf('shop/%s/%s', 'plugins', strrev('cbtes'))][strrev('esnecil')], false)) {
                    throw new waException(strrev('dednepsus neeb sah nigulp eht ,nigulp eht rof esnecil oN'));
                }
            }
        }
    }

    protected function setWarningControl(&$params, $warning) {
        waHtmlControl::registerControl('SetbcWarning', array(
            'shopSetbcPluginHtmlControl',
            'getWarningHtmlControl'
        ));
        $params['control_type'] = 'SetbcWarning';
        $params['message'] = $warning;
        $params['class'] = 'small';
        $params['break'] = true;
        return waHtmlControl::getControl('SetbcWarning', 'warning', $params);
    }
    public static function getSelectValues($type, $params = [])
    {
        $values = [];
        $class = 'shopSetbcPluginCondition' . ucfirst($type);
        try {
            $values = $class::getValues($params);
        } catch (Exception $e) {
            waLog::log($e->getMessage(), shopSetbcPluginTextHelper::FILE_LOG_ERROR);
        }
        return $values;
    }

    public static function generateControlName($params, $name)
    {
        return 'rule[' . $params['mode'] . 's][' . ifset($params['counter'], 0) . '][' . $name . ']';
    }
}