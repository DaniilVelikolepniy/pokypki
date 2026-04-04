<?php
$m = new waModel();

try {
    $m->exec('select * from shop_kmsuppliers_settings_profile');
} catch (waException $ex) {
    $m->exec(
        <<<SQL
create table shop_kmsuppliers_settings_profile (
    id int auto_increment,
    name varchar(300) null,
    description text null,
    created_by int default null null,
    updated_at datetime default null null,
    created_at datetime null,
    constraint shop_kmsuppliers_settings_profile_pk
    primary key (id)
);
SQL
    );

    $m->exec(
        <<<SQL
alter table shop_kmsuppliers_import_settings drop primary key;
SQL
    );

    $m->exec(
        <<<SQL
alter table shop_kmsuppliers_import_settings
	add profile_id int default null null after import_id;
SQL
    );

    $m->exec(
        <<<SQL
create unique index shop_kmsuppliers_import_settings_import_id_name_uindex
	on shop_kmsuppliers_import_settings (import_id, name);
SQL
    );

    $m->exec(
        <<<SQL
create unique index shop_kmsuppliers_import_settings_profile_id_name_uindex
	on shop_kmsuppliers_import_settings (profile_id, name);
SQL
    );

    $m->exec(
        <<<SQL
alter table shop_kmsuppliers_import_settings
  add id int(11) auto_increment primary key first;
SQL
    );
}