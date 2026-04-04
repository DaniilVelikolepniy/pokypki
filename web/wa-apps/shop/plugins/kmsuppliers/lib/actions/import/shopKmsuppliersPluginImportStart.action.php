<?php

/**
 * Class shopKmsuppliersPluginImportStartAction
 */
class shopKmsuppliersPluginImportStartAction extends waViewAction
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

        $sm = new shopKmsuppliersPluginSupplierModel();
        $icm = new shopKmsuppliersPluginImportCurrentModel();

        if (!empty(waRequest::post('use_current_import_table'))) {
            $suppliers = $sm->getSuppliersInCurrentImport();
            $stat = $icm->getCountBySupplier();

            foreach ($suppliers as $i => $supplier) {
                $suppliers[$i]['uploaded_filename'] = $supplier['filename'];
                $suppliers[$i]['filesize'] = 0;
                $suppliers[$i]['articles'] = $stat[$supplier['id']]['article_count'];
            }

            $result = $suppliers;
        } else {
            // reset temp table with current prices data
            if (!waRequest::post('skip_truncate_current_import_table', false)) {
                $icm->resetCurrentImport();
            }

            $supplier_ids = waRequest::post('supplier_ids');
            $suppliers = $sm->getEnabled();

            $finder = new shopKmsuppliersPluginPriceFinderService();
            foreach ($suppliers as $id => $item) {
                if (!in_array($item['id'], $supplier_ids)) {
                    continue;
                }
//            $suppliers[$id] = unserialize($item['settings']);
                if (!$finder->init($item)->get()) {
                    shopKmsuppliersPluginHelper::log($finder->getError());
                }
            }

            $result = $finder->getGood();
        }

//        usort($result, array($this, 'sortByFilesize'));

        wa()->event('kmsuppliers.import_start', $result);

        $this->view->assign('suppliers', $result);
    }

    private function sortByFilesize($a, $b)
    {
        return $b['filesize'] - $a['filesize'];
    }
}
