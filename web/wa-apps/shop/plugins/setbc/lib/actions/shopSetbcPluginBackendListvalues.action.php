<?php

class shopSetbcPluginBackendListvaluesAction extends waViewAction
{

    public function execute()
    {
        $error_template = 'BackendSeterror';
        $need_params = array('type', 'count', 'type_id', 'mode', 'value');
        $post = waRequest::post();
        foreach ($need_params as $param) {
            if (!isset($post[$param])) {
                $errors[] = sprintf(shopSetbcPluginTextHelper::ERROR_NO_PARAM, $param);
            }
        }
        if (isset($errors)) {
            $this->setTemplate($error_template);
            $this->view->assign('errors', $errors);
            return;
        }
        if ($post['value'] == 'no_value') {
            $post['value'] = null;
        } else {
            $post['value'] = array_flip(explode(',', $post['value']));
        }
        $values = $vparams = array();
        $sort = false;
        in_array($post['type'], ['setBase', 'tax', 'category_base']) ? $andEnable = false : $andEnable = true;
        $atype = explode('_', $post['type']);
        switch ($atype[0]) {
            case 'category':
                $icon_type = 'folder';
                break;
            case 'feature':
                $model = new shopFeatureModel();
                $feature = $model->getById($post['type_id']);
                $vparams['feature_id'] = $post['type_id'];
                $this->view->assign('type_id', $post['type_id']);
                $icon_type = 'target';
                if(!$feature['multiple']) $andEnable = false;
                break;
            case 'badge':
                $icon_type = 'marker';
                shopSetbcPluginHelper::checkInstallPlugin('bdg') ? $andEnable = true : $andEnable = false;
                break;
            case 'set':
                $icon_type = 'view-thumb-list';
                break;
            case 'tag':
                $icon_type = 'tags';
                break;
            case 'service':
                $icon_type = 'ss service';
                break;
            case 'tax':
                $icon_type = 'percent';
                break;
        }
        if (!$values) {
            $values = shopSetbcPluginWorker::getSelectValues($atype[0], $vparams);
        }

        $this->view->assign('type', $post['type']);
        $this->view->assign('badge_type', shopSetbcPluginHelper::checkInstallPlugin('bdg'));
        $this->view->assign('values', $values);
        $this->view->assign('join', $post['join']);
        $this->view->assign('mode', $post['mode']);
        $this->view->assign('icon_type', $icon_type);
        $this->view->assign('selected', $post['value']);
        $this->view->assign('act', ifset($post['act']));
        $this->view->assign('andEnable', $andEnable);
    }
}