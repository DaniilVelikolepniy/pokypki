<?php

/**
 * Class shopKmsuppliersPluginUtilsAction
 */
class shopKmsuppliersPluginUtilsAction extends waViewAction
{

    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $suppliersModel = new shopKmsuppliersPluginSupplierModel();

        $this->view->assign('suppliers', $suppliersModel->select('*')->order('`order`')->fetchAll());
    }
}
