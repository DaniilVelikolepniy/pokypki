<?php

use shopRegionsImportexportHelper as importExportHelper;

class shopRegionsPluginBackendExportRegionsController extends shopRegionsCsvExportController
{
    protected function init()
    {
        parent::init();

        $this->buildRegionsQueue();

        $this->data['params'] = shopRegionsParamModel::getAllParams();
    }

    private function buildRegionsQueue()
    {
        $region_model = new shopRegionsCityModel();

        $region_ids = [];
        foreach ($region_model->select('id')->query() as $row) {
            $region_ids[] = $row['id'];
        }

        $this->data['region_ids'] = $region_ids;
        $this->data['offset'] = 0;
    }

    protected function getMap()
    {
        $map = importExportHelper::getMap();

        return $map;
    }

    protected function isDone()
    {
        return $this->isRegionsQueueEmpty();
    }

    protected function step()
    {
        $region_id = $this->getRegionIdFromQueue();
        $exported_region = $this->getExportedRegion($region_id);
        if ($exported_region) {
            $this->write($exported_region);
        }
        $this->popBrandsQueue();

        return true;
    }

    private function getRegionIdFromQueue()
    {
        return $this->data['region_ids'][$this->data['offset']];
    }

    private function popBrandsQueue()
    {
        $this->data['offset']++;
    }

    private function isRegionsQueueEmpty()
    {
        return $this->data['offset'] === count($this->data['region_ids']);
    }

    protected function getInfo()
    {
        return [
            'processId' => $this->processId,
            'offset' => $this->data['offset'],
            'regions_count' => count($this->data['region_ids']),
        ];
    }

    private function getExportedRegion($region_id)
    {
        $regionsModel = new shopRegionsCityModel();
        $region = $regionsModel->getById($region_id);

        if (!$region) {
            return null;
        }

        $fields = [
            'id' => $region['id'],
            'is_enable' => $region['is_enable'],
            'is_popular' => $region['is_popular'],
            'is_default_for_storefront' => $region['is_default_for_storefront'],
            'country_iso3' => $region['country_iso3'],
            'region_code' => $region['region_code'],
            'name' => $region['name'],
            'phone' => $region['phone'],
            'email' => $region['email'],
            'schedule' => $region['schedule'],
        ];

        $params = shopRegionsParamModel::getAllParams();
        $cityParam = new shopRegionsCityParamModel();

        foreach ($params as $param_id => $name) {
            if (empty($value = $cityParam->query("SELECT `value` FROM `shop_regions_city_param` WHERE `city_id` = {$region_id} AND `param_id` = {$param_id}")->fetchAll())) {
                $fields[$param_id] = '';
            } else {
                $fields[$param_id] = $value[0]['value'];
            }
        }

        return $fields;
    }
}
