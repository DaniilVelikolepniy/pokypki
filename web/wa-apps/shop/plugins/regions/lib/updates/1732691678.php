<?php

shopRegionsDbMigrationUtil::execAndIgnoreErrorCode(
    'ALTER TABLE `shop_regions_city` ADD COLUMN `zip` VARCHAR(255) NULL DEFAULT NULL AFTER `schedule`',
    shopRegionsDbMigrationUtil::ER_DUP_FIELDNAME
);
shopRegionsDbMigrationUtil::execAndIgnoreErrorCode(
    'ALTER TABLE `shop_regions_city` ADD COLUMN `geo_lat` VARCHAR(255) NULL DEFAULT NULL AFTER `zip`',
    shopRegionsDbMigrationUtil::ER_DUP_FIELDNAME
);
shopRegionsDbMigrationUtil::execAndIgnoreErrorCode(
    'ALTER TABLE `shop_regions_city` ADD COLUMN `geo_lon` VARCHAR(255) NULL DEFAULT NULL AFTER `geo_lat`',
    shopRegionsDbMigrationUtil::ER_DUP_FIELDNAME
);
