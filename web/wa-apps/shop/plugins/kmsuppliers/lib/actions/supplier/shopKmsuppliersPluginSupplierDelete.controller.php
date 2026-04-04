<?php
/**
 * Created by PhpStorm.
 * User: kirillmaramygin
 * Date: 26/02/15
 * Time: 16:40
 */

class shopKmsuppliersPluginSupplierDeleteController extends waJsonController
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $id = waRequest::post('id', false, 'int');
        if ($id) {
            // todo: should I really delete from db including skus and all import entries???
            $sm = new shopKmsuppliersPluginSupplierModel();
            $deleted = $sm->updateById($id, array('delete' => 1, 'enable' => 0));
            if ($deleted) {
                $this->response = $id;
            } else {
                $this->errors = array('Ошибка удаления');
            }
        } else {
            $this->errors = array('Не передано идентификатора');
        }
    }
}
