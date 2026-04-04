<?php

$path = wa()->getAppPath('plugins/kmsuppliers/templates/actions/supplier/', 'shop');
waFiles::delete($path.'supplier.js');
waFiles::delete($path.'suppliercreate.js');
