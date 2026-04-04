<?php

/**
 *
 * @property boolean $purchase_price_change
 * @property boolean $price_change
 * @property boolean $supplier_choose
 * @property boolean $supplier_choose_zero_count
 * @property boolean $show_product
 * @property boolean $stock_change
 * @property boolean $stock_usecount
 * @property boolean $stock_count_sum
 * @property boolean $stock_add_count
 * @property int     $stock_count_sum_type
 * @property boolean $available
 *
 */
class shopKmsuppliersPluginSettingsActive extends shopKmsuppliersPluginSettingsObject
{
    const STOCK_COUNT_SUM_AS_SELECTED_SUPPLIER_TYPE   = 0;
    const STOCK_COUNT_SUM_RESPECT_SUPPLIER_STOCK_TYPE = 1;
}
