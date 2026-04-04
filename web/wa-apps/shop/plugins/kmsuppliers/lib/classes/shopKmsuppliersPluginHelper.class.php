<?php

class shopKmsuppliersPluginHelper
{
    const SUPPLIER_CHOOSE_MIN_PRICE = 3;
    const SUPPLIER_CHOOSE_MAX_PRICE = 2;
    const SUPPLIER_CHOOSE_MIN_PURCHASE_PRICE = 1;
    const SUPPLIER_CHOOSE_MAX_DELTA = 0;

    public static function assignPagination($view, $start, $limit, $total_rows)
    {
        $pagination = array();
        $limit = empty($limit) ? 1 : $limit;
        $current_page = floor($start / $limit) + 1;
        $total_pages = floor(($total_rows - 1) / $limit) + 1;
        $dots_added = false;
        for ($i = 1; $i <= $total_pages; $i++) {
            if ($i < 2) {
                $pagination[$i] = ($i - 1) * $limit;
                $dots_added = false;
            } else {
                if (abs($i - $current_page) < 2) {
                    $pagination[$i] = ($i - 1) * $limit;
                    $dots_added = false;
                } else {
                    if ($total_pages - $i < 1) {
                        $pagination[$i] = ($i - 1) * $limit;
                        $dots_added = false;
                    } else {
                        if (!$dots_added) {
                            $dots_added = true;
                            $pagination[$i] = false;
                        }
                    }
                }
            }
        }

        $view->assign('start', $start);
        $view->assign('records', $limit);
        $view->assign('total_rows', $total_rows);
        $view->assign('pagination', $pagination);
        $view->assign('current_page', $current_page);
    }

    public static function getLogFilename($detailed = false)
    {
//        static $filename;
//        if ($filename === null) {
        return $detailed ? 'kmsuppliers/kmsuppliers' . $detailed . '.log' : 'kmsuppliers.log';
//        } else {
//            return $filename;
//        }
    }

    public static function getMarkupConditionOperations($v = false)
    {
        $arr = array(
            '>'  => 'больше',
            '>=' => 'больше либо равно',
            '==' => 'равно',
            '<=' => 'меньше либо равно',
            '<'  => 'меньше',
        );
        if ($v) {
            return isset($arr[$v]) ? $arr[$v] : '';
        }

        return $arr;
    }

    public static function getMarkupConditionParams($v = false)
    {
        $arr = array(
            'price'          => 'Текущая цена продажи',
            'purchase_price' => 'Цена закупки (из прайс-листа)',
            'count'          => 'Количество (из прайс-листа)',
        );
        if ($v) {
            return isset($arr[$v]) ? $arr[$v] : '';
        }

        return $arr;
    }

    public static function log($msg, $detailed = '')
    {
        if ($detailed === '') {
            return;
        }
        if (waSystemConfig::isDebug() && wa()->getEnv() === 'cli') {
            echo sprintf(
                "kmsuppliers %s: %s | %s mb\n",
                date('Y-m-d H:i:s'),
                $msg,
                round(memory_get_usage(false) / 1024.0 / 1024.0, 3)
            );
        }
        waLog::log($msg, self::getLogFilename($detailed));
    }

    public static function getSupplierDefaultMarkup($ids, $all_sup = array())
    {
        $markups = array();
        if (!is_array($ids)) {
            $ids = array($ids);
        }
        if (empty($all_sup)) {
            $sm = new shopKmsuppliersPluginSupplierModel();
            $all_sup = $sm->extendSuppliers($sm->getAll('id'));
        }
        foreach ($ids as $id) {
            $settings = $all_sup[$id]['settings'];
            $percent_markup = !empty($settings['min_markup_percent']) ? self::floatVal($settings['min_markup_percent']) : 0;
            if (!$percent_markup) {
                continue;
            }
            $markups[$id] = array(
                'percent_markup' => $percent_markup,
                'fix_markup'     => 0,
                'fix_price'      => 0,
                'round'          => isset($settings['round']) ? $settings['round'] : 1,
                'round_to'       => isset($settings['round_to']) ? $settings['round_to'] : 1,
                'allow_lower'    => isset($settings['min_markup_percent']) && self::floatVal($settings['min_markup_percent']) < 0 ? 1 : 0,
                'min_markup'     => isset($settings['min_markup_rub']) ? self::floatVal($settings['min_markup_rub']) : 0,
                'max_markup'     => 0,
            );
        }

        return $markups;
    }

    public static function floatVal($number)
    {
        return (float)str_replace(
            array(" ", ","),
            array("", "."),
            $number
        );
    }

    public static function evaluateCompare($operation, $value, $price)
    {
        if ($operation == ">") {
            $match = $price > $value;
        } elseif ($operation == ">=") {
            $match = $price >= $value;
        } elseif ($operation == "==") {
            $match = $price == $value;
        } elseif ($operation == "<=") {
            $match = $price <= $value;
        } elseif ($operation == "<") {
            $match = $price < $value;
        } else {
            $match = false;
        }

        return $match;
    }

