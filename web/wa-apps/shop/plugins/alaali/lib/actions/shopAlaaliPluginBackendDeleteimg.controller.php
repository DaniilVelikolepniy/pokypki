<?php

/**
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */

/**
 * Контроллер удаления изображения хараткеристики
 */
class shopAlaaliPluginBackendDeleteimgController extends waJsonController {

    public function execute() {
        $data = waRequest::post();

        if ( empty($data['img_name']) ) {
            $this->errors = "Поучено пустое имя файла изображения";
            $this->response['status'] = false;
            return;
        }

        if( !empty($data['product_id']) && (int)$data['product_id'] <= 0){
            $this->errors = "Неверный параметр product_id: ".$data['product_id'].". Смотрите wa-log/error.log";
            return;
        }

        if( !empty($data['service_id']) && (int)$data['service_id'] <= 0){
            $this->errors = "Неверный параметр service_id: ".$data['service_id'].". Смотрите wa-log/error.log";
            return;
        }

        if ( !empty($data['product_id']) ) {
            $this->deleteProductFeatureImage( (int) $data['product_id'], $data['img_name'] );
        } else if ( !empty($data['service_id']) ) {
            $this->deleteServiceImage( (int) $data['service_id'], $data['img_name'] );
        } else {
            $this->deleteFeatureImage( $data['img_name'] );
        }

        if (!waRequest::isXMLHttpRequest()) {
            if ( !empty($data['product_id']) ) {
                $this->redirect('?action=products#/product/'.$data['product_id'].'/edit/alaali');
            } else if ( !empty($data['service_id']) ){
                $this->redirect(waRequest::server('HTTP_REFERER').'#/alaali_service/');
            } else {
                $this->redirect(waRequest::server('HTTP_REFERER').'#/alaali/');
            }
        }
    }

    private function deleteFeatureImage($img_name){
        $filename = wa()->getDataPath('features', true, 'shop').'/images/'.$img_name.'.*';
        foreach(glob($filename) as $file){
            $result = unlink($file);
            if( !ifset($result) ){
                $this->errors = "Невозможно удалить файл ".$file;
                $this->response['status'] = false;
            } else {
                $this->response['status'] = true;
            }
        }
    }
    private function deleteProductFeatureImage($product_id, $img_name){
        $filename = shopAlaaliHelper::getProductImgPath($product_id).'/'.$img_name.'.*';
        foreach(glob($filename) as $file){
            $result = unlink($file);
            if( !ifset($result) ){
                $this->errors = "Невозможно удалить файл ".$file;
                $this->response['status'] = false;
            } else {
                $this->response['status'] = true;
            }
        }
    }
    private function deleteServiceImage($service_id, $img_name){
        $filename = shopAlaaliHelper::getServicesImgPath().'/'.$service_id.'/'.$img_name.'.*';
        foreach(glob($filename) as $file){
            $result = unlink($file);
                if( !ifset($result) ){
                    $this->errors = "Невозможно удалить файл ".$file;
                    $this->response['status'] = false;
                } else {
                    $this->response['status'] = true;
                }
        }
    }
}