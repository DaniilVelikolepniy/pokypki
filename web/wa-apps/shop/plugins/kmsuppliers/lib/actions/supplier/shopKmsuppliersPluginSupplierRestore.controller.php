<?php

class shopKmsuppliersPluginSupplierRestoreController extends waJsonController
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $id = waRequest::post('id', false, 'int');
        if ($id) {
            $sm = new shopKmsuppliersPluginSupplierModel();
            $deleted = $sm->updateById($id, array('delete' => 0));
            if ($deleted) {
                $this->response = $id;
            } else {
                $this->errors = array('Ошибка восстановления');
            }
        } else {
            $this->errors = array('Не передано идентификатора');
        }
    }
}
