<?php

/**
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */

/**
 * Контроллер drag&drop загрузки изображений
 */
class shopAlaaliPluginBackendUploadimgajaxController extends waJsonController {
    public function execute()
    {
        $data = waRequest::post();
        $product_id = ifset($data['product_id'],0);
        $service_id = ifset($data['service_id'],0);

        $files = $_FILES;
        if (empty($files)){
            $this->errors = "Пустой массив файлов";
        }

        if ($product_id){
            $uploaddir = shopAlaaliHelper::getProductImgPath($product_id);
            $uploadurl = shopAlaaliHelper::getProductImgPath($product_id, true);
        } elseif ($service_id) {
            $uploaddir = wa()->getDataPath('features/services/'.$service_id.'/', true,'shop');
            $uploadurl = wa()->getDataUrl('features/services/'.$service_id.'/', true, 'shop');
        } else {
            $uploaddir = wa()->getDataPath('features/images/', true,'shop');
            $uploadurl = wa()->getDataUrl('features/images/', true,'shop');
        }
        foreach($files as $name => $file) {
            if ($file['name'] == '' || $file['error'] > 0) {
                continue;
            }
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if ( $ext == 'jpeg' ) {
                $ext = 'jpg';
            }

            if ( !$ext || !strstr($file['type'], "image/") ) {
                $this->errors = "Invalid file type ".$name."(".$file['type'].")";
                waLog::log("Plugin(Alaali): Invalid file type ".$name."(".$file['type'].")", 'error.log');
                continue;
            }

            //чтобы не было путаницы с разными форматами - перед аплоадом чистим всё.
            foreach(glob($uploaddir.$name.".*") as $f){
                $result = unlink($f);
            }

            $filename = $uploaddir.$name.".".$ext;

            switch ($file['type']) {
                case 'image/jpeg':
                    $allow_ext = true;
                    break;
                case 'image/png':
                    $allow_ext = true;
                    break;
                case 'image/gif':
                    $allow_ext = true;
                    break;
                default:
                    $allow_ext = false;
            }

            $setting_namespace = array('shop', 'alaali');
            $app_settings_model = new waAppSettingsModel();
            $config = $app_settings_model->get($setting_namespace);

            if ($allow_ext && !empty($config['resize'])){
                $image = shopImage::generateThumb($file['tmp_name'], $config['size']);
                $image->save($filename, $config['quality']);
            } else {
                //перемещаем загруженный файл по месту прописки.
                if ( ! move_uploaded_file($file['tmp_name'], $filename)) {
                    $this->errors = "Неверная файловая загрузка: ".$name;
                    waLog::log("Plugin(Alaali): Unknown file error: ".$name, 'error.log');
                    continue;
                }
            }
        }

        if(ifset($this->errors)) {
            $this->response['status'] = 'false';
        } else {
            $this->response['status'] = 'true';
            $this->response['filename'] = $uploadurl.$name.".".$ext;
        }

        if (!waRequest::isXMLHttpRequest()) {
            if( !empty($product_id) ){
                $this->redirect(waRequest::server('HTTP_REFERER')."?action=products#/product/$product_id/edit/alaali/");
            } elseif( !empty($service_id) ) {
                $this->redirect(waRequest::server('HTTP_REFERER')."#/alaaliservices/");
            } else {
                $this->redirect(waRequest::server('HTTP_REFERER')."#/alaalifeatures/");
            }
        }
    }
}
