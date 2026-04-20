<?php

class shopCategorywithsizePluginSkuResolver
{
    public function resolve(array $product, $feature_id, $normalized_size)
    {
        if (empty($product['skus'])) {
            return null;
        }

        $matched = array();

        foreach ($product['skus'] as $sku) {
            if (empty($sku['features'][$feature_id])) {
                continue;
            }

            $sku_size = shopCategorywithsizePluginSizeNormalizer::normalize(
                $sku['features'][$feature_id]
            );

            if ($sku_size !== $normalized_size) {
                continue;
            }

            $matched[] = $sku;
        }

        if (!$matched) {
            return null;
        }

        usort($matched, function ($a, $b) {
            $price_a = (float)$a['price'];
            $price_b = (float)$b['price'];

            if ($price_a === $price_b) {
                return (int)$a['id'] - (int)$b['id'];
            }

            return ($price_a < $price_b) ? -1 : 1;
        });

        return reset($matched);
    }
}