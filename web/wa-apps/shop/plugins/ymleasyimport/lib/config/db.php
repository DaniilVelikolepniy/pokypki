<?php
return array(

    'shop_ymleasyimport' => array(
        'id' => array('int', 11, 'null' => 0, 'autoincrement' => 1),
        'name' => array('varchar', 50, 'null' => 0, 'default' => ''),
        'url' => array('varchar', 512, 'null' => 0, 'default' => ''),
        'category_id' => array('int', 11, 'null' => 0, 'default' => 0),
        'type_id' => array('int', 11, 'null' => 0, 'default' => 0),
        'typename_id' => array('int', 11, 'null' => 0, 'default' => 0),
        'typeurl_id' => array('int', 11, 'null' => 0, 'default' => 0),
        'typeid_id' => array('int', 11, 'null' => 0, 'default' => 0),
        's1' => array('tinyint', 1, 'null' => 0, 'default' => 0),
        's2' => array('tinyint', 1, 'null' => 0, 'default' => 0),
        's3' => array('tinyint', 1, 'null' => 0, 'default' => 1),
        's4' => array('tinyint', 1, 'null' => 0, 'default' => 0),
        's5' => array('tinyint', 1, 'null' => 0, 'default' => 0),
        's6' => array('tinyint', 1, 'null' => 0, 'default' => 0),
        'last_update' => array('timestamp', 'null' => 0, 'default' => 'CURRENT_TIMESTAMP'),
        'progress' => array('float', 'null' => 0, 'default' => 0),
        'report' => array('varchar', 255, 'null' => 0, 'default' => ''),        
        'ready' => array('tinyint', 4, 'null' => 0, 'default' => 1),
        'http_login' => array('varchar', 50, 'null' => 0, 'default' => ''),
        'http_passw' => array('varchar', 50, 'null' => 0, 'default' => ''),
        'calcprice' => array('varchar', 1000, 'null' => 0, 'default' => ''),
        'features_selectable' => array('varchar', 255, 'null' => 0, 'default' => ''),
        'debug' => array('tinyint', 1, 'null' => 0, 'default' => 0),
        'offset' => array('int', 11, 'null' => 0, 'default' => 0),
        'fn' => array('varchar', 255, 'null' => 0, 'default' => ''),
        'statistics' => array('varchar', 255, 'null' => 0, 'default' => ''),
        ':keys' => array(
            'PRIMARY' => 'id',
        ),
    ),

);
