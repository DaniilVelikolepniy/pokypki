<?php
return array(
    'contactme_data' => array(
        'id' => array('int', 'null' => 0, 'autoincrement' => 1),
        'profile_id' => array('int'),
        'name' => array('varchar', 255, 'null' => 0, 'default' => ''),
        'value' => array('text'),
        ':keys' => array(
            'PRIMARY' => 'id',
            'uniq_data' => array('profile_id', 'name', 'unique' => 1),
        ),
    ),
    'contactme_fields' => array(
        'id' => array('int', 'null' => 0, 'autoincrement' => 1),
        'name' => array('varchar', 255, 'null' => 0, 'default' => ''),
        'show' => array('int', 'null' => 0, 'default' => '1'),
        'required' => array('int', 'null' => 0, 'default' => '0'),
        'profile_id' => array('int unsigned'),
        'sort' => array('int unsigned', 'null' => 0, 'default' => '0'),
        'type' => array('varchar', 255),
        'placeholder' => array('varchar', 255),
        'default' => array('varchar', 255),
        ':keys' => array(
            'PRIMARY' => 'id',
        ),
    ),
    'contactme_message' => array(
        'id' => array('int', 'null' => 0, 'autoincrement' => 1),
        'profile_id' => array('int', 'null' => 0),
        'create_datetime' => array('datetime'),
        'contact_id' => array('int'),
        'status' => array('varchar', 255, 'null' => 0),
        'referer_name' => array('varchar', 255),
        'referer_url' => array('varchar', 500),
        ':keys' => array(
            'PRIMARY' => 'id',
        ),
    ),
    'contactme_message_values' => array(
        'id' => array('int', 'null' => 0, 'autoincrement' => 1),
        'profile_id' => array('int', 'null' => 0),
        'message_id' => array('int', 'null' => 0),
        'name' => array('varchar', 255, 'null' => 0, 'default' => ''),
        'value' => array('text'),
        'field_id' => array('int', 'null' => 0),
        'field_type' => array('varchar', 255),
        ':keys' => array(
            'PRIMARY' => 'id',
        ),
    ),
    'contactme_profile' => array(
        'id' => array('int', 'null' => 0, 'autoincrement' => 1),
        'name' => array('varchar', 255, 'null' => 0, 'default' => ''),
        ':keys' => array(
            'PRIMARY' => 'id',
        ),
    ),
    
);
