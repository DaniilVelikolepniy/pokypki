<?php

return array(
    'time'    => '* 10 * * *',
    'app'     => '/usr/bin/php -q',
    'command' => wa()->getConfig()->getPath('root') . DIRECTORY_SEPARATOR . "cli.php shop kmsuppliersPluginImport",
);
