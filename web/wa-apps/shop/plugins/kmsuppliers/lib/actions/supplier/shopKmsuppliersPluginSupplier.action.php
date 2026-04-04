<?php

class shopKmsuppliersPluginSupplierAction extends waViewAction
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $id = waRequest::request('id', false, 'int');
        if ($id) {
            $sm = new shopKmsuppliersPluginSupplierModel();
            $supplier = $sm->getById($id);
            if ($supplier) {
                if ($supplier['delete']) {
                    $this->view->assign('deleted', true);
                }
                $supplier['settings'] = unserialize($supplier['settings'], ['allowed_classes' => false]);
                $this->view->assign('supplier', $supplier);

                $skus_type = waRequest::request('skus', 'unrelated');
                // Parameters for the list
                $search = waRequest::request('search');
                $start = waRequest::request('start', 0, 'int');
                $limit = waRequest::request('records', 50, 'int');

                $total_rows = true;
                $ss = new shopKmsuppliersPluginSkuModel();
                $articles = $ss->getSuppliersSkus($id, $skus_type, $start, $limit, $search, $total_rows);

                shopKmsuppliersPluginHelper::assignPagination($this->view, $start, $limit, $total_rows);

                // todo: количество связанных, исключенных, новых артикулов
                $this->view->assign('search_url_append', $search ? $search : '');
                $this->view->assign('search', $search);
                $this->view->assign('articles', $articles);
                $this->view->assign('skus', $skus_type);
            } else {
                $this->view->assign('errors', 'Поставщик не найден');
            }
        }
    }
}
