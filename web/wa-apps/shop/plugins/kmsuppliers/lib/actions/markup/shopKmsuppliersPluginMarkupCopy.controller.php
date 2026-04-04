<?php

class shopKmsuppliersPluginMarkupCopyController extends waJsonController
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $id = waRequest::post('markup_id', 0);

        $mrule = new shopKmsuppliersPluginMarkupRuleModel();
        $mrel = new shopKmsuppliersPluginMarkupRelModel();
        $m = new shopKmsuppliersPluginMarkupModel();

        $markup_rel = $mrel->getByField('markup_id', $id, true);
        $markup_rule = $mrule->getByField('markup_id', $id);
        $markup = $m->getById($id);

        unset($markup['id']);
        unset($markup_rule['id']);

        $markup['name'] = $markup['name'] . ' копия';
        $markup['modification_datetime'] = date('Y-m-d H:i:s');
        $markup['user_id'] = wa()->getUser()->getId();

        if ($copy_id = $m->insert($markup)) {
            foreach ($markup_rel as $id => $item) {
                $markup_rel[$id]['markup_id'] = $copy_id;
            }
            $markup_rule['markup_id'] = $copy_id ;
            if ($mrule->insert($markup_rule) && $mrel->multipleInsert($markup_rel)) {
                $this->response = 'ok';
            } else {
                $m->deleteById($copy_id);
                $this->errors = 'Ошибка при копировании правила наценки.';
            }
        } else {
            $this->errors = 'Ошибка при копировании правила наценки.';
        }
    }
}
