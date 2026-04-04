<?php

/**
 * Created by PhpStorm.
 * User: kirillmaramygin
 * Date: 26/02/15
 * Time: 18:03
 */
class shopKmsuppliersPluginBackendSidebarAction extends waViewAction
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $sm = new shopKmsuppliersPluginSupplierModel();
        $suppliers = $sm->getEnabled();
        $this->view->assign('suppliers', $suppliers);

        $si = new shopKmsuppliersPluginImportModel();
        $this->view->assign('imports', $si->getLast(5));

        $this->view->assign('markups', array());
    }
}
