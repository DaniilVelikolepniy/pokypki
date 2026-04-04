<?php

try {
    $file=$this->path."/lib/actions/shopAlaaliPluginBackendSave.controller.php";
    if( file_exists($file) && !unlink($file)) {
        throw new waException("Can't remove file: ".$file);
    }
} catch (waException $e) {
    echo $e->getMessage();
}