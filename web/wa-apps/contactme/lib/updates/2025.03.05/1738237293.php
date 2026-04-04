<?php

// old files
$files = array(
    '/lib/actions/backend/contactmeBackendSettings.action.php',
    '/lib/actions/backend/contactmeBackendSettingsSave.controller.php',
    '/lib/actions/backend/contactmeBackendFieldDelete.controller.php',
    '/templates/actions/backend/BackendSettings.html'

);

$path = rtrim($this->getAppPath(), '/');

// remove old files
foreach ($files as $file) {
    if (file_exists($path.$file)) {
        unlink($path.$file);
    }
}

$model = new waModel();
try {
$sql = <<<SQL
CREATE TABLE IF NOT EXISTS `contactme_data` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `profile_id` int(11),
    `name` varchar(255) NOT NULL DEFAULT '',
    `value` TEXT,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_data` (`profile_id`, `name`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8
SQL;

$model->exec($sql);
} catch (waDbException $e) {
   
}

try {
$idx = $model->query("SHOW INDEX FROM contactme_data")->fetchAll('Key_name', 2);
if (!isset($idx['uniq_data'])) { 
        
$sql = <<<SQL
ALTER TABLE `contactme_data`
  ADD UNIQUE KEY `uniq_data` (`profile_id`,`name`)
SQL;
$model->exec($sql);
}
} catch (waDbException $e) {
    
}

try {
$sql = <<<SQL
CREATE TABLE IF NOT EXISTS contactme_profile
(
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `name` varchar(255) NOT NULL DEFAULT '',
    PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8
SQL;

$model->exec($sql);
} catch (waDbException $e) {
    
}


try {
$sql = <<<SQL
CREATE TABLE IF NOT EXISTS contactme_message
(
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `profile_id` int(11) NOT NULL,
    `create_datetime` datetime,
    `contact_id` int(11),
    `status` varchar(255),
    PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8
SQL;

$model->exec($sql);
} catch (waDbException $e) {
    
}

try {
$sql = <<<SQL
CREATE TABLE IF NOT EXISTS contactme_message_values
(
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `profile_id` int(11) NOT NULL,
    `message_id` int(11) NOT NULL,
    `name` varchar(255) NOT NULL DEFAULT '',
    `value` TEXT,
    `field_id` int(11) NOT NULL,
    `field_type` varchar(255),
    PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8
SQL;

$model->exec($sql);
} catch (waDbException $e) {
    
}


try {
    $model->query('SELECT `profile_id` FROM `contactme_fields` WHERE 0');
} catch (waDbException $e) {
    $sql = "ALTER TABLE `contactme_fields` ADD `profile_id` integer unsigned null";
    $model->exec($sql);
    
}

try {
    $model->query('SELECT `sort` FROM `contactme_fields` WHERE 0');
} catch (waDbException $e) {
    $sql = "ALTER TABLE `contactme_fields` ADD `sort` integer unsigned not null default 0";
    $model->exec($sql);
    
}

try {
    $model->query('SELECT `type` FROM `contactme_fields` WHERE 0');
} catch (waDbException $e) {
    $sql = "ALTER TABLE `contactme_fields` ADD `type` varchar(255)";
    $model->exec($sql);
    
}

try {
    $model->query('SELECT `placeholder` FROM `contactme_fields` WHERE 0');
} catch (waDbException $e) {
    $sql = "ALTER TABLE `contactme_fields` ADD `placeholder` varchar(255)";
    $model->exec($sql);
    
}

try {
    $model->query('SELECT `default` FROM `contactme_fields` WHERE 0');
} catch (waDbException $e) {
    $sql = "ALTER TABLE `contactme_fields` ADD `default` varchar(255)";
    $model->exec($sql);
    
}


$settings = $this->getSettings();
$profiles = $model->query("select * from contactme_profile")->fetchAll();

if (count($settings) > 1 and empty($profiles)) {
    
    $sql = "INSERT INTO contactme_profile (`name`) values ('Profile1')";
    $profile_id = $model->query($sql)->lastInsertId();
    
    $fields_delete = ['update_time', 'file', 'placeholder', 'txt_req', 'txt_show', 'agreement', 'agreement_text', 'agreement_link', 'subject_placeholder'];
    
    if ($profile_id) {
        foreach ($settings as  $key=>$value) {
            if (!in_array($key, $fields_delete)) {
                $sql = "INSERT IGNORE INTO contactme_data (`profile_id`,`name`,`value`) values ($profile_id, '$key', '$value')";
                $model->exec($sql);
            } else {
                if ($key == 'file' && $value > 0) {
                    $sql = "INSERT INTO contactme_fields (`name`, `show`, `required`, `profile_id`, `sort`, `type`, `placeholder`) values ('"._w('File')."', 1, 0, ".$profile_id.", 0, 'file', '')";
                    $model->exec($sql);
                } 
            }
            if ($key <> 'update_time') {
                $sql = "delete FROM `wa_app_settings` where app_id='contactme' and name='$key'";
                $model->exec($sql);
            }
        }
        $sql = "INSERT IGNORE INTO contactme_data (`profile_id`,`name`,`value`) values ($profile_id, 'on', 0)";
        $model->exec($sql);
        $sql = "INSERT IGNORE INTO contactme_data (`profile_id`,`name`,`value`) values ($profile_id, 'send', 0)";
        $model->exec($sql);
        $sql = "INSERT IGNORE INTO contactme_data (`profile_id`,`name`,`value`) values ($profile_id, 'border_color', '#e7e7e7e')";
        $model->exec($sql);
        $sql = "INSERT IGNORE INTO contactme_data (`profile_id`,`name`,`value`) values ($profile_id, 'border_radius', '0px')";
        $model->exec($sql);
        
        $contactme_fields_model = new contactmeFieldsModel();
        
        $contactme_fields_model ->insert(['name' => _w('Your message'), 'show' => $settings['txt_show'], 'required' =>$settings['txt_req'], 'profile_id' => $profile_id, 'sort' => 0, 'type' => 'textarea', 'placeholder' => $settings['placeholder']]);
        
        if ($settings['agreement'] > 0) {
            $contactme_fields_model->insert(['name' => !empty($settings['agreement_text'])?$settings['agreement_text']:_w("I consent to the processing of personal data"), 'show' => 1, 'required' =>1, 'profile_id' => $profile_id, 'sort' => 0, 'type' => 'checkbox', 'placeholder' => '']);
        }
        
        
        $model->exec("UPDATE contactme_fields set profile_id = i:profile_id", ['profile_id' => $profile_id]);
        
    }

}