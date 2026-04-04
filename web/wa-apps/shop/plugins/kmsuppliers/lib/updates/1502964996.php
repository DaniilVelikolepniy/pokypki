<?php

$path = wa()->getAppPath('plugins/kmsuppliers/templates/actions/import/', 'shop');
waFiles::delete($path . 'importnew.min.js');

$path = wa()->getAppPath('plugins/kmsuppliers/js/', 'shop');
waFiles::delete($path . 'kmsuppliers.min.js');
waFiles::delete($path . 'kmsuppliers.min.min.js');
waFiles::delete($path . 'supplier.min.js');
waFiles::delete($path . 'suppliercreate.min.js');

$path = wa()->getAppPath('plugins/kmsuppliers/css/', 'shop');
waFiles::delete($path . 'kmsuppliers.min.css');