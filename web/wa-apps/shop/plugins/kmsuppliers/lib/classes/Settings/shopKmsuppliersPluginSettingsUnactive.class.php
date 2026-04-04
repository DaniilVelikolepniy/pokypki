<?php

/**
 * @property boolean $type
 * @property boolean $zero_price
 * @property boolean $zero_count
 * @property boolean $unavailable
 * @property boolean $hide_product
 * @property boolean $check_nonbind_skus
 */
class shopKmsuppliersPluginSettingsUnactive extends shopKmsuppliersPluginSettingsObject
{
    const SKUS_ALL = 0;
    const SKUS_BINDED_WITH_SUPPLIERS = 1;
    const SKUS_BINDED_WITH_THIS_IMPORT_SUPPLIERS = 2;
}
