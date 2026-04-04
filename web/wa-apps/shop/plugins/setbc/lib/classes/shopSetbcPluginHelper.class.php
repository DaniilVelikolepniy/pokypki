<?php

class shopSetbcPluginHelper
{

    const FEATURE_NUMERIC_TYPES = [
        'double',
        'dimension.weight',
        'dimension.length',
        'dimension.volume',
        'dimension.frequency',
        'dimension.power',
        'dimension.memory',
        'dimension.area',
        'dimension.time'
    ];

    const
        TYPES_DECIMAL = ['int', 'tinyint', 'smallint', 'mediumint', 'bigint', 'decimal', 'double', 'float', 'real', 'int unsigned'],
        TYPES_TEXT = ['char', 'varchar', 'text', 'text', 'tinytext', 'mediumtext', 'longtext', 'enum'];


    /**
     * Возвращает массив бейджей.
     * Если установлен и включен плагин Ярлыки
     * (https://www.webasyst.ru/store/plugin/shop/bdg/)
     * то возвращаемый массив содержит ярлыки этого плагина. Если плагина нет или он выключчен
     * возвращает массив стандартных ярлыков ShopScript
     *
     * @return array
     */
    public static function getBages()
    {
        if (self::checkInstallPlugin('bdg')) {
            $model_bdg = new shopBdgPluginBadgeModel();
            $badges = $model_bdg->getAll('id');
        } else {
            $badges = shopProductModel::badges();
            foreach ($badges as $key => &$badge) {
                $badge['id'] = $key;
            }
        }
        return $badges;
    }

    /**
     * Проверка наличия плагина
     *
     * @param string $plugin_id
     * @param string $min_version
     * @return bool
     * @throws waException
     */

    public static function checkInstallPlugin($plugin_id, $min_version = '')
    {
        $plugins = wa()->getConfig()
            ->getAppConfig('shop')
            ->getPlugins();
        if ($min_version && isset($plugins[$plugin_id])) {
            return version_compare(wa()->getPlugin($plugin_id)->getVersion(), $min_version, '>=');
        }
        return isset($plugins[$plugin_id]);
    }

    public static function getRuleModes()
    {
        return array(
            array('value' => 'on', 'title' => shopSetbcPluginTextHelper::RULE_MODE_ALL),
            array('value' => 'hand', 'title' => shopSetbcPluginTextHelper::RULE_MODE_HAND),
            array('value' => 'cron', 'title' => shopSetbcPluginTextHelper::RULE_MODE_CRON),
            array('value' => 'off', 'title' => shopSetbcPluginTextHelper::RULE_MODE_OFF)
        );
    }

    public static function checkNumericFeature($feature_id)
    {
        $model_f = new shopFeatureModel();
        $feature = $model_f->getById($feature_id);
        return in_array($feature['type'], self::FEATURE_NUMERIC_TYPES);
    }

    public static function checkDateFeature($feature_id)
    {
        $feature = (new shopFeatureModel())->getById($feature_id);
        return $feature['type'] == 'date';
    }

    /**
     * Подготавливает перечень id для использования в SQL.
     */
    public static function escapeIds($ids)
    {
        if (!is_array($ids)) {
            $ids = explode(',', $ids);
        }
        $model = new waModel();
        return "'" . implode("','", $model->escape($ids)) . "'";
    }

    public static function getConditions()
    {
        $conditions = include(wa()->getPlugin('setbc')->getPath() . '/lib/config/conditions.php');
        $files = waFiles::listdir(wa()->getAppPath('plugins/setbc/lib/config/addons'));
        foreach ($files as $file_name) {
            if (strpos($file_name, 'addon_conditions_') === 0) {
                $custom_conditions = include(wa()->getPlugin('setbc')->getPath() . '/lib/config/addons/' . $file_name);
                foreach ($custom_conditions as $group => $values) {
                    if (isset($conditions[$group])) {
                        $conditions[$group] = array_merge($conditions[$group], $values);
                    } else {
                        $conditions[$group] = $values;
                    }
                }
            }
        }
        return $conditions;
    }

    public static function getActions($with_acts = false)
    {
        $actions = include(wa()->getPlugin('setbc')->getPath() . '/lib/config/actions.php');
        $acts = include(wa()->getPlugin('setbc')->getPath() . '/lib/config/actions_acts.php');
        $files = waFiles::listdir(wa()->getAppPath('plugins/setbc/lib/config/addons'));
        foreach ($files as $file_name) {
            if (strpos($file_name, 'addon_actions_') === 0 && strpos($file_name, 'addons_acts_') === false) {
                $custom_actions = include(wa()->getPlugin('setbc')->getPath() . '/lib/config/addons/' . $file_name);
                $actions = array_merge($actions, $custom_actions);
                if ($with_acts) {
                    $parts = explode('_', substr($file_name, 0, strlen($file_name) - 4));
                    $custom_id = $parts[2];
                    foreach (waFiles::listdir(wa()->getAppPath('plugins/setbc/lib/config/addons')) as $fname) {
                        if (strpos($fname, 'addon_action_acts_' . $custom_id) === 0) {
                            $custom_acts = include(wa()->getAppPath('plugins/setbc/lib/config/addons/') . $fname);
                            $acts = array_merge($acts, $custom_acts);
                        }
                    }
                }
            }
        }
        if ($with_acts) {
            return compact('actions', 'acts');
        } else {
            return $actions;
        }
    }

    public static function settingsSetList()
    {
        $model = new shopSetModel();
        $sets = $model->getAll();
        $settings_sets = array(
            array(
                'title' => 'Список не выбран',
                'value' => '0'
            )
        );
        foreach ($sets as $set) {
            $settings_sets[] = array(
                'title' => $set['name'],
                'value' => $set['id']
            );
        }
        return $settings_sets;
    }

    public static function getAddonProperty($addon, $type, $option = null)
    {
        $result = false;
        $cache = new waSerializeCache('setbc_addons', 604800, 'shop');
        if ($cache->isCached()) {
            $addons = $cache->get();
        } else {
            $path = wa()->getAppPath('plugins/setbc/lib/config/addons/');
            $addons = [];
            foreach (waFiles::listdir($path) as $file) {
                if (strpos($file, 'addon_conditions_') === 0) $aType = 'conditions';
                elseif (strpos($file, 'addon_actions_') === 0) $aType = 'actions';
                else continue;
                $aName = explode('_', str_replace('.php', '', $file))[2];
                if (!$aName) continue;
                $aName = 'addon' . ucfirst($aName);
                $data = include($path . $file);
                if (isset($data[$aName])) $addons[$aType][$aName] = $data[$aName];
                elseif (is_array($data)) {
                    foreach ($data as $key => $values) {
                        if (is_array($values) && isset($values[$aName])) {
                            $addons[$aType][$aName] = $values[$aName];
                        }
                    }
                }
            }
            $cache->set($addons);
        }
        if ($option) return ifset($addons[$type . 's'][$addon][$option], false);
        else return ifset($addons[$type . 's'][$addon], false);
    }

    public function setLastRunRule($rule_id)
    {
        $model = new shopSetbcPluginRuleModel();
        $model->updateById($rule_id, array('last_run' => date('Y-m-d H:i:s')));
    }
}