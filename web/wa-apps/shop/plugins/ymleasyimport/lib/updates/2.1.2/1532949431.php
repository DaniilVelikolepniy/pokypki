<?php

    // удаляем ненужные файлы с предыдущей версии (1.2.5.1)
    try
    {
        $fn = wa()->getConfig()->getPath('apps').'/shop/plugins/ymleasyimport/templates/actions/backend/BackendTransport.html';
        waFiles::delete($fn, true);
    }
    catch (Exception $e) {
    }
        
    // удаляем ненужные файлы с предыдущей версии (1.2.5.1)
    try
    {
        $fn = wa()->getConfig()->getPath('apps').'/shop/plugins/ymleasyimport/lib/actions/backend/shopYmleasyimportPluginBackendTransport.action.php';
        waFiles::delete($fn, true);
    }
    catch (Exception $e) {
    }        
