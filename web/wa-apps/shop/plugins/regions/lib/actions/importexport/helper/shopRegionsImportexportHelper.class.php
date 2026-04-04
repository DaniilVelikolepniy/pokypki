<?php

/**
 * Created by PhpStorm.
 * User: Alex
 * Date: 24.01.2022
 * Time: 15:45
 */

class shopRegionsImportexportHelper
{
    public static function getProductSortOptions()
    {
        return [
            'MANUAL',
            'NAME',
            'PRICE_ASC',
            'PRICE_DESC',
            'RATING_ASC',
            'RATING_DESC',
            'TOTAL_SALES_ASC',
            'TOTAL_SALES_DESC',
            'COUNT',
            'CREATE_DATETIME',
            'STOCK_WORTH',
        ];
    }

    public static function getMap()
    {
        $map =  [
            'id' => 'Id',
            'is_enable' => 'Включён',
            'is_popular' => 'Популярный',
            'is_default_for_storefront' => 'Регион по-умолчанию (для витрины)',
            'country_iso3' => 'Страна',
            'region_code' => 'Регион/область/край',
            'name' => 'Название города',
            'phone' => 'Телефон',
            'email' => 'E-mail',
            'schedule' => 'График работы',
        ];

        $params = shopRegionsParamModel::getAllParams();
        foreach ($params as $param_id => $name) {
            $map[$param_id] = $name;
        }

        return $map;
    }
}
