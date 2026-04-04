<?php
/**
 * Created by PhpStorm.
 * User: kirillmaramygin
 * Date: 26/02/15
 * Time: 16:40
 */

class shopKmsuppliersPluginSupplierSortController extends waJsonController
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $order = waRequest::post('data', array(), waRequest::TYPE_ARRAY);
        if ($order) {
            // todo: should I really delete from db including skus and all import entries???
            $sm = new shopKmsuppliersPluginSupplierModel();
            foreach ($order as $item) {
                $sm->updateById($item['id'], array('order' => $item['order']));
            }
        } else {
            $this->errors = array('Не передано параметров');
        }
    }
}
