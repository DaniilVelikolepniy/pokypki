<?php

class shopKmsuppliersPluginSupplierActions extends waJsonActions
{
    private function checkRigths()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }
    }

    public function preExecute()
    {
        parent::preExecute();

        $this->checkRigths();
    }

    public function defaultAction()
    {
    }

    public function readersAction()
    {
        $this->checkRigths();

        $settings = waRequest::post('supplier', array(), waRequest::TYPE_ARRAY);
        if ($settings) {
            $this->response = shopKmsuppliersPluginSupplierHelper::getSuitableClass($settings);
        } else {
            $this->errors = 'не передано параметров';
        }
    }

    public function autobindAction()
    {
        $this->checkRigths();

        $sids = waRequest::post('sids');
        $rules = waRequest::post('rules');
    }

    public function getfeaturesAction()
    {
        $feature_model = new shopFeatureModel();
        $features = $feature_model->select('id, name')->order('id DESC')->fetchAll();
        $this->response = $features;
    }

    public function skuStatAction()
    {
        $this->checkRigths();

        $supplier_sku_id = waRequest::post('supplier_sku_id', false);
        $supplier_id = waRequest::post('supplier_id', false);

        if (!$supplier_id && !$supplier_sku_id) {
            return false;
        }

        $m = new shopKmsuppliersPluginImportSkusModel();
        $stat = $m->getSupplierSkuStat($supplier_sku_id, $supplier_id);
        $graph = array();
        foreach ($stat as $i => $item) {
            $utime = strtotime($item['created_at']);
            $date = date("Y-m-d", $utime);
            if (!isset($graph[$date])) {
                $graph['purchase'][$date] = array(
                    strtotime($date) * 1000,
                    (float) $item['purchase_price']
                );
                $graph['price'][$date] = array(
                    strtotime($date) * 1000,
                    (float) $item['price']
                );
            }
        }
        $this->response = array(
            'graph' => array(
                array_values($graph['purchase']),
//                array_values($graph['price']),
            )
        );
    }
}
