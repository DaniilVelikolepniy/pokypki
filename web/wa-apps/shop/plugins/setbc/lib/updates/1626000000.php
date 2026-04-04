<?php
/*
 * @link https://warslab.ru/
 * @author waResearchLab
 * @Copyright (c) 2021 waResearchLab
 */

$model = new waModel();
try {
    $model->query('select sort from shop_setbc_rule_operation');
} catch (waDbException $e) {
    $query = <<<SQL
ALTER TABLE shop_setbc_rule_operation ADD sort INT(6) NOT NULL DEFAULT '0' AFTER type;
SQL;
    $model->query($query);
    $query = <<<SQL
UPDATE shop_setbc_rule_operation SET sort=id
SQL;
    $model->query($query);
}