    /**
     * @deprecated
     */
    public static function chunkSettings($import_id = false)
    {
        if ($import_id) {
            $sis = new shopKmsuppliersPluginImportSettingsModel();
            $settings = $sis->getAllImportSettings($import_id);
            $chunk = $settings['chunk'];
        } else {
            $app_settings_model = new waAppSettingsModel();
            $chunk = $app_settings_model->get(array('shop', 'kmsuppliers'), 'chunk');
        }

        return $chunk ? $chunk : 50;
    }

    //todo: move to reader service
    public static function checkSuppliersPriceFilename($supplier, $filename = false)
    {
        $s_filename_parsed = pathinfo($supplier['filename']);
        $zip_enabled = extension_loaded('zip') && !empty($supplier['settings']['zip']);
        $multi_filenames = !empty($supplier['settings']['filenames']);

        if ($zip_enabled) {
            $zip_file = $supplier['filename'] . '.zip';
            $supplier_filename_regex = str_replace(
                '\*',
                '.+',
                preg_quote($zip_file)
            );
        } elseif ($multi_filenames) {
            $supplier_filename_regex = str_replace(
                array('\*', '\\\d'),
                array('.+', '[0-9]{1}'),
                preg_quote($s_filename_parsed['filename'] . '_kms\d.' . $s_filename_parsed['extension'])
            );
        } else {
            $supplier_filename_regex = str_replace(
                '\*',
                '.+',
                preg_quote($supplier['filename'])
            );
        }

        // wtf https://yadi.sk/i/m5a0jsw6xQxo5 - \p{L}
//        $supplier_filename_regex = str_replace(array('й', 'й', 'ё', 'ё'),
//            array('[й|й]', '[й|й]', '[ё|ё]', '[ё|ё]'), $supplier_filename_regex);

        $supplier_filename_regex = self::replaceDiacritic($supplier_filename_regex);

        // we need to get filename regex or if given filename matches regex
        if (!$filename || preg_match('/^' . $supplier_filename_regex . '$/su', $filename, $m)) {
            return $supplier_filename_regex;
        }
        return false;
    }


    //todo: move to reader service
    /**
     * @param $supplier array
     * @param $file string
     * @param $path string
     *
     * @throws waException
     * @return array|bool
     */
    public static function getSuppliersPriceFilename($supplier, $path = '', $filename = '', $unzip = true)
    {
        $ts = '_unzipped';//time();
        $names = array();

        $filename = empty($filename) ? $supplier['filename'] : $filename;

        $path .= '/';
        $zip_enabled = extension_loaded('zip') && !empty($supplier['settings']['zip']);
        $multi_filenames = !empty($supplier['settings']['filenames']);

        $supplier_filename_regex = str_replace(
            '\*',
            '.+',
            preg_quote($supplier['filename'])
        );

        // zip upload
        if ($zip_enabled) {
            $zip_path = $path . $filename . '.zip';
            $path = $zip_path . '_' . $ts . '/';
            if (file_exists($zip_path) && ($unzip || !file_exists($path))) {
                $zip = new ZipArchive();
                $zip->open($zip_path);

                // re-extract
                waFiles::delete($path, true);
                waFiles::create($path, true);
                if (!$zip->extractTo($path)) {
                    throw new waException('unzip error ' . $zip->getStatusString());
                }
            }
        }

        if ($multi_filenames) {
            $filename_parsed = pathinfo($supplier['filename']);
            $supplier_filename_regex = str_replace(
                array('\*', '\\\d'),
                array('.+', '[0-9]{1}'),
                preg_quote($filename_parsed['filename'] . '_kms\d.' . $filename_parsed['extension'])
            );
        }


        // wtf https://yadi.sk/i/m5a0jsw6xQxo5
        $supplier_filename_regex = self::replaceDiacritic($supplier_filename_regex);

        foreach (waFiles::listdir($path) as $part_name) {
            if (preg_match('/^' . $supplier_filename_regex . '$/su', $part_name)) {
                $names[] = $path . $part_name;
            }
        }

        // if filename collision
        if (!$multi_filenames && count($names) > 1) {
            return false;
        }

        return $names;
    }

    public static function replaceDiacritic($str)
    {
        return str_replace(array("й", "ё", "Й", "Ё"), array("(й|й)", "(ё|ё)", "(Й|Й)", "(Ё|Ё)"), $str);
    }

    public static function getCronJob($name = null)
    {
        static $tasks;
        if (!isset($tasks)) {
            $tasks = array();
            $path = wa()->getAppPath('plugins/' . shopKmsuppliersPlugin::ID . '/lib/config/', 'shop') . 'cron.php';
            if (file_exists($path)) {
                $tasks = include($path);
            } else {
                $tasks = array();
            }
        }

        return $name ? (isset($tasks[$name]) ? $tasks[$name] : null) : $tasks;
    }
}
