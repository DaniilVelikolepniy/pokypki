<?php

$model = new waModel();

$sql = "
CREATE TABLE IF NOT EXISTS `shop_categorywithsize_category` (
    `category_id` INT NOT NULL,
    `is_size_category` TINYINT(1) NOT NULL DEFAULT 0,
    `feature_id` INT DEFAULT NULL,
    `normalized_size` VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8
";

$model->exec($sql);