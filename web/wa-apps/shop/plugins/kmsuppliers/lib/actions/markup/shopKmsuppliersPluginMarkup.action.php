<?php

class shopKmsuppliersPluginMarkupAction extends waViewAction
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $type = waRequest::request('type', 'product');

        $m = new shopKmsuppliersPluginMarkupModel();
        $mr = new shopKmsuppliersPluginMarkupRuleModel();

        $types = $m->getTypesCount();
        $this->view->assign('types', $types);
        $markups = $mr->getRulesForMarkupRule($type);
        foreach ($markups as $i => $v) {
            $markups[$i]['condition'] = json_decode($v['condition'], true);
        }
        $this->view->assign('markups', $markups);
        $this->view->assign('markup_type', $type);

        $settings = new shopKmsuppliersPluginSettings();
        $this->view->assign('brand_feature', $settings->isBrandFeatureChosen());

        $suppliers_m = new shopKmsuppliersPluginSupplierModel();
        $this->view->assign('suppliers', $suppliers_m->getAll('id'));
    }
}
