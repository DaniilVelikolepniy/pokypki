<?php

/*
 * @link https://warslab.ru/
 * @author waResearchLab
 * @Copyright (c) 2023 waResearchLab
 */

class shopSetbcPluginActionOzonseller extends shopSetbcPluginAction
{
    const MIN_VERSION = '2023.10.0';

    protected function apply($action)
    {
        if (!shopSetbcPluginHelper::checkInstallPlugin('ozonseller', self::MIN_VERSION)) {
            waLog::log(shopSetbcPluginTextHelper::PLUGIN_NOT_INSTALLED, shopSetbcPluginTextHelper::FILE_LOG_ERROR);
            return;
        }
        $model = new shopOzonsellerPluginAccountModel();
        if ($action['account_id'] === 'all') $accounts = $model->getAll();
        else $accounts = $model->getByField('id', $action['account_id'], true);
        if (!$accounts) {
            waLog::log(_wp('Отсутствуют указанные в настройках правила аккаунты Ozon', shopSetbcPluginTextHelper::FILE_LOG_ERROR));
            return;
        }
        $model = new shopOzonsellerPluginProductModel();
        foreach ($accounts as $account) {
            try {
                $param_publics = ['account_id' => $account['id'], 'product_id' => $this->product_ids];
                if (!$publics = $model->getByField($param_publics, true)) continue;
                $socket = new shopOzonsellerPluginOzonApi($account['id']);
            } catch (waException $e) {
                waLog::log($e->getMessage(), shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                continue;
            }

            switch ($action['value']) {
                case 'archived':
                    $ozon_product_ids = array_column($publics, 'ozon_product_id');
                    foreach (array_chunk($ozon_product_ids, 100) as $part) {
                        try {
                            $socket->archiveProducts($part);
                        } catch (Exception $e) {
                            waLog::log($e->getMessage(), shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                        }
                    }
                    break;
                case 'update_price':
                case 'update_quantity':
                    try {
                        $preparator = new shopOzonsellerPluginPreparator($account['id']);
                    } catch (waException $e) {
                        waLog::log($e->getMessage(), shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                        break;
                    }
                    $sku_ids = array_column($publics, 'sku_id');
                    $errors = [];
                    $items = [];
                    if ($action['value'] === 'update_price') {
                        $publics = $model->getPublicsForUpdatePrice($account['id'], $sku_ids);
                        $skus = (new shopProductSkusModel())->getById($sku_ids);
                        foreach ($skus as $sku) {
                            $sku['currency'] = $publics[$sku['id']]['currency'];
                            $sku['ozon_category_id'] = $publics[$sku['id']]['ozon_category_id'];
                            $sku['ozon_product_id'] = (int)$publics[$sku['id']]['ozon_product_id'];
                            $prices = $preparator->getPricesBySku($sku);
                            $item = array_merge(['offer_id' => $preparator->getOfferId($sku['product_id'], $sku['id'], $sku),], $prices, ['product_id' => $sku['ozon_product_id']]);
                            $items[] = $item;
                        }
                        foreach (array_chunk($items, 100) as $part) {
                            usleep(800000);
                            try {
                                if ($result = $socket->updateProductsStocks($items)) {
                                    $errors = $errors + shopOzonsellerPlugin::preparePQResult('quantity', $result);
                                }
                            } catch (Exception $e) {
                                waLog::log($e->getMessage(), shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                            }
                        }
                    } else {
                        if ($publics = $model->getPublicsForUpdateStocks($account['id'], $sku_ids)) {
                            $items = $preparator->getQuantityByPublics($publics);
                            if ($items) {
                                foreach (array_chunk($items, 1000) as $part) {
                                    try {
                                        usleep(800000);
                                        if ($result = $socket->updateProductsStocks($items)) {
                                            $errors = $errors + shopOzonsellerPlugin::preparePQResult('quantity', $result);
                                        }
                                    } catch (Exception $e) {
                                        waLog::log($e->getMessage(), shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                                    }
                                }
                            }
                        }
                        if ($errors) {
                            $model_log = new shopOzonsellerPluginFailLogModel();
                            $publics = $model->getDataForFailLog($account['id'], array_keys($errors));
                            foreach ($publics as $public) {
                                $public['errors'] = $errors[$public['offer_id']];
                                $model_log->updateLog($account['id'], $public);
                            }
                        }
                    }
                    break;
                case 'upgrade':
                    $preparator = new shopOzonsellerPluginPreparator($account['id'], shopOzonsellerPluginPreparator::MODE_PUBLIC);
                    try {
                        $preparator->upgradePublics(array_column($publics, 'offer_id'));
                    } catch (Exception $e) {
                        waLog::log($e->getMessage(), shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                    }
                    break;
                default:
                    waLog::log(sprintf(shopSetbcPluginTextHelper::ERROR_UNKNOWN_ACTION_TYPE, $action['value']), shopSetbcPluginTextHelper::FILE_LOG_ERROR);
            }
        }
    }

    protected function correctBaseHtmlControl($action, &$params)
    {
        $params['options'] = [
            ['title' => 'Выберите действие', 'value' => ''],
            ['title' => 'Перенести товары в архив', 'value' => 'archived'],
            ['title' => 'Обновить цену товаров в Ozon', 'value' => 'update_price'],
            ['title' => 'Обновить остатки товаров в Ozon', 'value' => 'update_quantity'],
            ['title' => 'Обновить описание и характеристики', 'value' => 'upgrade'],
        ];
        return waHtmlControl::getControl(waHtmlControl::SELECT, '', $params);
    }

    protected function getPreHtmlControl($action, &$params)
    {
        if (!shopSetbcPluginHelper::checkInstallPlugin('ozonseller', self::MIN_VERSION)) {
            return $this->setWarningControl($params, sprintf(shopSetbcPluginTextHelper::PLUGIN_NEED_INSTALL, _wp('Ozon: Интеграция ver.' . self::MIN_VERSION . ' и выше')));
        }
        if (!(new shopOzonsellerPluginAccountModel())->countAll()) {
            return $this->setWarningControl($params, _wp('Отсутствуют настроенные аккаунты Ozon'));;
        }

        $options = [['title' => _wp('Все аккаунты Ozon'), 'value' => 'all']];
        $model = new shopOzonsellerPluginAccountModel();
        foreach ($model->getAllAccounts() as $account) {
            $options[] = ['title' => $account['name'], 'value' => $account['id']];
        }
        $params['options'] = $options;
        $params['value'] = ifset($action['account_id']);
        return waHtmlControl::getControl(waHtmlControl::SELECT, self::generateControlName($params, 'account_id'), $params);
    }
}