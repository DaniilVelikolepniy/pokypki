<?php
/*
 * @link https://warslab.ru/
 * @author waResearchLab
 * @Copyright (c) 2023 waResearchLab
 */

class shopSetbcPluginConditionOzonseller extends shopSetbcPluginCondition
{
    const MIN_VERSION = '2023.10.0';

    protected function check($condition)
    {
        if (!shopSetbcPluginHelper::checkInstallPlugin('ozonseller', self::MIN_VERSION)) {
            $this->condition_collection->addWhere('p.id=0');
            return;
        }
        $model = new shopOzonsellerPluginAccountModel();
        if (wa_is_int($condition['cond'])) {
            $accounts = $model->getByField('id', $condition['cond'], true);
        } else $accounts = $model->getAll();
        if (!$accounts) {
            waLog::log(_wp('Не удалось получить аккаунт Ozon'), shopSetbcPluginTextHelper::FILE_LOG_ERROR);
            $this->condition_collection->addWhere('p.id=0');
            return;
        }
        foreach ($accounts as $account) {
            switch ($condition['value']) {
                case 'publics':
                case 'unpublics':
                case 'task':
                    $operand = $condition['value'] === 'unpublics' ? 'NOT IN' : 'IN';
                    $query = <<<SQL
select distinct product_id from shop_ozonseller_product where account_id=i:account_id
SQL;
                    if ($condition['value'] === 'task') {
                        $query .= ' and task_id is not null';
                    }
                    $product_ids = $model->query($query, ['account_id' => $account['id']])->fetchAll(null, true);
                    if (!$product_ids) $product_ids = [0];
                    $this->condition_collection->addWhere('(p.id ' . $operand . '(' . shopSetbcPluginHelper::escapeIds($product_ids) . '))');
                    break;
                default:
                    try {
                        $socket = new shopOzonsellerPluginOzonApi($account['id']);
                        if ($items = $socket->getFullOzonProductsList(1000, ['visibility' => $condition['value']])) {
                            $offer_ids = array_column($items, 'offer_id');
                            unset($items);
                            $query = <<<SQL
select distinct product_id from shop_ozonseller_product where account_id={$account['id']} and offer_id in (s:offer_ids)
SQL;
                            $params = ['offer_ids' => $offer_ids];
                            $product_ids = $model->query($query, $params)->fetchAll(null, true);
                        } else {
                            $product_ids = [0];
                        }
                    } catch (waDbException|waException $e) {
                        waLog::log($e->getMessage(), shopSetbcPluginTextHelper::FILE_LOG_ERROR);
                        $product_ids = [0];
                    }
                    $this->condition_collection->addWhere('(p.id IN (' . shopSetbcPluginHelper::escapeIds($product_ids) . '))');
                    break;
            }
        }
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        $params['control_type'] = waHtmlControl::SELECT;
        $options = [
            ['title' => _wp('Выберите вариант'), 'value' => ''],
            ['title' => _wp('Опубликованные в Ozon'), 'value' => 'publics'],
            ['title' => _wp('Неопубликованные в Ozon'), 'value' => 'unpublics'],
            ['title' => _wp('На модерации в Ozon'), 'value' => 'task']
        ];
        $statuses = shopOzonsellerPluginHelper::getConfigFile('ozon_product_statuses.php');
        foreach ($statuses as $status_id => $name) {
            $options[] = ['title' => $name, 'value' => $status_id, 'group' => _wp('Доступные статусы Ozon')];
        }
        $params['options'] = $options;
    }

    protected function getHtmlControlValues($condition, &$params)
    {
        $options = [['title' => _wp('Все аккаунты Ozon'), 'value' => 'all']];
        $model = new shopOzonsellerPluginAccountModel();
        if (!$model->countAll()) {
            return $this->setWarningControl($params, _wp('Отсутствуют настроенные аккаунты Ozon'));
        }
        foreach ($model->getAllAccounts() as $account) {
            $options[] = ['title' => $account['name'], 'value' => $account['id']];
        }
        $params['options'] = $options;
        $params['value'] = ifset($condition['account_id']);
        return $options;
    }

    protected function getPreHtmlControl($condition, &$params)
    {
        $html = '';
        if (shopSetbcPluginHelper::checkInstallPlugin('ozonseller', self::MIN_VERSION)) {
            $html = '<span class="gray">В аккаунте Ozon</span>&nbsp;&nbsp;';
        } else {
            $html = $this->setWarningControl($params, sprintf(shopSetbcPluginTextHelper::PLUGIN_NEED_INSTALL, _wp('Ozon: Интеграция ver.' . self::MIN_VERSION . ' и выше')));
        }
        return $html;
    }
}