<?php
return array(
    'auto' => array(
        'value' => 0,
        'title' => _wp('Automatically generate blank SKUs when saving'),
        'description' => '',
        'control_type' => waHtmlControl::CHECKBOX,
    ),
    'showList' => array(
        'value' => 0,
        'title' => _wp('Show the list of items in the product table') . ' ' . _wp('Only UI mode >= 2'),
        'description' => '',
        'control_type' => waHtmlControl::CHECKBOX,
    ),
);
