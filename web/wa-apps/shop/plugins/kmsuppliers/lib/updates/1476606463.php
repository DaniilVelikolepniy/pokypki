<?php

// there should be no non-unique articles... but to be sure..

$m = new waModel();
$t = '1476606463';
try {
    $m->query("CREATE TABLE `shop_kmsuppliers_sku_backup_{$t}` LIKE `shop_kmsuppliers_sku`");
    $m->query("INSERT INTO `shop_kmsuppliers_sku_backup_{$t}` SELECT * FROM `shop_kmsuppliers_sku`");
} catch (waDbException $e) {
    throw new waDbException("Ошибка создания временной таблицы shop_kmsuppliers_sku_backup_{$t}");
}

try {
    $m->query("ALTER TABLE `shop_kmsuppliers_import_current` CHANGE `article` `article` VARCHAR(300) CHARACTER SET utf8  COLLATE utf8_bin  NOT NULL  DEFAULT ''");
} catch (waDbException $e) {
    throw new waDbException("Ошибка обновления shop_kmsuppliers_import_current");
}

try {
    $m->query("ALTER TABLE `shop_kmsuppliers_sku` CHANGE `article` `article` VARCHAR(300) CHARACTER SET utf8 COLLATE utf8_bin NOT NULL DEFAULT ''");
} catch (waDbException $e) {
    throw new waDbException("Ошибка обновления shop_kmsuppliers_sku");
}

try {
    $m->query("ALTER TABLE `shop_kmsuppliers_sku` ADD UNIQUE INDEX (`supplier_id`, `article`)");
//    $m->query("DROP TABLE `shop_kmsuppliers_sku_backup`");
} catch (waDbException $e) {
    $non_unique_articles = $m->query("SELECT  
                  sks1.id id,
                  sks1.article article
              FROM shop_kmsuppliers_sku sks1
              WHERE EXISTS(
                    SELECT  1
                    FROM    shop_kmsuppliers_sku sks2
                    WHERE   
                    sks1.article = sks2.article 
                    AND sks1.supplier_id = sks2.supplier_id
                    LIMIT 1, 1
              )
              ORDER BY sks1.id")->fetchAll();
//    $sil_model = new shopKmsuppliersPluginImportLogModel();
    $sks_model = new shopKmsuppliersPluginSkuModel();
    $art = '';
    $rename = 0;
    foreach ($non_unique_articles as $article) {
        if ($art != $article['article']) {
            $rename = 0;
        } else {
            $rename++;
        }
        $art = $article['article'];

        // will check if this article was used
//        $log = $sil_model->getByField('supplier_sku_id', $article['id']);
        if ($rename) {
            $sks_model->updateById($article['id'], array(
                'article' => $article['article'] . '_' . $rename
            ));
        }
    }

    try {
        $m->query("ALTER TABLE `shop_kmsuppliers_sku` ADD UNIQUE INDEX (`supplier_id`, `article`)");
    } catch (waDbException $e) {
        throw new waDbException("Ошибка добавления уникального индекса в shop_kmsuppliers_sku");
    }
}