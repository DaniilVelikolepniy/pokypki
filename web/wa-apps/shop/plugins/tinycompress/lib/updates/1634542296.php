<?php

/*
 * @author Gaponov Igor <gapon2401@gmail.com>
 */

// Удаление ненужных файлов
$files = array(
    dirname(__FILE__) . '/../../../lib/classes/shopTinycompressCurl.class.php',
    dirname(__FILE__) . '/../../../lib/classes/shopTinycompressFopen.class.php',
    dirname(__FILE__) . '/../../../config/cacert.pem',
);

foreach ($files as $file) {
    try {
        waFiles::delete($file, true);
    } catch (waException $e) {

    }
}