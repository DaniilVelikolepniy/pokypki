<?php

use shopRegionsImportexportHelper as importExportHelper;

class shopRegionsPluginBackendImportRegionsController extends shopRegionsCsvImportController
{
    protected function init()
    {
        parent::init();

        $params = shopRegionsParamModel::getAllParams();
        $this->data['param_ids'] = array_keys($params);
        $this->data['offset'] = $this->offset();
        $this->data['size'] = $this->size();
        $this->data['clear'] = $this->clear();
    }

    protected function getMap()
    {
        $source_map = importExportHelper::getMap();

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
        $imported_region = $this->read();

        if (!is_null($imported_region)) {
            $this->handleRegion($imported_region);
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

    private function handleRegion($imported_region)
    {
        $regionsModel = new shopRegionsCityModel();
        $regionId = $imported_region['id'];

        if (!$regionId) {
            return;
        }

        $regionsCityParamModel = new shopRegionsCityParamModel();
        $params = shopRegionsParamModel::getAllParams();

        if ($this->data['clear'] == 'on') {
            $regionsModel->updateById($regionId, [
                'is_enable' => empty($imported_region['is_enable']) ? '' : $imported_region['is_enable'],
                'is_popular' => empty($imported_region['is_popular']) ? '' : $imported_region['is_popular'],
                'is_default_for_storefront' => empty($imported_region['is_default_for_storefront']) ? '' : $imported_region['is_default_for_storefront'],
                'country_iso3' => empty($imported_region['country_iso3']) ? '' : $imported_region['country_iso3'],
                'region_code' => empty($imported_region['region_code']) ? '' : $imported_region['region_code'],
                'name' => empty($imported_region['name']) ? '' : $imported_region['name'],
                'phone' => empty($imported_region['phone']) ? '' : $imported_region['phone'],
                'email' => empty($imported_region['email']) ? '' : $imported_region['email'],
                'schedule' => empty($imported_region['schedule']) ? '' : $imported_region['schedule'],
            ]);


            foreach ($params as $param_id => $name) {
                if (isset($imported_region[$param_id]) && $imported_region[$param_id] !== null) {
                    if (empty($regionsCityParamModel->query("SELECT `param_id` FROM `shop_regions_city_param` WHERE `city_id` = {$imported_region['id']}")->fetchAll())) {
                        $regionsCityParamModel->exec("INSERT INTO `shop_regions_city_param` (city_id, param_id, value) VALUES ({$imported_region['id']}, {$param_id}, {$imported_region[$param_id]})");
                    } else {
                        $regionsCityParamModel->exec("UPDATE `shop_regions_city_param` SET `value` = '{$imported_region[$param_id]}' WHERE `city_id` = {$imported_region['id']} AND `param_id` = {$param_id}");
                    }
                }
            }
        } else {
            $regionsModel->updateById($regionId, $imported_region);

            foreach ($params as $param_id => $name) {
                if (isset($imported_region[$param_id]) && $imported_region[$param_id] !== null) {
                    if (empty($regionsCityParamModel->query("SELECT `value` FROM `shop_regions_city_param` WHERE `city_id` = {$imported_region['id']} AND `param_id` = {$param_id}")->fetchAll())) {
                        $regionsCityParamModel->exec("INSERT INTO `shop_regions_city_param` (city_id, param_id, value) VALUES ({$imported_region['id']}, {$param_id}, {$imported_region[$param_id]})");
                    } else {
                        $regionsCityParamModel->exec("UPDATE `shop_regions_city_param` SET `value` = '{$imported_region[$param_id]}' WHERE `city_id` = {$imported_region['id']} AND `param_id` = {$param_id}");
                    }
                }
            }
        }
    }
}
