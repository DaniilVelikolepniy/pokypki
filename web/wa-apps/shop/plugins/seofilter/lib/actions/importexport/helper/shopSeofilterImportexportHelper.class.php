<?php

class shopSeofilterImportexportHelper
{
    public static function encodeFilterUsage($use_mode, $entities)
    {
        if ($use_mode === shopSeofilterFilter::USE_MODE_ALL) {
            return '*';
        } elseif ($use_mode === shopSeofilterFilter::USE_MODE_LISTED) {
            return '*:' . implode(',', $entities);
        } else {
            return '^:' . implode(',', $entities);
        }
    }

    public static function decodeFilterUsage($usage_encoded)
    {
        if ($usage_encoded === '*') {
            $use_mode = shopSeofilterFilter::USE_MODE_ALL;
            $entities = [];

            return [$use_mode, $entities];
        }

        $tmp = explode(':', $usage_encoded);
        if (count($tmp) !== 2) {
            return [shopSeofilterFilter::USE_MODE_ALL, []];
        }

        $entities = explode(',', $tmp[1]);

        if (count($entities) === 0) {
            $use_mode = shopSeofilterFilter::USE_MODE_ALL;
        } elseif ($tmp[0] === '*') {
            $use_mode = shopSeofilterFilter::USE_MODE_LISTED;
        } else {
            $use_mode = shopSeofilterFilter::USE_MODE_EXCEPT;
        }


        return [$use_mode, $entities];
    }

    public static function getAvailableFilterSortOptions()
    {
        return [
            'category' => true,
            'sort' => true,
            'name asc' => true,
            'price desc' => true,
            'price asc' => true,
            'rating desc' => true,
            'rating asc' => true,
            'total_sales desc' => true,
            'total_sales asc' => true,
            'create_datetime desc' => true,
        ];
    }

    /**
     * @param shopSeofilterFilterFeatureValue[] $feature_values
     * @param shopSeofilterFilterFeatureValueRange[] $range_feature_values
     * @return string
     */
    public static function formatFeatureValues($feature_values, $range_feature_values)
    {
        $tmp = [];

        /** @var shopSeofilterFilterFeatureValueActiveRecord[] $all_values */
        $all_values = array_merge($feature_values, $range_feature_values);

        foreach ($all_values as $value) {
            if (!$value->feature || !$value->feature->isExists()) {
                continue;
            }

            if (!array_key_exists($value->feature_id, $tmp)) {
                $name = mb_strtoupper(mb_substr($value->feature->name, 0, 1)) . mb_substr($value->feature->name, 1);

                $tmp[$value->feature_id] = [
                    'feature_name' => trim($name),
                    'values' => [],
                ];
            }

            $tmp[$value->feature_id]['values'][] = trim($value->getValueName());
        }

        $r = [];
        foreach ($tmp as $t) {
            $r[] = "{$t['feature_name']}: " . implode(',', $t['values']);
        }

        return implode('. ', $r);
    }
}
