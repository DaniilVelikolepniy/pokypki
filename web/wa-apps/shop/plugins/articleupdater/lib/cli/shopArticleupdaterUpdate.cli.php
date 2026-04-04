<?php

class shopArticleupdaterUpdateCli extends waCliController
{
    public function execute()
    {
        $params = waRequest::param();

        //waLog::dump($params);

        $limit = null;
        $process_all = false;

        foreach ($params as $key => $value) {
            if (preg_match('/^limit(\d+)$/i', $key, $m)) {
                $limit = (int)$m[1];
            } elseif (preg_match('/^all$/i', $key)) {
                $process_all = true;
            }
        }

        $asm = new waAppSettingsModel();
        $asm->set('shop.articleupdater', 'last_cron_time', time());

        if (wa()->getPlugin('articleupdater')->getSettings('auto')) {
            $batch_size = $limit ?? 1000;   // сколько product_id за раз тянуть из БД
            $chunk_size = 10;              // сколько product_id обрабатывать в контроллере
            $offset = 0;
            $skus_model = new shopProductSkusModel();
            while (true) {
                // формируем запрос
                $query = $skus_model->select("product_id");
                if (!$process_all) {
                    $query->where("sku = '' OR sku IS NULL");
                }

                $rows = $query->limit($batch_size, $offset)->fetchAll('product_id');

                if (!$rows) {
                    break; // товаров больше нет
                }

                $product_ids = array_keys($rows);

                // разбиваем на мелкие части
                foreach (array_chunk($product_ids, $chunk_size) as $ids) {
                    $ctrl = new shopArticleupdaterPluginBackendController([
                        'product_id' => $ids,
                        'update' => true
                    ]);
                    $ctrl->execute();
                    unset($ctrl);
                }

                $offset += $batch_size;
                unset($rows, $product_ids);
            }
        }
    }
}
