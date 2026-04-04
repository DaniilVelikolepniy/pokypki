<?php
return array(
    'shop_seopage_collection' => array(
        'id' => array('int', 11, 'null' => 0, 'autoincrement' => 1),
        'name' => array('varchar', 255),
        'hash' => array('varchar', 32),
        ':keys' => array(
            'PRIMARY' => 'id',
        ),
    ),
    'shop_seopage_collection_products' => array(
        'collection_id' => array('int', 11, 'null' => 0),
        'product_id' => array('int', 11, 'null' => 0),
        ':keys' => array(
            'PRIMARY' => array('collection_id', 'product_id'),
        ),
    ),
    'shop_seopage_condition' => array(
        'id' => array('int', 11, 'null' => 0, 'autoincrement' => 1),
        'field' => array('varchar', 32, 'null' => 0),
        'value' => array('varchar', 255, 'null' => 0),
        ':keys' => array(
            'PRIMARY' => 'id',
        ),
    ),
    'shop_seopage_condition_group' => array(
        'id' => array('int', 11, 'null' => 0, 'autoincrement' => 1),
        'mode' => array('varchar', 3, 'null' => 0, 'default' => 'and'),
        'conditions' => array('varchar', 255, 'null' => 0),
        ':keys' => array(
            'PRIMARY' => 'id',
        ),
    ),
    'shop_seopage_page' => array(
        'id' => array('int', 11, 'null' => 0, 'autoincrement' => 1),
        'name' => array('varchar', 255),
        'create_datetime' => array('datetime'),
        'edit_datetime' => array('datetime'),
        'rule_id' => array('int', 11, 'null' => 0),
        'status' => array('int', 1, 'null' => 0, 'default' => '1'),
        'no_mobile' => array('int', 1, 'null' => 0, 'default' => '0'),
        'sitemap' => array('int', 1, 'null' => 0, 'default' => '0'),
        'lastmod' => array('datetime'),
        'changefreq' => array('varchar', 16),
        'priority' => array('float'),
        'sort' => array('int', 9, 'null' => 0, 'default' => '0'),
        ':keys' => array(
            'PRIMARY' => 'id',
        ),
    ),
    'shop_seopage_page_content' => array(
        'id' => array('int', 11, 'null' => 0),
        'name' => array('varchar', 255),
        'title' => array('varchar', 255),
        'url' => array('varchar', 255),
        'keywords' => array('text'),
        'description' => array('text'),
        'content' => array('text'),
        'use_smarty_in_name' => array('int', 1, 'null' => 0, 'default' => '1'),
        'use_link_canonical' => array('int', 1, 'null' => 0, 'default' => '1'),
        ':keys' => array(
            'PRIMARY' => 'id',
        ),
    ),
    'shop_seopage_rule' => array(
        'id' => array('int', 11, 'null' => 0, 'autoincrement' => 1),
        'condition_group_id' => array('int', 11, 'null' => 0),
        ':keys' => array(
            'PRIMARY' => 'id',
        ),
    ),
);
