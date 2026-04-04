<?php
/**
 * File 1415566932.php
 *
 * Updationg from dirpic 1.0.0 to dirpic 2.1.4.
 * 1. Geting id's where dirpic record is present.
 * 2. Copying files, if exists.
 * 3. Copying default_size file, in new dirpic/dirpics, with v1.0.0 dirpic name in database.
 *
 * @author Ulashev Roman <truetamtam@gmail.com>
 */

$catModel = new shopCategoryModel();
$sPathDirpic100 = wa()->getDataPath('data/dirpic', true, 'shop', false);
$sPathDirpic = wa()->getDataPath('dirpic/dirpics', true, 'shop', false);
$aCats = array();

try {
    $catModel->query("ALTER TABLE shop_category MODIFY dirpic VARCHAR(255) NOT NULL DEFAULT ''");
    $aCats = $catModel->query('SELECT id, dirpic FROM shop_category WHERE dirpic')->fetchAll();

    // no records, no need to move.
    if (count($aCats) < 1) {
        return;
    }

    // copying v1.0.0 files to ...dirpic/dirpics.
    waFiles::copy($sPathDirpic100, $sPathDirpic);

    // getting thumbs sizes.
    $aSizes = dirpicImages::getSettingSizes();

    // adding file with old name from v1.0.0 to ...dirpic/dirpics/{$id}/...
    foreach ($aCats as $cat) {

        $aDirList = waFiles::listdir("{$sPathDirpic}/{$cat['id']}");
        $aOriginResult = array_values(preg_grep("/^{$cat['id']}origin.(jpg|jpeg|JPG|JPEG|png|gif)+$/", $aDirList));

        // if no {$id}origin.* file, skip this id.
        if (count($aOriginResult) < 1)
            continue;

        $sOriginFileName = $aOriginResult[0];
        $sOriginFilePath = "{$sPathDirpic}/{$cat['id']}/{$sOriginFileName}";

        dirpicImages::createThumbs($sOriginFilePath, $aSizes, (int)$cat['id']);
    }
} catch (waDbException $e) {
    waLog::log('[Dirpic].update.db ' . $e->getMessage());
} catch (waException $e) {
    waLog::log('[Dirpic].update ' . $e->getMessage());
}


