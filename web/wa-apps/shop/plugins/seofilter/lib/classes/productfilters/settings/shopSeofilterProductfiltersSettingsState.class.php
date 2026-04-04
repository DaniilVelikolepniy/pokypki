<?php

class shopSeofilterProductfiltersSettingsState
{
    private $rules_model;

    public function __construct()
    {
        $this->rules_model = new shopSeofilterProductfiltersCategoryFeatureRuleModel();
    }

    public function save($state)
    {
        $storefront_settings = $state['settings'];
        $storefront_categories_settings = $state['categories_settings'];

        $storefront_category_feature_rules = $state['category_feature_rules'];
        $storefront_apply_rule_to_subcategories = $state['apply_rule_to_subcategories'];
        $storefront_ignore_inherited = $state['ignore_inherited'];
        $storefront_settings_to_delete = ifset($state, 'storefront_settings_to_delete', []);


        $this->saveSettings($storefront_settings, $storefront_settings_to_delete);
        $this->saveCategoriesSettings($storefront_categories_settings, $storefront_settings_to_delete);
        $this->saveCategoriesRules(
            $storefront_category_feature_rules,
            $storefront_apply_rule_to_subcategories,
            $storefront_ignore_inherited,
            $storefront_settings_to_delete
        );
    }

    private function saveSettings($storefront_settings, $storefront_settings_to_delete)
    {
        $settings_model = new shopSeofilterProductfiltersSettingsModel();

        foreach ($storefront_settings as $storefront => $settings) {
            if ($this->isStorefrontForDeletion($storefront, $storefront_settings_to_delete)) {
                $settings_model->deleteSettings($storefront);
            } else {
                if ($storefront !== shopSeofilterProductfiltersSettings::STOREFRONT_GENERAL) {
                    unset($settings['is_enabled']);
                }

                $settings_model->saveSettings($storefront, $settings);
            }
        }
    }

    private function saveCategoriesSettings($storefront_categories_settings, $storefront_settings_to_delete)
    {
        $categories_settings_model = new shopSeofilterProductfiltersCategorySettingsModel();

        foreach ($storefront_categories_settings as $storefront => $categories_settings) {
            if ($this->isStorefrontForDeletion($storefront, $storefront_settings_to_delete)) {
                $categories_settings_model->deleteCategoriesSettings($storefront);
            } else {
                $categories_settings_model->saveCategoriesSettings($storefront, $categories_settings);
            }
        }
    }

    private function saveCategoriesRules(
        $storefront_category_feature_rules,
        $storefront_apply_rule_to_subcategories,
        $storefront_ignore_inherited,
        $storefront_settings_to_delete
    ) {
        $categories_tree = $this->fetchCategoriesTree();

        foreach ($storefront_category_feature_rules as $storefront => $category_feature_rules) {
            if ($this->isStorefrontForDeletion($storefront, $storefront_settings_to_delete)) {
                $this->rules_model->deleteRules($storefront);
            } else {
                $this->storeCategoriesRules(
                    $storefront_apply_rule_to_subcategories,
                    $storefront_ignore_inherited,
                    $storefront,
                    $categories_tree,
                    $category_feature_rules
                );
            }
        }
    }

    private function fetchCategoriesTree()
    {
        $category_model = new shopCategoryModel();

        $sql = '
select c.*, GROUP_CONCAT(c2.id SEPARATOR \',\') AS children_ids
from shop_category c
left join shop_category c2 on c.id = c2.parent_id
group by c.id
order by c.left_key
';

        $categories_tree = array();
        foreach ($category_model->query($sql) as $row) {
            $row['children_ids'] = strlen($row['children_ids'])
                ? explode(',', $row['children_ids'])
                : array();

            $categories_tree[] = $row;
        }

        return $categories_tree;
    }

    private function storeCategoriesRules(
        $storefront_apply_rule_to_subcategories,
        $storefront_ignore_inherited,
        $storefront,
        array $categories_tree,
        $category_feature_rules
    ) {
        $apply_rule_to_subcategories = ifset($storefront_apply_rule_to_subcategories[$storefront], array());
        $ignore_inherited = ifset($storefront_ignore_inherited[$storefront], array());

        foreach ($categories_tree as $category_index => $category) {
            $category_id = $category['id'];
            if (isset($apply_rule_to_subcategories[$category_id]) && $apply_rule_to_subcategories[$category_id]) {
                $rule = ifset($category_feature_rules[$category_id]);

                for ($i = $category_index; $i < count($categories_tree); $i++) {
                    $iterated_category = $categories_tree[$i];
                    $iterated_category_id = $iterated_category['id'];

                    if ($iterated_category['right_key'] > $category['right_key']) {
                        break;
                    }

                    if (!$ignore_inherited[$iterated_category_id]) {
                        if ($rule) {
                            $this->rules_model->saveRule($storefront, $iterated_category_id, $rule);
                        }

                        unset($category_feature_rules[$iterated_category_id]);
                    }
                }
            }

            if (isset($category_feature_rules[$category_id])) {
                $rule = $category_feature_rules[$category_id];

                $this->rules_model->saveRule($storefront, $category_id, $rule);
            }
        }
    }

    private function isStorefrontForDeletion($storefront, $storefront_settings_to_delete)
    {
        return $storefront !== shopSeofilterProductfiltersSettings::STOREFRONT_GENERAL && isset($storefront_settings_to_delete[$storefront]);
    }
}
