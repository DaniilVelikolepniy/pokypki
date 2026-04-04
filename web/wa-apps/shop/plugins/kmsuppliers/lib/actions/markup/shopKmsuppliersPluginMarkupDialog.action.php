<?php

class shopKmsuppliersPluginMarkupDialogAction extends waViewAction
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $type = waRequest::request('type', '');
        $markup_id = waRequest::request('markup_id', false);

        $markup_type_str = "";

        switch ($type) {
            case shopKmsuppliersPluginMarkupModel::SKU:
                break;
            case shopKmsuppliersPluginMarkupModel::CATEGORY:
                $this->view->assign('list', $this->getCategories());

                break;
            case shopKmsuppliersPluginMarkupModel::SET:
                $this->view->assign('list', $this->getSets());

                break;
            case shopKmsuppliersPluginMarkupModel::TYPE:
                $this->view->assign('list', $this->getTypes());

                break;
            case shopKmsuppliersPluginMarkupModel::BRAND:
                $this->view->assign('list', $this->getBrands());

                break;
            case shopKmsuppliersPluginMarkupModel::ALL:
                $this->view->assign('list', false);

                break;
        }

        $suppliers_m = new shopKmsuppliersPluginSupplierModel();
        $currency_model = new shopCurrencyModel();
        $primaryCurrency = $currency_model->getPrimaryCurrency();

        $this->view->assign('markup_type_str', $markup_type_str);
        $this->view->assign('type', $type);
        $this->view->assign('condition_param', shopKmsuppliersPluginHelper::getMarkupConditionParams());
        $this->view->assign('condition_operation', shopKmsuppliersPluginHelper::getMarkupConditionOperations());
        $this->view->assign('condition_suppliers', $suppliers_m->getByField(['delete' => 0, 'enable' => 1], true));

        $this->view->assign(
            [
                'primary_currency' => $primaryCurrency,
                'currencies'       => $currency_model->getCurrencies(),
            ]
        );

        if ($markup_id) {
            $m = new shopKmsuppliersPluginMarkupModel();

            $markup_info = $m->getMarkupInfo($markup_id);
            if ($markup_info) {
                $rule = $markup_info[0]['fix_price'] > 0 ? 'fix_price' : ($markup_info[0]['percent_markup'] > 0 ? 'percent_markup' : ($markup_info[0]['fix_markup'] > 0 ? 'fix_markup' : 0));
                $markup = [
                    'id'          => $markup_info[0]['id'],
                    'name'        => $markup_info[0]['name'],
                    'rule_id'     => $markup_info[0]['rule_id'],
                    'condition'   => json_decode($markup_info[0]['condition'], true),
                    'rule'        => $rule,
                    'value'       => $rule ? $markup_info[0][$rule] : 0,
                    'min'         => $markup_info[0]['min_markup'],
                    'max'         => $markup_info[0]['max_markup'],
                    'round'       => $markup_info[0]['round'],
                    'round_to'    => $markup_info[0]['round_to'],
                    'allow_lower' => $markup_info[0]['allow_lower'],
                    'currency'    => $markup_info[0]['currency']
                ];

                switch ($type) {
                    case shopKmsuppliersPluginMarkupModel::SKU:
                        $sku = new shopProductSkusModel();
                        if ($_product = $sku->getById($markup_info[0]['rel_id'])) {
                            $product_id = $_product['product_id'];
                            $product = new shopProduct($product_id);
                            $this->view->assign('list', $product->skus);
                            $this->view->assign('product', $product);
                        }
                        break;
                }

                $markup_list = [];
                foreach ($markup_info as $mrkp) {
                    $markup_list[] = $mrkp['rel_id'];
                }
                $this->view->assign('markup_list', $markup_list);
                $this->view->assign('markup', $markup);
            } else {
                return;
            }
        }
    }

    private function getSets()
    {
        $m = new shopSetModel();

        // only static
        return $m->getByField('type', 0, true);
    }

    private function getCategories()
    {
        $m = new shopCategoryModel();

        return $m->getAll();
    }

    private function getTypes()
    {
        $m = new shopTypeModel();

        return $m->getTypes();
    }

    private function getBrands()
    {
        $settings = new shopKmsuppliersPluginSettings();
        $feature_id = $settings->isBrandFeatureChosen();
        if (!$feature_id) {
            return false;
        }
        $m = new shopFeatureModel();

        $brand_feature = $m->getById($feature_id);
        $product_brands = $m->getFeatureValues($brand_feature);

        foreach ($product_brands as $id => $brand) {
            $product_brands[$id] = ['id' => $id, 'name' => $brand];
        }

        return $product_brands;
    }
}
