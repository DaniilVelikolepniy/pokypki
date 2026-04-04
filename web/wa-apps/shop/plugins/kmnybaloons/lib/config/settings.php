<?php
return array (
    'enable' => array(
        'value' => true,
        'title' => 'Включить плагин',
        'control_type' => waHtmlControl::CHECKBOX,
    ),
    'mobile' => array(
        'value' => true,
        'title' => 'Включить на мобильных устройствах',
        'control_type' => waHtmlControl::CHECKBOX,
    ),
    'enable_sound' => array(
        'value' => true,
        'title' => 'Включить звук',
        'control_type' => waHtmlControl::CHECKBOX,
    ),
    'enable_keys' => array(
        'value' => true,
        'title' => 'Использовать клавиатуру',
        'control_type' => waHtmlControl::CHECKBOX,
    ),
    'bounce_random' => array(
        'value' => false,
        'title' => 'Покачивать случайный шарик',
        'description' => 'Примерно раз в 20-30 секунд автоматически покачивать случайный шарик',
        'control_type' => waHtmlControl::CHECKBOX,
    ),
    'margin' => array(
        'value' => 100,
        'title' => 'Отступ сверху',
        'description' => 'Задайте отступ сверху, чтобы шарики не перекрывали элементы управления. Может быть отрицательным',
        'control_type' => waHtmlControl::INPUT,
    ),
    'real_margin' => array(
        'value' => 0,
        'title' => 'Дополнительный отступ сверху',
        'description' => 'Дополнительный отступ, если первая настройка не помогает. Может быть отрицательным',
        'control_type' => waHtmlControl::INPUT,
    ),
    'color' => array(
        'title' => 'Цвет фона',
        'value' => '#000000',
        'control_type' => waHtmlControl::CUSTOM.' shopKmnybaloonsPlugin::colorControl',
    ),
    'urls' => array(
        'title' => 'Случайная ссылка',
        'description' => 'При клике на шарик будет открываться случайная ссылка из списка. Каждый адрес должен быть на новой строке. Например:<br>' . wa()->getRootUrl(true) . '<br>' . wa()->getRootUrl(true) . 'contacts/',
        'control_type' => waHtmlControl::TEXTAREA,
    )
);
