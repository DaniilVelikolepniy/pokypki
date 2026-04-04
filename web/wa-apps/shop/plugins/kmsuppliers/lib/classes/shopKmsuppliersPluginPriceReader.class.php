<?php

/**
 * Class shopKmsuppliersPluginPriceReader
 */
class shopKmsuppliersPluginPriceReader
{
    const CHUNK_SIZE = 500;
    const ROW_END    = 300000;


    // todo: зачем столько параметров? можно же просто передать объект поставщика

    /**
     * @param      $settings
     * @param      $filename
     * @param      $additional_fields
     * @param bool $detailed_log
     *
     * @return array
     * @throws waException
     */
    public static function readPrice($settings, $filename, $additional_fields, $detailed_log = false)
    {
        $column_description = [];
        if (!empty($settings['column_description'])) {
            $column_description = array_map('trim', explode(',', $settings['column_description']));
        }
        $settings['column_description'] = $column_description;

        $article = [];
        if (!empty($settings['column_article'])) {
            $article = array_map('trim', explode(',', $settings['column_article']));
        }
        $settings['column_article'] = $article;

        $count = [];
        if (!empty($settings['column_count'])) {
            $count = array_map('trim', explode(',', $settings['column_count']));
        }
        $settings['column_count'] = $count;

        $settings['sheet'] = explode(',', $settings['sheet']);

        $settings['row_start'] = $settings['row_start'] ? $settings['row_start'] : 1;
        $settings['row_end'] = $settings['row_end'] ? $settings['row_end'] : self::ROW_END;
        $settings['chunk_size'] = ($settings['row_end'] - $settings['row_start'] < self::CHUNK_SIZE)
            ? $settings['row_end'] - $settings['row_start']
            : self::CHUNK_SIZE;
        $settings['filename'] = $filename;
        $settings['detailed_log'] = $detailed_log;
        $settings['additional_fields'] = $additional_fields;

        shopKmsuppliersPlugin::printPerformanceLog(__METHOD__);

        $reader = shopKmsuppliersPluginExcelReaderFactory::create($settings);

        shopKmsuppliersPlugin::printPerformanceLog(__METHOD__);

        @set_time_limit(0);

        $reader->read();

        shopKmsuppliersPlugin::printPerformanceLog(__METHOD__);

        return [
            'count' => $reader->getArticlesCount(),
            'error' => $reader->getError(),
        ];
    }
}
