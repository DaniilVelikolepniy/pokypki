<?php

class shopKmsuppliersPluginSupplierListAction extends waViewAction
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        // Parameters for the list
        $start = waRequest::request('start', 0, 'int');
        $limit = waRequest::request('records', 10, 'int');
        $total_rows = true;

        $ss = new shopKmsuppliersPluginSupplierModel();
        $all = $ss->getAllSuppliers($start, $limit, $total_rows);

        $this->view->assign('suppliers', $all);

        shopKmsuppliersPluginHelper::assignPagination($this->view, $start, $limit, $total_rows);
    }
}
