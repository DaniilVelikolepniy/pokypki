<?php
return array(
    'shop_setbc_group' => array(
        'id' => array('int', 11, 'null' => 0, 'autoincrement' => 1),
        'name' => array('varchar', 256, 'null' => 0),
        'sort' => array('int', 11, 'null' => 0),
        ':keys' => array(
            'PRIMARY' => 'id',
        ),
    ),
    'shop_setbc_operation_options' => array(
        'id' => array('int', 11, 'null' => 0, 'autoincrement' => 1),
        'operation_id' => array('int', 8, 'null' => 0),
        'name' => array('varchar', 64, 'null' => 0),
        'value' => array('text', 'null' => 0),
        ':keys' => array(
            'PRIMARY' => 'id',
        ),
    ),
    'shop_setbc_rule' => array(
        'id' => array('int', 11, 'null' => 0, 'autoincrement' => 1),
        'group_id' => array('int', 11, 'null' => 0, 'default' => '0'),
        'name' => array('varchar', 255, 'null' => 0),
        'description' => array('varchar', 256),
        'mode' => array('varchar', 8, 'null' => 0),
        'status' => array('int', 1, 'null' => 0, 'default' => '1'),
        'exclude_set' => array('varchar', 128),
        'merge' => array('varchar', 3, 'null' => 0),
        'sort' => array('int', 4, 'null' => 0),
        'last_run' => array('datetime'),
        ':keys' => array(
            'PRIMARY' => 'id',
        ),
    ),
    'shop_setbc_rule_operation' => array(
        'id' => array('int', 11, 'null' => 0, 'autoincrement' => 1),
        'rule_id' => array('int', 11, 'null' => 0),
        'type' => array('varchar', 16, 'null' => 0),
        'sort' => array('int', 4, 'null' => 0, 'default' => '1'),
        ':keys' => array(
            'PRIMARY' => 'id',
        ),
    ),
);
