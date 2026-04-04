<?php

shopRegionsDbMigrationUtil::execAndIgnoreErrorCode(
    'ALTER TABLE `shop_regions_city` DROP INDEX `domain_id`',
    shopRegionsDbMigrationUtil::ER_CANT_DROP_FIELD_OR_KEY
);
shopRegionsDbMigrationUtil::execAndIgnoreErrorCode(
    'ALTER TABLE `shop_regions_city` DROP COLUMN `domain_id`',
    shopRegionsDbMigrationUtil::ER_CANT_DROP_FIELD_OR_KEY
);
shopRegionsDbMigrationUtil::execAndIgnoreErrorCode(
    'ALTER TABLE `shop_regions_city` DROP COLUMN `route`',
    shopRegionsDbMigrationUtil::ER_CANT_DROP_FIELD_OR_KEY
);
