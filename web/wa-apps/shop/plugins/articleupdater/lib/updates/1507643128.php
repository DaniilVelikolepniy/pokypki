<?php

	$path = wa()->getConfig()->getAppConfig('shop');
	$path = $path->getPluginPath('articleupdater');

	waFiles::delete($path."/lib/config/uninstall.php", true);