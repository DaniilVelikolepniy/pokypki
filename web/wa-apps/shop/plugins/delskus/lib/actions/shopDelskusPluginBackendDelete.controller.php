<?php

/**
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */
class shopDelskusPluginBackendDeleteController extends waJsonController {

    public function execute() {
        $data = waRequest::post();
        $skus=ifset($data['skus']);
        if ( !empty($skus) ){
            $skus_model = new shopProductSkusModel();
            foreach($skus as $value) {
                $ret = $skus_model->delete($value);
                if ( !$ret ) {
                    $this->setError("Cant delete sku_id: ".$value);
                }
            }
        }
        if (!waRequest::isXMLHttpRequest()) {
            $this->redirect(waRequest::server('HTTP_REFERER'));
        }
    }
}
