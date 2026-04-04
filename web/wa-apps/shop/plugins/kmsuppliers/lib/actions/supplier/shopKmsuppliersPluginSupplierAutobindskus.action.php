<?php

class shopKmsuppliersPluginSupplierAutobindskusAction extends waViewAction
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $id = waRequest::post('id', false, 'int');
        $rule = waRequest::post('autobindrule', false);

        if (!$rule) {
            $this->view->assign('errors', 'Не задано правило');

            return;
        }

        if (!$id) {
            $this->view->assign('errors', 'Не передано идентификатора поставщика');

            return;
        }

        $sm = new shopKmsuppliersPluginSupplierModel();
        $supplier = $sm->getById($id);
        if (!$supplier) {
            $this->view->assign('errors', 'Поставщик не найден');

            return;
        }

        $file = waRequest::file('csvfile_file');
        if ($rule === 'csvfile') {
            if (!$file->count() || $file->error_code !== UPLOAD_ERR_OK || $file->size === 0) {
                $this->view->assign('errors', 'Не загружен файл связывания');

                return;
            }

            $error = $this->handleCsvFile($file, $supplier);
            if ($error) {
                $this->view->assign('errors', $error);

                return;
            }
        }

        $this->view->assign('supplier', $supplier);

        $params = waRequest::post('autobindrule_params', []);

        $autobind = new shopKmsuppliersPluginAutobind($supplier, $params);

        $articles = $autobind->getAutobind($rule);

        $this->view->assign('articles', $articles);
        $this->view->assign('skus', shopKmsuppliersPluginSkuModel::UNRELATED);
        $this->view->assign('errors', $autobind->getError());
    }

    private function handleCsvFile(waRequestFileIterator $file, array $splr): ?string
    {
        $sm = new shopKmsuppliersPluginSupplierModel();
        $splr = $sm->extendSuppliers($splr);

        @set_time_limit(0); // мало ли

        try {
            // special path just for upload prices before bind
//                $original_name = $file->name;
//                $name = $path . $original_name;
            $file->moveTo(waSystem::getInstance()->getTempPath() . '/' . $file->name);

            $csv = new waCSV(
                true,
                ',',
                ['article', 'shop_id'],
                $file->name
            );
            $csvm = new shopKmsuppliersPluginCsvbindModel();
            $csvm->clear($splr['id']);
            $total = 0;
            do {
                $data = $csv->import();
                if ($data) {
                    foreach ($data as &$datum) {
                        $datum = ['supplier_id' => $splr['id']] + $datum;
                        $total++;
                    }
                    $csvm->multipleInsert($data);
                    unset($datum);
                }
            } while ($data);
        } catch (Exception $e) {
            return $e->getMessage();
        }

        return null;
    }
}
