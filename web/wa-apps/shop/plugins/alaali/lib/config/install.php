<?php

 /*
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */

try {
    $path = wa('shop')->getDataPath('features/images', true);
    if( ! file_exists($path) ) {
        if ( ! mkdir($path, 0775, true) )
        {
            throw new waException("Can't create dir: ".$path);
        }
    }
} catch ( waException $e) {
    echo $e->getMessage();
}
