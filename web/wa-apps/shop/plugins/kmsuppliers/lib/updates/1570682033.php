<?php

$m = new waModel();

$m->exec('ALTER TABLE `shop_kmsuppliers_import_log` CHANGE `current_counts` `current_counts` text COLLATE \'utf8_general_ci\' NULL AFTER `current_count`');
