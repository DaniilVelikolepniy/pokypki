<?php
$model = new waModel();
try {
    $model->query('select * from shop_setbc_rule where description is not null');
} catch (Exception $e) {
    $query = 'ALTER TABLE shop_setbc_rule ADD description VARCHAR(256) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL AFTER name';
    $model->query($query);
    $actions = array(
        'to_cat' => array('param' => 'category', 'act' => 'set'),
        'set_base_cat' => array('param' => 'category', 'act' => 'set_base'),
        'from_cat' => array('param' => 'category', 'act' => 'del'),
        'to_set' => array('param' => 'set', 'act' => 'set'),
        'from_set' => array('param' => 'set', 'act' => 'del'),
        'set_badge' => array('param' => 'badge', 'act' => 'set'),
        'del_badge' => array('param' => 'badge', 'act' => 'del'),
        'set_tag' => array('param' => 'tag', 'act' => 'set'),
        'del_tag' => array('param' => 'tag', 'act' => 'del'),
        'set_service' => array('param' => 'service', 'act' => 'set'),
        'del_service' => array('param' => 'service', 'act' => 'del'),
        'feature_set' => array('param' => 'feature', 'act' => 'set'),
    );
    $query = 'select sro.* from shop_setbc_operation_options as sro join shop_setbc_rule_operation as sr on sro.operation_id=sr.id where sr.type="actions"';
    $data = $model->query($query)->fetchAll('operation_id', 2);
    foreach ($data as $operation_id => $params) {
        foreach ($params as $param) {
            if ($param['name'] == 'param' && isset($actions[$param['value']])) {
                $query = 'update shop_setbc_operation_options set value=? where id=?';
                $model->query($query, $actions[$param['value']]['param'], $param['id']);
                $query = 'INSERT INTO shop_setbc_operation_options (operation_id,name,value) VALUES (?,"act",?)';
                $model->query($query, $operation_id, $actions[$param['value']]['act']);
            }
        }
    }
}