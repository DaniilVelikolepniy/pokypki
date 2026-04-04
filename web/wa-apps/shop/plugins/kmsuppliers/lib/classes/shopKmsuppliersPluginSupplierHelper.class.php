<?php
/**
 * Created by PhpStorm.
 * User: kirillmaramygin
 * Date: 5/28/16
 * Time: 4:05 PM
 */

class shopKmsuppliersPluginSupplierHelper
{
    private static $classes = [
        'XMLReader'         => [
            'name'         => 'XMLReader',
            'requirements' => [
                'type_xml',
                'php5.2',
                'php5.3',
                'php5.4',
                'php5.5',
                'php5.6',
                'xml',
                'yml',
                'php',
                'php_extensions' => [
                    'xmlreader',
                ],
            ],
        ],
        'Spout'             => [
            'name'         => 'Spout (https://github.com/box/spout)',
            'requirements' => [
                'type_xls',
                'php5.4',
                'php5.5',
                'php5.6',
                'xlsx',
//                'csv',
                'php_extensions' => [
                    'zip',
                    'xmlreader',
                    'simplexml',
                ],
            ],
        ],
        'SpreadsheetReader' => [
            'name'         => 'SpreadsheetReader (https://github.com/nuovo/spreadsheet-reader)',
            'requirements' => [
                'type_xls',
                'php5.3',
                'php5.4',
                'php5.5',
                'php5.6',
                'xls',
                'xlsx',
                'csv',
                'php_extensions' => [
                    'zip',
                ],
            ],
        ],
        'SimpleXLSX'        => [
            'name'         => 'SimpleXLSX (https://github.com/shuchkin/simplexlsx)',
            'requirements' => [
                'type_xls',
                'php5.2',
                'php5.3',
                'php5.4',
                'php5.5',
                'php5.6',
//                'csv',
                'xlsx',
                'formula',
                'php_extensions' => [
                    'zip',
                    'simplexml',
                ],
            ],
        ],
        // monster by default
        'PHPExcel'          => [
            'name'         => 'PHPExcel (https://github.com/PHPOffice/PHPExcel)',
            'requirements' => [
                'type_xls',
                'type_xml',
                'php5.2',
                'php5.3',
                'php5.4',
                'php5.5',
                'php5.6',
                'xml',
                'xls',
                'xlsx',
                'csv',
                'formula',
            ],
        ],
    ];

    private static function getExtension($filename)
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        switch ($extension) {
            case 'xlsx':
            case 'xltx':
            case 'xlsm':
            case 'xltm':
                return 'xlsx';
            case 'xls':
            case 'xlt':
                return 'xls';
            case 'ods':
            case 'odt':
                return 'ods';
            case 'csv':
                return 'csv';
            case 'xml':
            case 'yml':
                return 'xml';
        }

        return false;
    }

    private static function getPhpVersion()
    {
        if (version_compare(PHP_VERSION, '5.6.0') >= 0) {
            return 'php5.6';
        }
        if (version_compare(PHP_VERSION, '5.5.0') >= 0) {
            return 'php5.5';
        }
        if (version_compare(PHP_VERSION, '5.4.0') >= 0) {
            return 'php5.4';
        }
        if (version_compare(PHP_VERSION, '5.3.0') >= 0) {
            return 'php5.3';
        }

        return 'php5.2';
    }

    /**
     * @param $settings
     *
     * @return array
     */
    public static function getSuitableClass($settings)
    {
        $result = [];
        $extension = self::getExtension($settings['filename']);
        $php_version = self::getPhpVersion();
        $settings = isset($settings['settings']) ? $settings['settings'] : $settings; // костыльчтобего
        $uses_formula = !empty($settings['advanced']['formula']) ? 'formula' : false;
        $user_type = isset($settings['filetype']) ? $settings['filetype'] : '';
        foreach (self::$classes as $class => $data) {
            if (!in_array($extension, $data['requirements'])) {
                // если ввел какой-то непонятный файл со странным разрешением - то надо вывести все
                // возможные обработчки для этого типа, основываясь на radio из настроек
                if ($extension == false && in_array('type_'.$user_type, $data['requirements'])) {
                    $result[$class] = [
                        'class' => $class,
                        'name'  => $data['name'],
                    ];
                }
                continue;
            }
            if (!in_array($php_version, $data['requirements'])) {
                continue;
            }
            if (($uses_formula && !in_array($uses_formula, $data['requirements']))) {
                continue;
            }
            $all_extensions_exist = true;
            if (isset($data['requirements']['php_extensions'])) {
                foreach ($data['requirements']['php_extensions'] as $php_extension) {
                    if (!extension_loaded($php_extension)) {
                        $all_extensions_exist = false;
                        break;
                    }
                }
            }
            if ($all_extensions_exist) {
                $result[$class] = [
                    'class' => $class,
                    'name'  => $data['name'],
                ];
            }
        }

        return $result;
    }
}
