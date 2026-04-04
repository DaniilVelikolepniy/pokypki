<?php

/*
 * @author Gaponov Igor <gapon2401@gmail.com>
 */

class shopTinycompressPluginBackendCompressController extends waLongActionController
{

    protected $image_model;

    public function execute()
    {
        try {
            parent::execute();
        } catch (waException $ex) {
            if ($ex->getCode() == '302') {
                echo json_encode(array('warning' => $ex->getMessage()));
            } else {
                echo json_encode(array('error' => $ex->getMessage()));
            }
        }
    }

    protected function finish($filename)
    {
        $this->info();
        if ($this->getRequest()->post('cleanup')) {
            return true;
        }
        return false;
    }

    protected function init()
    {
        $this->data['offset'] = $this->data['compressed'] = $this->data['total_count'] = 0;
        // Проверяем соединение с API
        $settings = shopTinycompressHelper::getSettings();
        $api_status = true;

        if (!empty($settings['api_key'])) {
            $api = new shopTinycompress($settings['api_key']);
            if (!$api->validate()) {
                $api_status = false;
                $this->data['error_message'] = _wp('API connection is failed');
            }
        } else {
            $api_status = false;
        }

        if ($api_status) {
            $this->image_model = new shopProductImagesModel();
            $tiny_model = new shopTinycompressModel();
            // Если необходимо обработать все изображения
            if (waRequest::post('all')) {
                $this->data['all'] = 1;
                $this->data['total_count'] = $this->image_model->countAvailableImages();
            } else {
                // ID товаров
                if ($product_ids = waRequest::post('product_ids', array())) {
                    $this->data['product_ids'] = $product_ids;
                    $this->data['total_count'] = $this->image_model->countByField('product_id', $product_ids);
                } // ID изображений
                elseif ($image_ids = waRequest::post('image_ids', array())) {
                    $this->data['image_ids'] = $image_ids;
                    $this->data['total_count'] = count($image_ids);
                } // Хэш. Обработка каталога
                elseif ($serialized = waRequest::post('serialized')) {
                    $hash = "";
                    foreach ($serialized as $s_id => $s) {
                        if ($s['name'] == 'hash') {
                            $hash = $s['value'];
                        } else {
                            $hash .= (!$s_id ? 'id/' : ',') . $s['value'];
                        }
                    }
                    if ($hash == 'all') {
                        $this->data['all'] = 1;
                        $this->data['total_count'] = $this->image_model->countAvailableImages();
                    } else {
                        $collection = new shopProductsCollection($hash);
                        $products = $collection->getProducts("id", 0, 1000000);
                        $this->data['product_ids'] = array_keys($products);
                        $this->data['total_count'] = $this->image_model->countByField('product_id', $this->data['product_ids']);
                    }
                } else {
                    $this->data['error_message'] = _wp('Found no images');
                }
            }

            $this->data['protect'] = waRequest::post('protect');
            $this->data['logging'] = waRequest::post('logging', 1, waRequest::TYPE_INT);
            $this->data['timestamp'] = time();

            // Массив уже обработанных изображений
            $this->data['all_compress'] = $tiny_model->getCompressedImages();
        } else {
            $this->data['error_message'] = _wp('API connection is failed');
        }
    }

    protected function isDone()
    {
        return $this->data['offset'] >= $this->data['total_count'];
    }

    protected function restore()
    {
        $this->image_model = new shopProductImagesModel();
    }

