<?php
return array(
    'shop_tinycompress' => array(
        'image_id' => array('int', 11, 'null' => 0),
        'product_id' => array('int', 11, 'null' => 0),
        'filename' => array('varchar', 50, 'null' => 0),
        ':keys' => array(
            'PRIMARY' => array('image_id', 'product_id', 'filename'),
            'product_id' => 'product_id'
        ),
    ),
);
