<?php

class shopSeofilterPluginBackendLinksSettingsSaveController extends waJsonController
{
    protected $disabled_links_model;
    protected $disabled_extends_model;
    protected $group_links_model;

    public function __construct()
    {
        $this->disabled_links_model = new shopSeofilterDisabledLinksModel();
        $this->disabled_extends_model = new shopSeofilterDisabledExtendsModel();
        $this->group_links_model = new shopSeofilterGroupLinksModel();
    }

    public function execute()
    {
        $settings = waRequest::post('settings', [], waRequest::TYPE_ARRAY);

        $disabled_links_json = ifset($settings, 'disabled_links', '[]');
        $disabled_links_collection = json_decode($disabled_links_json, true);

        if (
            $disabled_links_collection === null || json_last_error() !== JSON_ERROR_NONE
            || !is_array(
                $disabled_links_collection
            )
        ) {
            $this->setError('Некорректный формат настроек ссылок SEO-фильтра');

            return;
        }

        $disabled_extends_json = ifset($settings, 'disabled_extends', '[]');
        $disabled_extends_collection = json_decode($disabled_extends_json, true);

        if (
            $disabled_extends_collection === null || json_last_error() !== JSON_ERROR_NONE
            || !is_array(
                $disabled_extends_collection
            )
        ) {
            $this->setError('Некорректный формат настроек параметров наследования');

            return;
        }

        $group_links_json = ifset($settings, 'group_links', '[]');
        $group_links_collection = json_decode($group_links_json, true);

        if (
            $group_links_collection === null || json_last_error() !== JSON_ERROR_NONE
            || !is_array(
                $group_links_collection
            )
        ) {
            $this->setError('Некорректный формат настроек параметров наследования');

            return;
        }

        $this->setDisabledLinks($disabled_links_collection);
        $this->setDisabledExtends($disabled_extends_collection);
        $this->setGroupLinks($group_links_collection);

        $sort_json = ifset($settings, 'sort', '[]');
        $basic_settings_model = new shopSeofilterBasicSettingsModel();
        $basic_settings_model->set('links_sort', $sort_json);
    }

    private function setDisabledLinks($disabled_links_collection)
    {
        $this->disabled_links_model->truncate();

        foreach ($disabled_links_collection as $storefront => $categories) {
            foreach ($categories as $category_id => $disabled_links) {
                foreach ($disabled_links as $disabled_link) {
                    $disabled_link['storefront'] = $storefront;
                    $disabled_link['category_id'] = $category_id;

                    $this->disabled_links_model->insert($disabled_link);
                }
            }
        }
    }

    private function setDisabledExtends($disabled_extends_collection)
    {
        $this->disabled_extends_model->truncate();

        $disabled_extends_collection = array_unique($disabled_extends_collection);
        foreach ($disabled_extends_collection as $storefront) {
            $this->disabled_extends_model->insert(
                [
                'storefront' => $storefront,
                ]
            );
        }
    }

    private function setGroupLinks($group_links_collection)
    {
        $this->group_links_model->truncate();

        foreach ($group_links_collection as $storefront => $categories) {
            foreach ($categories as $category_id => $group_links) {
                foreach ($group_links as $group_link) {
                    unset($group_link['id']);
                    $group_link['storefront'] = $storefront;
                    $group_link['category_id'] = $category_id;

                    $this->group_links_model->insert($group_link);
                }
            }
        }
    }
}
