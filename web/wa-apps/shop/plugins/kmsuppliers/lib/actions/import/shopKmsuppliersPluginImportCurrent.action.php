<?php

/**
 * Class shopKmsuppliersPluginImportCurrentAction
 */
class shopKmsuppliersPluginImportCurrentAction extends waViewAction
{
    /**
     * @throws waException
     * @throws waRightsException
     */
    public function execute()
    {
        if (!shopKmsuppliersPlugin::getInstance()->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        // Parameters for the list
        $search = urldecode(waRequest::request('search'));
        $start = waRequest::request('start', 0, 'int');
        $limit = waRequest::request('records', 50, 'int');
        $total_rows = true;

        $sic = new shopKmsuppliersPluginImportCurrentModel();

        $sm = new shopKmsuppliersPluginSupplierModel();

        if (waRequest::method() == 'post') {
            $sic->truncate();
        }

        $skus = $sic->getAllData($start, $limit, $search, $total_rows);
        $this->view->assign(
            [
                'articles'          => $skus,
                'search_url_append' => $search ? $search : '',
                'search'            => $search,
            ]
        );

        shopKmsuppliersPluginHelper::assignPagination($this->view, $start, $limit, $total_rows);

        $this->view->assign(
            'supplier_stats',
            [
                'last_update' => shopKmsuppliersPlugin::getInstance()->getSettings('last_update_current_import_table'),
                'stats'       => $sic->getCountBySupplier(),
                'suppliers'   => $sm->getSuppliersInCurrentImport(),
            ]
        );
    }
}
