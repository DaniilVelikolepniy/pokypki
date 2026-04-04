<?php

$model = new waModel();

try {
    $model->query('SELECT `ymleasyimport_id` FROM `shop_category` WHERE 0');
} catch (waDbException $e) {
    $model->exec('ALTER TABLE `shop_category` ADD  `ymleasyimport_id` CHAR( 32 ) NULL, ADD INDEX (  `ymleasyimport_id` ) ');
}

try {
    $model->query('SELECT `ymleasyimport_id` FROM `shop_product` WHERE 0');
} catch (waDbException $e) {
    $model->exec('ALTER TABLE `shop_product` ADD  `ymleasyimport_id` CHAR( 32 ) NULL , ADD INDEX (  `ymleasyimport_id` ) ');
}

try {
    $model->query('SELECT `ymleasyimport_id` FROM `shop_product_images` WHERE 0');
} catch (waDbException $e) {
    $model->exec('ALTER TABLE  `shop_product_images` ADD  `ymleasyimport_id` CHAR( 32 ) NULL , ADD INDEX (  `ymleasyimport_id` ) ');
}

try {
    $model->query('SELECT * FROM `shop_ymleasyimport` WHERE 0');
} catch (waDbException $e) {
    $model->exec('CREATE TABLE IF NOT EXISTS `shop_ymleasyimport` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `name` varchar(50) NOT NULL DEFAULT \'\',
    `url` varchar(512) NOT NULL DEFAULT \'\',
    `category_id` int(11) NOT NULL DEFAULT 0,
    `type_id` int(11) NOT NULL DEFAULT 0,
    `typename_id` int(11) NOT NULL DEFAULT 0,
    `typeurl_id` int(11) NOT NULL DEFAULT 0,
    `typeid_id` int(11) NOT NULL DEFAULT 0,
    `s1` tinyint(1) NOT NULL DEFAULT 0,
    `s2` tinyint(1) NOT NULL DEFAULT 0,
    `s3` tinyint(1) NOT NULL DEFAULT 1,
    `s4` tinyint(1) NOT NULL DEFAULT 0,  
    `s5` tinyint(1) NOT NULL DEFAULT 0,  
    `s6` tinyint(1) NOT NULL DEFAULT 0,  
    `last_update` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `progress` float NOT NULL DEFAULT \'0\',
    `report` varchar(255) NOT NULL DEFAULT \'\',
    `ready` tinyint(4) NOT NULL DEFAULT \'1\',    
    `http_login` VARCHAR(50) NOT NULL DEFAULT  \'\',
    `http_passw` VARCHAR( 50 ) NOT NULL DEFAULT  \'\',
    `calcprice` VARCHAR( 1000 ) NOT NULL DEFAULT  \'\',
    `features_selectable` VARCHAR( 255 ) NOT NULL DEFAULT  \'\',
    `debug` tinyint(1) NOT NULL DEFAULT 0,    
    `offset` INT NOT NULL DEFAULT 0,
    `fn` varchar(255) NOT NULL DEFAULT \'\',
    `statistics` varchar(255) NOT NULL DEFAULT \'\',
    PRIMARY KEY (`id`)
    ) ENGINE=MyISAM DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;');
}

// 01.06.2018 идентификатор прайса 
try {
    $model->query('SELECT `ymleasyimport_price_id` FROM `shop_product` WHERE 0');
} catch (waDbException $e) {
    $model->exec('ALTER TABLE `shop_product` ADD  `ymleasyimport_price_id` CHAR( 32 ) NULL , ADD INDEX (  `ymleasyimport_price_id` ) ');
}

// 01.06.2018 идентификатор прайса 
try {
    $model->query('SELECT `ymleasyimport_price_id` FROM `shop_product_skus` WHERE 0');
} catch (waDbException $e) {
    $model->exec('ALTER TABLE `shop_product_skus` ADD  `ymleasyimport_price_id` CHAR( 32 ) NULL , ADD INDEX (  `ymleasyimport_price_id` ) ');
}


// 21.06.2018 features_selectable
try {
    $model->query('SELECT `features_selectable` FROM `shop_ymleasyimport` WHERE 0');
} catch (waDbException $e) {
    $model->exec('ALTER TABLE `shop_ymleasyimport` ADD  `features_selectable` VARCHAR( 255 ) NOT NULL DEFAULT \'\' ');
}

// 21.06.2018 typeid_id
try {
    $model->query('SELECT `typeid_id` FROM `shop_ymleasyimport` WHERE 0');
} catch (waDbException $e) {
    $model->exec('ALTER TABLE  `shop_ymleasyimport` ADD  `typeid_id` INT NOT NULL DEFAULT  \'0\' AFTER  `type_id` ');
}

// 21.06.2018 идентификатор прайса 
try {
    $model->query('SELECT `ymleasyimport_price_id` FROM `shop_product_features` WHERE 0');
} catch (waDbException $e) {
    $model->exec('ALTER TABLE  `shop_product_features` ADD  `ymleasyimport_price_id` VARCHAR( 32 ) NOT NULL DEFAULT  \'\', ADD INDEX (  `ymleasyimport_price_id` ) ');
}

// 21.06.2018 идентификатор прайса 
try {
    $model->query('SELECT `ymleasyimport_price_id` FROM `shop_product_features_selectable` WHERE 0');
} catch (waDbException $e) {
    $model->exec('ALTER TABLE  `shop_product_features_selectable` ADD  `ymleasyimport_price_id` VARCHAR( 32 ) NOT NULL DEFAULT  \'\', ADD INDEX (  `ymleasyimport_price_id` ) ');
}


// 22.06.2018 debug
try {
    $model->query('SELECT `debug` FROM `shop_ymleasyimport` WHERE 0');
} catch (waDbException $e) {
    $model->exec('ALTER TABLE  `shop_ymleasyimport` ADD  `debug` TINYINT( 1 ) NOT NULL DEFAULT  \'0\' ');
}


// 28.06.2018 offset
try {
    $model->query('SELECT `offset` FROM `shop_ymleasyimport` WHERE 0');
} catch (waDbException $e) {
    $model->exec('ALTER TABLE `shop_ymleasyimport` ADD  `offset` INT NOT NULL DEFAULT 0 ');
}

// 28.06.2018 fn
try {
    $model->query('SELECT `fn` FROM `shop_ymleasyimport` WHERE 0');
} catch (waDbException $e) {
    $model->exec('ALTER TABLE  `shop_ymleasyimport` ADD  `fn` VARCHAR( 255 ) NOT NULL DEFAULT  \'\' ');
}

//02.07.2018 статистика
try {
    $model->query('SELECT `statistics` FROM `shop_ymleasyimport` WHERE 0');
} catch (waDbException $e) {
    $model->exec('ALTER TABLE  `shop_ymleasyimport` ADD  `statistics` VARCHAR( 255 ) NOT NULL DEFAULT  \'\' ');
}

// Youtube ссылка на видео-запись о товаре
try {
    $model->query('SELECT `s5` FROM `shop_ymleasyimport` WHERE 0');
} catch (waDbException $e) {
    $model->exec('ALTER TABLE  `shop_ymleasyimport` ADD  `s5` TINYINT( 1 ) NOT NULL DEFAULT  \'0\' AFTER  `s4` ');
}


try {
    $model->query('SELECT `s6` FROM `shop_ymleasyimport` WHERE 0');
} catch (waDbException $e) {
    $model->exec('ALTER TABLE  `shop_ymleasyimport` ADD  `s6` TINYINT( 1 ) NOT NULL DEFAULT  \'0\' AFTER  `s5` ');
}

