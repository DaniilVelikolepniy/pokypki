<?php

$m = new waModel();

$m->query('ALTER TABLE `shop_kmsuppliers_import` CHANGE `suppliers` `suppliers` VARCHAR(500)  CHARACTER SET utf8  COLLATE utf8_general_ci NULL DEFAULT NULL');