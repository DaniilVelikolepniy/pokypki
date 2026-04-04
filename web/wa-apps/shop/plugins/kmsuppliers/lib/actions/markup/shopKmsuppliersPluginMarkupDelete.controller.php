<?php

class shopKmsuppliersPluginMarkupDeleteController extends waJsonController
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $id = waRequest::post('markup_id', 0);

        $mr = new shopKmsuppliersPluginMarkupRuleModel();
        $mrel = new shopKmsuppliersPluginMarkupRelModel();
        $m = new shopKmsuppliersPluginMarkupModel();

        $mrel->deleteByField('markup_id', $id);
        $mr->deleteByField('markup_id', $id);
        $m->deleteById($id);
    }
}
