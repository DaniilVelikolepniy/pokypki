<?php
$m = new waModel();

try{
    $m->query("SELECT `currency` FROM shop_kmsuppliers_markup_rule");
} catch (waException $ex) {
    $m->query("ALTER TABLE shop_kmsuppliers_markup_rule ADD `currency` varchar(3) default null");

    $currency_model = new shopCurrencyModel();
    $primaryCurrency = $currency_model->getPrimaryCurrency();

    $m->exec('update shop_kmsuppliers_markup_rule set currency = s:primary', ['primary' => $primaryCurrency]);
}
