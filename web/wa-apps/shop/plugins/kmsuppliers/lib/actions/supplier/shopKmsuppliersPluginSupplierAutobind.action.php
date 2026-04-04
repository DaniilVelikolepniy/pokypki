<?php

/**
 * Created by PhpStorm.
 * User: kirillmaramygin
 * Date: 25/02/15
 * Time: 15:26
 */
class shopKmsuppliersPluginSupplierAutobindAction extends waViewAction
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $id = waRequest::post('id', false, 'int');
        if ($id) {
            $sm = new shopKmsuppliersPluginSupplierModel();
            $supplier = $sm->getById($id);
            if ($supplier) {
                if ($supplier['delete']) {
                    $this->view->assign('deleted', true);
                }
                $this->view->assign('supplier', $supplier);
                $feature_model = new shopFeatureModel();
                $features = $feature_model->select('*')->where("type = 'varchar'")->order('id DESC')->fetchAll();
                $this->view->assign('features', $features);
                $csvbind_model = new shopKmsuppliersPluginCsvbindModel();
                $this->view->assign('csv_bind_total', $csvbind_model->countSupplier($supplier['id']));
            } else {
                $this->view->assign('errors', 'Поставщик не найден');
            }
        } else {
            $this->view->assign('errors', 'Не передано идентификатора поставщика');
        }
    }
}
