<?php

class shopSeofilterCatalogCacheHelper
{
    public static function productTypesHash(array $product_type_ids)
    {
        sort($product_type_ids);

        return sha1(implode('/', $product_type_ids));
    }
}
