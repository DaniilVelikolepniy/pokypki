<?php

class shopKmsuppliersPluginSkuAutocompleteController extends waController
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $data = array();
        $q = waRequest::get('term', '', waRequest::TYPE_STRING_TRIM);
        $psku_id = waRequest::get('id', 0, waRequest::TYPE_INT);
        if ($q) {
            $sm = new shopKmsuppliersPluginSkuModel();
            $all_skus = $sm->getAutocompleteSkus($q, $psku_id);
            $term_safe = htmlspecialchars($q);
            foreach ($all_skus as $ssku_id => $ssku) {
                $article = $this->prepare($ssku['sku_article'], $term_safe);
                $description = $this->prepare($ssku['sku_description'], $term_safe);
                $data[$ssku_id] = array(
                    'id' => $ssku_id,
                    'value' => $ssku_id,
                    'label' => implode(' ', array_filter(array($article, ' / ', $ssku['supplier_name'], ' / ', $description))),
                );
            }
        }
        echo json_encode(array_values($data));
    }

    protected function prepare($str, $term_safe)
    {
        return preg_replace('~('.preg_quote($term_safe, '~').')~ui', '<span class="bold highlighted">\1</span>', htmlspecialchars($str));
    }
}
