<?php

$path = wa()->getConfig()->getAppConfig('shop');
$path = $path->getPluginPath('articleupdater');

waFiles::delete($path . "/lib/actions/shopArticleupdaterPluginUpdate.controller.php", true);
waFiles::delete($path . "/lib/config/install.php", true);
waFiles::delete($path . "/templates/toolbar.html", true);