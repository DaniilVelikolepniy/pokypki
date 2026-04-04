<?php

class shopSeofilterPluginSettingsGetStateController extends waJsonController
{
    public function execute()
    {
        $settings_state = array();

        $settings_state['storefronts'] = $this->getStorefronts();
        $settings_state['url_types'] = $this->getUrlTypes();
        $settings_state['basic_settings'] = $this->getBasicSettings();
        $settings_state['storefront_fields'] = array(
            'fields' => shopSeofilterStorefrontFieldsModel::getAllFields(),
        );
        $settings_state['filter_fields'] = $this->getFilterFields();
        $settings_state['template_rules'] = array(
            'current_storefront' => '*',
            'data' => array(
                '*' => array(
                    'templates' => $this->getTemplateRules('*'),
                    'settings' => shopSeofilterDefaultTemplateSettingsModel::getSettings('*')->getRawSettings(),
                ),
            ),
        );

        $settings_state['custom_template_variables_meta'] = $this->getCustomTemplateVariablesMeta();

        $template_rule_model = new shopSeofilterDefaultTemplateModel();
        $settings_state['modified_storefronts'] = array_keys($template_rule_model->select('DISTINCT storefront')->where('value != \'\'')->fetchAll('storefront'));
        $settings_state['is_productbrands_plugin_installed'] = $this->isProductbrandsPluginInstalled();
        $settings_state['productfilters_state'] = $this->getProductfiltersState();
        $settings_state['server_env_user'] = shopSeofilterUtil::getShellUser();
        $settings_state['cron_is_installed'] = $this->isCronInstalled();
        $settings_state['show_instruction'] = false;
        $settings_state['_csrf'] = waRequest::cookie('_csrf');

        $this->response['settings_state'] = $settings_state;
    }

    protected function isProductbrandsPluginInstalled()
    {
        return wa('shop')->getConfig()->getPluginInfo('productbrands') !== array();
    }

    protected function getStorefronts()
    {
        $storefronts = array('*');
        $storefront_model = new shopSeofilterStorefrontModel();
        $storefronts = array_merge($storefronts, $storefront_model->getStorefronts());

        return $storefronts;
    }

    protected function getTemplateRules($storefront)
    {
        $template_rule_model = new shopSeofilterDefaultTemplateModel();
        $template_rules = $template_rule_model->getAsArray($storefront);

        return $template_rules;
    }

    protected function getBasicSettings()
    {
        $settings = shopSeofilterBasicSettingsModel::getSettings();
        $basic_settings = $settings->getRawSettings();

        $basic_settings['yandex_metric']['current_storefront'] = '*';
        if (!ifset($basic_settings['yandex_metric']['codes'])) {
            $basic_settings['yandex_metric']['codes'] = array('*' => '');
        }

        return $basic_settings;
    }

    /**
     * @return array
     */
    protected function getUrlTypes()
    {
        $url_types = array();
        foreach (shopSeofilterFilterUrl::getUrlTypes() as $type => $title) {
            $url_types[] = array(
                'value' => $type,
                'title' => $title,
            );
        }

        return $url_types;
    }

    private function getCustomTemplateVariablesMeta()
    {
        $meta = new shopSeofilterCustomTemplateVariablesMeta();

        return $meta->getCustomTemplateVariablesMeta();
    }

    public function getProductfiltersState()
    {
        $settings_action = new shopSeofilterPluginProductfiltersSettingsAction();

        return $settings_action->getState();
    }

    /**
     * @return array
     */
    public function getFilterFields()
    {
        $all_fields = shopSeofilterFilterFieldModel::getAllFields();

        return array(
            'fields' => $all_fields,
            'new_id' => count($all_fields) ? max(array_keys($all_fields)) : 1,
        );
    }

    private function isCronInstalled()
    {
        $settings_model = new waAppSettingsModel();

        $time = $settings_model->get('shop.seofilter', 'new_catalog_cache_generated');

        return $time > 0;
    }
}
