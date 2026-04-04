<?php

 /*
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */
$uninstall_errors = array();

function delDir($dir) {
    if (!file_exists($dir)) { 
        return true;
    }

    if (!is_dir($dir)) {
        return @unlink($dir);
    }

    foreach (scandir($dir) as $item) {
        if ($item == '.' || $item == '..') {
            continue;
        }
        if (!delDir($dir . DIRECTORY_SEPARATOR . $item)) {
            $uninstall_errors[] = "Cant remove dir $dir";
        }
    }

    if ( ! @rmdir($dir) ) {
        $uninstall_errors[] = "Cant remove dir $dir";
    }
}

try {
    delDir(wa('shop')->getDataPath('features', true));
    if (!empty($uninstall_errors)) {
        throw new waException(implode('\n', $uninstall_errors));
    }
} catch ( waException $e) {
    echo $e->getMessage();
}
