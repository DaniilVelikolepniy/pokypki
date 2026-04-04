<?php

class shopRegionsPluginDataActions extends waJsonActions
{
    protected function preExecute()
    {
        if (!shopRegionsPlugin::userHasRightsToEditRegions()) {
            throw new waException('Доступ запрещен', 403);
        }
    }

    public function regionsAction()
    {
        $country = waRequest::post('value', '');
        $helper = new shopRegionsHelper();

        $this->response = $helper->getRegionsByCountry($country);
    }

    public function storefrontAction()
    {
        $storefront_name = waRequest::post('value', '');

        if ($storefront_name == 'clone') {
            $plugin_helper = shopRegionsPlugin::getHelper();
            $helper = new shopRegionsHelper();

            $this->response['form'] = $plugin_helper->renderTemplate('StorefrontClone.html', [
                'storefronts' => $helper->getAllStorefronts(),
                'apps' => $this->getAllApps(),
                'selected_apps' => array('shop' => true, 'site' => true),
            ]);
        } elseif ($storefront_name != '') {
            $storefront_service = shopRegionsStorefrontService::getInstance();
            list($domain, $route) = $storefront_service->getDomainAndRoute($storefront_name);
            $storefront_settings = new shopRegionsRoute($domain, $route ? $route['url'] : null);
            $this->response = $storefront_settings->toArray(true, false, true);
        } else {
            $this->response = array();
        }
    }

    public function cloneAction()
    {
        $new_domain_name = strtolower(trim(waRequest::post('new_domain', '')));
        $new_route = strtolower(trim(waRequest::post('new_route', '')));
        $storefront_name = trim(waRequest::post('storefront', ''));
        $selected_apps = waRequest::post('selected_apps', array());
        $new_route = trim($new_route);

        if ($new_route == '') {
            $new_route = '*';
        } elseif ($new_route != '*' && substr($new_route, -1) != '*') {
            if (substr($new_route, -1) == '/') {
                $new_route .= '*';
            } else {
                $new_route .= '/*';
            }
        }

        $new_storefront = $new_domain_name . '/' . $new_route;
        $routing = shopRegionsRouting::getInstance();
        $storefront_routes = shopRegionsRouting::getStorefrontRoutes();

        $this->response['new_storefront'] = null;

        //if (in_array($storefront, $storefront_routes) && !in_array($new_storefront, $storefront_routes))
        if (array_key_exists($storefront_name, $storefront_routes) && !array_key_exists($new_storefront, $storefront_routes)) {
            //$storefront = new shopRegionsRoute($storefront);
            $storefront_service = shopRegionsStorefrontService::getInstance();
            list($domain, $route) = $storefront_service->getDomainAndRoute($storefront_name);
            $storefront = new shopRegionsRoute($domain, $route ? $route['url'] : null);
            $storefront->createClone($new_domain_name, $new_route, $selected_apps);
            $storefront_routes[] = $new_storefront;
            $this->response['new_storefront'] = $new_storefront;
        }

        $helper = new shopRegionsHelper();
        $this->response['storefronts'] = $helper->getAllStorefronts(true);
    }

    public function deleteCityAction()
    {
        $id = waRequest::request('id', null);

        if (!shopRegionsCity::isExists($id)) {
            throw new waException("Region not found", 404);
        }

        $city = shopRegionsCity::load($id);
        $city->delete();
    }

    public function uploadFilesAction()
    {
        $domain = waRequest::post('domain', '');

        if (!empty($domain)) {
            $favicon = waRequest::file('favicon');
            if ($favicon->uploaded()) {
                if ($favicon->extension !== 'ico') {
                    $this->errors = _w('Files with extension *.ico are allowed only.');
                } else {
                    $path = wa('site')->getDataPath('data/' . $domain . '/', true);
                    if (!file_exists($path) || !is_writable($path)) {
                        $this->errors = sprintf(_w('File could not be saved due to the insufficient file write permissions for the "%s" folder.'), 'wa-data/public/site/data/' . siteHelper::getDomain());
                    } elseif (!$favicon->moveTo($path, 'favicon.ico')) {
                        $this->errors = _w('Failed to upload file.');
                    }
                }
            } else {
                try {
                    if ($favicon->error_code != UPLOAD_ERR_NO_FILE) {
                        $this->errors = $favicon->error;
                    }
                } catch (waException $e) {
                }
            }

            $touch_icon = waRequest::file('touchicon');
            if ($touch_icon->uploaded()) {
                if ($touch_icon->extension !== 'png') {
                    $this->errors = _w('Files with extension *.png are allowed only.');
                } else {
                    $path = wa('site')->getDataPath('data/' . $domain . '/', true);
                    if (!file_exists($path) || !is_writable($path)) {
                        $this->errors = sprintf(_w('File could not be saved due to the insufficient file write permissions for the "%s" folder.'), 'wa-data/public/site/data/' . siteHelper::getDomain());
                    } elseif (!$touch_icon->moveTo($path, 'apple-touch-icon.png')) {
                        $this->errors = _w('Failed to upload file.');
                    }
                }
            } else {
                try {
                    if (!$touch_icon || $touch_icon->error_code != UPLOAD_ERR_NO_FILE) {
                        $this->errors = $touch_icon->error;
                    }
                } catch (waException $e) {
                }
            }
        }
    }