    protected function step()
    {
        $limit = 1;
        $settings = shopTinycompressHelper::getSettings();
        $tiny_model = new shopTinycompressModel();
        $protect = isset($this->data['protect']) ? $this->data['protect'] : $settings['protect'];

        if (!empty($settings['api_key'])) {
            try {
                $api = new shopTinycompress($settings['api_key']);
                $this->data['results'] = array();
                $where = $this->getWhere();
                // Получаем все изображения
                $images = $this->image_model->select('*')->where($where)->order('id')->limit("{$this->data['offset']}, $limit")->fetchAll();
                foreach ($images as $i) {
                    $this->data['offset'] += 1;

                    // Обрабатываем миниатюры
                    $thumbs_path = shopImage::getThumbsPath($i);
                    if ($files = waFiles::listdir($thumbs_path)) {
                        foreach ($files as $file) {
                            // Проверяем стоит ли игнорировать уже обработанные
                            if ($protect && !empty($this->data['all_compress'][$i['product_id']][$i['id']]) && in_array($file, $this->data['all_compress'][$i['product_id']][$i['id']])) {
                                continue;
                            }
                            if ($this->compress($thumbs_path . $file, $api)) {
                                $this->data['compressed'] += 1;
                                // Ставим метку, что файл обработан
                                $this->data['all_compress'][$i['product_id']][$i['id']][] = $file;
                                $tiny_model->insert(array("image_id" => $i['id'], "product_id" => $i['product_id'], "filename" => $file), 2);
                            }
                        }
                    }
                }
            } catch (waException $e) {
                $this->data['error_message'] = $e->getMessage();
            }
        }

        sleep(1);
    }

    private function compress($image_path, $api)
    {
        $filename = htmlentities(basename($image_path));
        $status = true;
        try {
            $original_size = filesize($image_path);
            $compressed_size = $api->compressFile($image_path);
            $data = array(
                'name' => $filename,
                'before' => waLocale::format($original_size / 1000),
                'after' => waLocale::format($compressed_size / 1000),
                'profit' => (1 - $compressed_size / $original_size) * 100
            );
        } catch (Exception $e) {
            $data = array(
                'name' => $filename,
                'error' => 1
            );
            shopTinycompress::log($e->getMessage() . "; file: " . $image_path);
            $status = false;
        }
        $this->data['results'][] = $data;
        // Записываем в лог весь прогресс
        if ($this->data['logging']) {
            shopTinycompress::log(implode(" ; ", $data) . " ; file: " . $image_path, 'log');
        }
        return $status;
    }

    protected function info()
    {
        $interval = 0;
        if (!empty($this->data['timestamp'])) {
            $interval = time() - $this->data['timestamp'];
        }
        $response = array(
            'time' => sprintf('%d:%02d:%02d', floor($interval / 3600), floor($interval / 60) % 60, $interval % 60),
            'processId' => $this->processId,
            'progress' => 0.0,
            'ready' => $this->isDone(),
            'offset' => $this->data['offset'],
            'compressed' => $this->data['compressed'],
            'total_count' => $this->data['total_count'],
            'error_message' => isset($this->data['error_message']) ? $this->data['error_message'] : "",
            'results' => $this->results(),
        );
        $response['progress'] = ($this->data['total_count'] ? ($this->data['offset'] / $this->data['total_count']) : 0) * 100;
        $response['progress'] = sprintf('%0.3f%%', $response['progress']);

        if ($this->getRequest()->post('cleanup')) {
            $response['report'] = $this->report();
        }

        echo json_encode($response);
    }

    protected function results()
    {
        $results = "";
        if (!empty($this->data['results'])) {
            foreach ($this->data['results'] as $r) {
                if (!isset($r['error'])) {
                    $results .= <<<HTML
                            <tr class="offset-{$this->data['offset']}">
                                <td>{$r['name']}</td>
                                <td>{$r['before']}</td>
                                <td class="bold" style="color: green;">{$r['after']}</td>
                                <td>{$r['profit']}</td>
                            </tr>
HTML;
                } else {
                    $results .= <<<HTML
                            <tr class="critical offset-{$this->data['offset']}">
                                <td>{$r['name']}</td>
                                <td>0</td>
                                <td>0</td>
                                <td>0</td>
                            </tr>
HTML;
                }
            }
        }
        return $results;
    }

    protected function report()
    {
        $report = '<br><br><div class="successmsg">' . sprintf(_wp('Number of compressed images: %s'), '<span class="tinycompress-digit">' . $this->data['compressed'] . '</span>') . '</div>';
        $report .= '<br><br><a href="javascript:void(0)" class="close">' . _wp('Close') . '</a>';
        return $report;
    }

    private function getWhere()
    {
        $where = 1;
        if (!empty($this->data['product_ids'])) {
            $where = "product_id IN ('" . implode("','", $this->data['product_ids']) . "')";
        } else if (!empty($this->data['image_ids'])) {
            $where = "id IN ('" . implode("','", $this->data['image_ids']) . "')";
        }
        return $where;
    }

}
