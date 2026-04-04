<?php
return array(
    'set_id' => array(
        'title' => 'Список с исключениями',
        'description' => 'Выберите список товаров к которым не будет применяться ни одно из правил распределения',
        'control_type' => waHtmlControl::SELECT,
        'options_callback' => array(
            'shopSetbcPluginHelper',
            'settingsSetList'
        )
    ),
    'new_up' => array(
        'title' => 'Новые правила сверху',
        'description' => 'Включите эту опцию, если хотите чтобы созданные новые правила были вверху списка',
        'control_type' => waHtmlControl::CHECKBOX,
        'value' => 0,
    ),
    'information' => array(
        'control_type' => waHtmlControl::HELP,
        'description' => 'Работа с плагином осуществляется в разделе <a href="?action=settings#/setbc/"><b>Магазин - Настройки - Управление товарами</b></a><br><br>',
        'title' => ''
    ),
    'cron_command_help' => array(
        'control_type' => waHtmlControl::CUSTOM . ' ' . 'shopSetbcPlugin::settingsCronCommand',
        'title' => ''
    ),
);