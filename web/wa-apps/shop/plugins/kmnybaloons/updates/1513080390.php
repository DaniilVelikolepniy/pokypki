<?php

$to_delete = array('kmnybaloons16.png', 'kmnybaloons24.png', 'kmnybaloons48.png', 'kmnybaloons96.png');
foreach ($to_delete as $item) {
    waFiles::delete(wa()->getAppPath('plugins/kmnybaloons/img/' . $item, 'shop'), true);
}
waFiles::delete(wa()->getAppPath('plugins/kmnybaloons/js/ny.swf', 'shop'), true);
waFiles::delete(wa()->getAppPath('plugins/kmnybaloons/js/swfobject.min.js', 'shop'), true);
