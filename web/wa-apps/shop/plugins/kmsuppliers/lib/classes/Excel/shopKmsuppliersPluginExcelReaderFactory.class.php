<?php

/**
 * Class shopKmsuppliersPluginExcelReaderFactory
 */
class shopKmsuppliersPluginExcelReaderFactory
{
    /**
     * @param $settings
     *
     * @return string
     */
    private static function getClass($settings)
    {
        if (!empty($settings['advanced']['excel_class'])) {
            $classes = shopKmsuppliersPluginSupplierHelper::getSuitableClass($settings);

            $classes = array_keys($classes);
            if (in_array($settings['advanced']['excel_class'], $classes)) {
                return $settings['advanced']['excel_class'];
            } else {
                return reset($classes);
            }
        }

        // monster by default
        return 'PHPExcel';
    }

    /**
     * @param        $settings
     * @param string $readerType
     *
     * @return shopKmsuppliersPluginExcel
     * @throws waException
     */
    public static function create($settings, $readerType = '')
    {
        if (!$readerType) {
            $readerType = self::getClass($settings);
        }

        $className = 'shopKmsuppliersPluginExcel'.$readerType;

        // можно свой класс подставить
        $eventData = ['settings' => $settings, 'className' => $className, 'readerType' => $readerType];
        $customClassName = wa()->event('kmsuppliers.get_excel_reader_class', $eventData);
        if (!empty($customClassName)) {
            $customClassName = (string) is_array($customClassName) ? reset($customClassName) : $customClassName;
            if (class_exists($customClassName)) {
                $className = $customClassName;
            }
        }

        $instance = new $className($settings);
        if ($instance !== null) {
            return $instance;
        }

        throw new waException("No $readerType found");
    }
}
