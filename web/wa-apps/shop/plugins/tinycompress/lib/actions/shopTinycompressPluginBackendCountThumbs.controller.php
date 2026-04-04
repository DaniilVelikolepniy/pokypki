<?php

/*
 * @author Gaponov Igor <gapon2401@gmail.com>
 */

class shopTinycompressPluginBackendCountThumbsController extends waLongActionController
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
        $this->image_model = new shopProductImagesModel();
        $this->data['offset'] = 0;
        $this->data['thumbs_count'] = 0;
        $this->data['timestamp'] = time();

        if (waRequest::post("protect") !== null) {
            $this->data['protect'] = waRequest::post("protect");
        }
        // Если необходимо обработать все изображения
        if (waRequest::post('all')) {
            $this->data['all'] = 1;
            $this->data['original_total_count'] = $this->image_model->countAvailableImages();
        } else {
            // ID товаров
            if ($product_ids = waRequest::post('product_ids', array())) {
                $this->data['product_ids'] = $product_ids;
                $this->data['original_total_count'] = $this->image_model->countByField('product_id', $product_ids);
            }
            // ID изображений
            elseif ($image_ids = waRequest::post('image_ids', array())) {
                $this->data['image_ids'] = $image_ids;
                $this->data['original_total_count'] = count($image_ids);
            }
            // Хэш. Обработка каталога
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
                    $this->data['original_total_count'] = $this->image_model->countAvailableImages();
                } else {
                    $collection = new shopProductsCollection($hash);
                    $products = $collection->getProducts("id", 0, 1000000);
                    $this->data['product_ids'] = array_keys($products);
                    $this->data['original_total_count'] = $this->image_model->countByField('product_id', $this->data['product_ids']);
                }
            } else {
                echo json_encode(array('error' => _wp('Found no images')));
                exit;
            }
        }
        $tiny_model = new shopTinycompressModel();
        // Массив уже обработанных изображений
        $this->data['all_compress'] = $tiny_model->getCompressedImages();
    }

    protected function isDone()
    {
        return $this->data['offset'] >= $this->data['original_total_count'];
    }

    protected function restore()
    {
        $this->image_model = new shopProductImagesModel();
    }

    protected function step()
    {
        $limit = 10;
        $settings = shopTinycompressHelper::getSettings();

        $protect = isset($this->data['protect']) ? $this->data['protect'] : $settings['protect'];
        $where = $this->getWhere();
        $images = $this->image_model->select('*')->where($where)->order('id')->limit("{$this->data['offset']}, $limit")->fetchAll();
        foreach ($images as $i) {
            $this->data['offset'] += 1;
            try {
                $thumbs_path = shopImage::getThumbsPath($i);
                if ($files = waFiles::listdir($thumbs_path)) {
                    foreach ($files as $file) {
                        // Проверяем стоит ли игнорировать уже обработанные
                        if ($protect && !empty($this->data['all_compress'][$i['product_id']][$i['id']]) && in_array($file, $this->data['all_compress'][$i['product_id']][$i['id']])) {
                            continue;
                        }
                        $this->data['thumbs_count'] += 1;
                    }
                }
            } catch (Exception $e) {
                shopTinycompress::log($e->getMessage());
            }
        }
        sleep(1);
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
            'thumbs_count' => $this->data['thumbs_count'],
            'original_total_count' => $this->data['original_total_count'],
        );
        $response['progress'] = !empty($this->data['original_total_count']) ? ($this->data['offset'] / $this->data['original_total_count']) * 100 : 0;
        $response['progress'] = sprintf('%0.3f%%', $response['progress']);

        if ($this->getRequest()->post('cleanup')) {
            $response['report'] = $this->report();
        }

        echo json_encode($response);
    }

    protected function report()
    {
        $report = '<br><br><div class="successmsg">' . ($this->data['thumbs_count'] ? _wp('Now you can start image compressing!') : _wp("Nothing to compress!")) . '</div>';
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
