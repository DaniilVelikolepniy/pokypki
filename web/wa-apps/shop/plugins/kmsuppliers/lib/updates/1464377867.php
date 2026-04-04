<?php

$path = wa()->getAppPath('plugins/kmsuppliers/lib/vendor/', 'shop');
waFiles::delete($path.'PHPExcel.php');
waFiles::delete($path.'priceReadFilter.php');
