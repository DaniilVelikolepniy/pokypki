<?php
return array (
  'contactinfo' => 
  array (
    'name' => 'Контактная информация',
    'fields' => 
    array (
      'firstname' => 
      array (
        'localized_names' => 'Имя',
        'required' => '',
      ),
      'lastname' => 
      array (
        'localized_names' => 'Фамилия',
        'required' => '',
      ),
      'phone' => 
      array (
        'localized_names' => 'Телефон',
        'required' => '1',
      ),
      'email' => 
      array (
        'localized_names' => 'Email',
        'required' => '1',
      ),
      'address' => 
      array (
        'localized_names' => 'Адрес',
        'fields' => 
        array (
          'street' => 
          array (
            'localized_names' => 'Улица, дом, квартира',
            'required' => '1',
          ),
          'city' => 
          array (
            'localized_names' => 'Город',
            'required' => '1',
          ),
          'region' => 
          array (
            'localized_names' => 'Регион',
            'required' => '',
          ),
        ),
      ),
      'address.shipping' => 
      array (
        'localized_names' => 'Адрес',
        'fields' => 
        array (
          'street' => 
          array (
            'localized_names' => 'Улица, дом, квартира',
            'required' => '1',
          ),
          'city' => 
          array (
            'localized_names' => 'Город',
            'required' => '1',
          ),
        ),
      ),
    ),
    'service_agreement' => '',
    'service_agreement_hint' => '',
  ),
  'confirmation' => 
  array (
    'name' => 'Подтверждение',
    'terms' => '',
  ),
);
