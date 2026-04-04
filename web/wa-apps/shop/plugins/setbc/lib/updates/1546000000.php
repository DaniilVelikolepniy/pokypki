<?php
$files_to_delete = array(
    'shopSetbcPluginBackendHandActionRunner.controller.php',
    'shopSetbcPluginBackendHandConditionRunner.controller.php'
);
foreach ($files_to_delete as $file) {
    try {
        waFiles::delete(wa()->getAppPath('plugins/setbc/lib/actions/' . $file));
    } catch (waException $e) {
        waLog::log($e->getMessage());
    }
}