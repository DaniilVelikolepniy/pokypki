<?php

class shopKmsuppliersPluginSupplierExportController extends waController
{
    public function execute()
    {
        $skus_type = waRequest::get('type');
        $id = waRequest::request('id', false, 'int');

        $ss = new shopKmsuppliersPluginSkuModel();
        $articles = $ss->getSuppliersSkus($id, $skus_type, 0, false);
        $result = array(
            array('Поставщик', 'Артикул', 'Описание', 'Артикул магазина'),
        );
        foreach ($articles as $article) {
            $sku_name = $article['product_id'] ? ($article['product_name'] . ' ' . ($article['product_sku_name'] ? $article['product_sku_name'] . '/' . $article['product_sku_sku'] : $article['product_sku_sku'])) : '';
            $result[] = array(
                $article['supplier_name'],
                $article['article'],
                $article['description'],
                $sku_name,
            );
        }

        $path = wa()->getTempPath('kmsuppliers/');
        $filename = "kmsuppliers-export-{$skus_type}-" . waDateTime::format('fulldatetime') . ".csv";

        $fp = fopen($path . $filename, 'wb');
        foreach ($result as $r) {
            fputcsv($fp, $r);
        }
        fclose($fp);

        try {
            waFiles::readFile($path . $filename, $filename);
        } catch (waException $ex) {
            waLog::log('kmsuppliers export file error: ' . $ex->getMessage());
        }
    }
}
