<?php

/*
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */

try {
    $delete = array(
        "/lib/actions/shopAlaaliPluginBackendDeleteimgsrv.controller.php",
        "/lib/actions/shopAlaaliPluginBackendSettings.controller.php",
        "/lib/actions/shopAlaaliPluginSettingsMaincontent.action.php",
        "/lib/actions/shopAlaaliPluginEdit.action.php",
        "/lib/actions/shopSettingsAlaali.action.php",
        "/lib/actions/shopSettingsAlaali_service.action.php",
        "/lib/actions/shopAlaaliPluginBackendUploadimg.controller.php",
        "/lib/actions/shopAlaaliPluginBackendUploadimg_service.controller.php",
        "/lib/actions/shopAlaaliPluginBackendUploadimgproducts.controller.php",
        "/lib/actions/shopAlaaliPluginProductpage.action.php",
        "/lib/layouts/shopAlaaliPluginBackendDefault.layout.php",
        "/lib/layouts/lib/actions/shopSettingsAlaalifeatures.action.php",
        "/lib/layouts/lib/actions/shopSettingsAlaaliservices.action.php",
        "/templates/actions/backend/content.html",
        "/templates/actions/backend/autoclick.html",
        "/temlpates/actions/settings/main.html",
        "/templates/actions/settings/content_service.html",
        "/templates/actions/settings/edit_product.html",
        "/templates/actions/settings/maincontent.html",
        "/templates/actions/settings/maincontent_service.html",
        "/templates/actions/settings/main.html",
        "/templates/layouts/BackendDefault.html"
    );
    foreach($delete as $filename){
        $file=$this->path.$filename;
        if( file_exists($file) && !unlink($file)) {
            throw new waException("Can't remove file: ".$file);
        }
    }

    $dir=$this->path."/lib/layouts";
    if( file_exists($dir) && !rmdir($dir)) {
        throw new waException("Can't remove dir: ".$dir);
    }

    $setting_namespace = array('shop', 'alaali');
    $app_settings_model = new waAppSettingsModel();
    $app_settings_model->del($setting_namespace, 'product_view');

} catch (waException $e) {
    echo $e->getMessage();
}