    public function massEditAction()
    {
        $action = waRequest::post('action');
        $ids = waRequest::post('region_ids', array());

        $m_city = new shopRegionsCityModel();
        $success = true;

        switch ($action) {
            case 'enable':
                $success = $m_city->enableById($ids);
                break;
            case 'disable':
                $success = $m_city->disableById($ids);
                break;
            case 'makePopular':
                $success = $m_city->makePopularById($ids);
                break;
            case 'makeUnpopular':
                $success = $m_city->makeUnpopularById($ids);
                break;
            case 'assignData':
                $success = $this->assignDadataData($ids);
                break;
            case 'delete':
                $success = shopRegionsCity::deleteById($ids);
                break;
            case 'clone':
                $success = $m_city->cloneById($ids);
                break;
        }

        if (!$success) {
            $this->errors = '';
        }
    }

    private function assignDadataData($ids)
    {
        foreach ($ids as $id) {
            try {
                $this->assignDadataDataOne($id);
            } catch (Exception $e) {
                waLog::log(
                    get_class($e) . ': ' . $e->getMessage() . "\n\n" . $e->getTraceAsString(),
                    'shop/plugins/regions/error.log'
                );
            }
        }

        return true;
    }

    private function assignDadataDataOne($id)
    {
        $city = shopRegionsCity::load($id);

        if (!$city) {
            throw new waException('City not found. id: ' . $id);
        }

        $dadata_client = shopRegionsDadataClient::getInstance();

        if (!$dadata_client) {
            throw new waException('Dadata key is required');
        }

        $address_parts = [];

        $country_model = new waCountryModel();
        $country = $country_model->get($city->getCountryIso3());

        if ($country) {
            $address_parts[] = $country['name'];
        }

        $region_model = new waRegionModel();
        $region = $region_model->get($city->getCountryIso3(), $city->getRegionCode());

        if ($region) {
            $address_parts[] = $region['name'];
        } elseif ($city->getRegionCode()) {
            $address_parts[] = $city->getRegionCode();
        }

        $address_parts[] = $city->getName();
        $address = implode(', ', $address_parts);

        if ($city->getCountryIso3() == 'rus') {
            $response = $dadata_client->queryCleaner('/clean/address', [$address], 'POST');
            $data = ifset($response, 0, null);
        } else {
            $locations = shopRegionsDadataGetLocations::getInstance()->getLocations();

            $response = $dadata_client->querySuggestions('/suggest/address', [
                'query' => $address,
                'locations' => $locations,
                'restruct_value' => false,
                'from_bound' => ['value' => 'city'],
                'to_bound' => ['value' => 'settlement'],
                'count' => 1
            ], 'POST');
            $data = ifset($response, 'suggestions', 0, 'data', null);
        }

        if (!$data) {
            throw new waException('Dadata cannot find info about city. address: ' . $address);
        }

        $builder = shopRegionsDadataLocationBuilder::getInstance();
        $location = $builder->build($data);

        if (!$location) {
            throw new waException('Cannot parse dadata response. address: ' . $address);
        }

        $city->setCountryIso3($location->getCountryIso3());
        $city->setRegionCode($location->getRegionCodeOrName());
        $city->setName($location->getCity());
        $city->setGeoLat($location->getLat());
        $city->setGeoLon($location->getLon());

        if ($location->getZip()) {
            $city->setZip($location->getZip());
        }

        $city->save();
    }

    public function sortRegionsAction()
    {
        $new_order = waRequest::post('order', array());
        $offset = waRequest::post('offset', 0);

        $m_city = new shopRegionsCityModel();
        $m_city->updateCustomOrder($new_order, $offset);
    }

    private function getAllApps()
    {
        $apps = array();

        foreach (wa()->getApps() as $app) {
            $app_id = $app['id'];
            if (!ifset($app['frontend'], false) || $app_id === 'logs') {
                continue;
            }

            $app_icon = $app['icon'][24];
            $app_name = $app['name'];
            $apps[$app_id] = array(
                'name' => $app_name,
                'icon' => '/' . $app_icon,
            );
        }

        return $apps;
    }
}
