<?php


class shopSetbcPluginConditionCurrency extends shopSetbcPluginCondition
{
    protected function check($condition)
    {
        $this->condition_collection->addWhere('(p.currency ' . $condition['cond'] . '"' . $this->escapeData($condition['value']) . '")');
    }

    protected function correctBaseHtmlControl($condition, &$params)
    {
        $model_currency = new shopCurrencyModel();
        if (!$currencies = $model_currency->getAll()) {
            $values[] = array('title' => shopBackendfilterPluginTextHelper::ERROR_NO_CURRENCIES, 'value' => '');
        } else {
            foreach ($currencies as $currency) {
                $values[] = array('title' => $currency['code'], 'value' => $currency['code']);
            }
        }
        $params['options'] = $this->sortArray($values, 'title');
        $params['control_type'] = waHtmlControl::SELECT;
    }

    protected function getHtmlControlValues($condition, &$params)
    {
        return array(
            array('value' => '=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY),
            array('value' => '!=', 'title' => shopSetbcPluginTextHelper::OPTION_EQUALLY_NOT)
        );
    }

    public static function getValues(){
        $model_currency = new shopCurrencyModel();
        if (!$currencies = $model_currency->getAll()) {
            $values[] = array('title' => shopBackendfilterPluginTextHelper::ERROR_NO_CURRENCIES, 'value' => '');
        } else {
            foreach ($currencies as $currency) {
                $values[] = array('title' => $currency['code'], 'value' => $currency['code']);
            }
        }
        return shopSetbcPluginWorker::sortArray($values, 'title');
    }
}