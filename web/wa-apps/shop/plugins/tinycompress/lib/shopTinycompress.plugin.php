<?php

/*
 * @author Gaponov Igor <gapon2401@gmail.com>
 */

class shopTinycompressPlugin extends shopPlugin
{

    public function backendProducts()
    {
        $output = array('sidebar_section' => '', 'sidebar_top_li' => '', 'toolbar_export_li' => '', 'toolbar_organize_li' => '', 'toolbar_section' => '', 'title_suffix' => '', 'viewmode_li' => '');
        $output['toolbar_organize_li'] .= '
            <li data-action="tinycompressCompress">
                <a href="javascript:void(0)" onclick="$.tinycompress.catalogCompressAction();"><i class="icon16 clamp" style="background-image: url(' . $this->getPluginStaticUrl() . 'img/tinycompress.png)"></i>' . _wp('Optimize thumbnails') . '</a>
            </li>';
        $model = new shopTinycompressModel();
        // Массив обработанных товаров 
        $all_compress = $model->getCompressedImages();
        $output['sidebar_section'] .= '<script type="text/javascript">
                    $(function() {
                        $.wa.locale = $.extend(true, $.wa.locale, {
                            "Number of product images": "' . _wp("Number of product images") . '",
                            "Skip scanning": "' . _wp("Skip scanning") . '",
                            "Server error": "' . _wp("Server error") . '",
                            "Re-optimize": "' . _wp("Re-optimize") . '",
                            "Optimize": "' . _wp("Optimize") . '",
                            "Disable optimization mode": "' . _wp("Disable optimization mode") . '",
                            "Enable optimization mode": "' . _wp("Enable optimization mode") . '",
                            "Image has been optimized. Do you really want to optimize it one more time?": "' . _wp("Image has been optimized. Do you really want to optimize it one more time?") . '",
                            "Select at least one image": "' . _wp("Select at least one image") . '",
                            "Number of image thumbs (need to compress)": "' . _wp("Number of image thumbs (need to compress)") . '"
                        });
                    });
                </script>';
        $output['toolbar_section'] .= '<script src="' . $this->getPluginStaticUrl() . 'js/tinycompress.js"></script>';
        if ($all_compress) {
            $output['toolbar_section'] .= '<script type="text/javascript">
                        $(function() {
                            $("#product-list").bind("append_product_list", function(e, products) {
                                var ids = ' . json_encode(array_keys($all_compress)) . ';
                                var thumbs = $(this).hasClass("thumbs");
                                $.each(ids, function(i, v) {
                                    if (thumbs) {
                                        var name = $("#product-list li[data-product-id = \'"+ids[i]+"\'] label");
                                    } else {
                                        var name = $("#product-list tr[data-product-id = \'"+ids[i]+"\'] .s-product-name a > div");
                                    }
                                    if (name.length && !name.hasClass("has-compressed")) { 
                                        name.prepend("<i title=\"' . _wp('Has compressed images') . '\" class=\"icon16\" style=\"vertical-align: middle; background-image: url(' . $this->getPluginStaticUrl() . '/img/tinycompress.png)\"></i>").addClass("has-compressed");
                                    }
                                });
                            });
                        });
                   </script>';
        }

        return $output;
    }

    public function backendProductEdit($product)
    {
        $output = array();
        $output['images'] = '<link rel="stylesheet" href="' . $this->getPluginStaticUrl() . 'css/tinycompress.css" /><script src="' . $this->getPluginStaticUrl() . 'js/tinycompress.js"></script>';
        $sidebar_block = '<div class=\"block\" id=\"s-tinycompress-optimize-block\">'
                . '<h6 class=\"heading\"><span class=\"count indicator\"></span>' . _wp("Optimization") . '</h6>'
                . '<ul class=\"menu-v with-icons\">'
                . '<li>'
                . '<a href=\"javascript:void(0)\" class=\"disabled\" id=\"s-enable-tinycompress-mode\"><i class=\"icon16\" style=\"background-image: url(' . $this->getPluginStaticUrl() . 'img/tinycompress.png)\"></i><span>' . _wp("Enable optimization mode") . '</span></a>'
                . '</li>'
                . '<li class=\"optimise-mode\" style=\"display: none;\">'
                . '<a href=\"javascript:void(0)\" id=\"s-tinycompress-optimize-images\"><i class=\"icon16\" style=\"background-image: url(' . $this->getPluginStaticUrl() . 'img/clamp.png)\"></i>' . _wp("Optimize images") . '</a>'
                . '</li>'
                . '</ul>'
                . ' </div>';
        $tiny_model = new shopTinycompressModel();
        $images = $tiny_model->getCompressedImages();
        $output['images'] .= '<script type="text/javascript">$(function() { $("#s-product-images-toolbar").prepend("' . $sidebar_block . '"); $.tinycompress.product_images.init(); $.tinycompress.product_images.images = ' . json_encode($images) . '; });</script>';

        return $output;
    }

    public function imageThumb($image)
    {
        // Если с изображением что-либо выполняют: обрезка, изменение ориентации и тд.
        // Когда создается новая миниатюра, параметра action не существует.
        if (waRequest::request('action')) {
            // Определеям ID изображения
            $filename = basename($image->file);
            if (strpos($filename, ".") !== false) {
                list($image_id, $nail) = explode(".", $filename);

                $tiny_model = new shopTinycompressModel();
                // Проверяем было ли это изображение оптимизировано. Если да, то удаляем эту информацию, чтобы пользователь мог вновь оптимизировать изображения
                if ($tiny_model->countByField('image_id', $image_id)) {
                    $tiny_model->deleteByField('image_id', $image_id);
                }
            }
        }
    }

    public function imageSave($image_path)
    {
        $settings = shopTinycompressHelper::getSettings();
        // Если необходимо оптимизировать новые изображения
        // Создаем миниатюры только для фронтенда, чтобы уменьшить число обращений к сервису
        if ($settings['auto'] && wa()->getEnv() == 'frontend') {
            try {
                $api = new shopTinycompress($settings['api_key']);
                $original_size = filesize($image_path);
                $compressed_size = $api->compressFile($image_path);
                $data = array(
                    'name' => basename($image_path),
                    'before' => waLocale::format($original_size / 1000),
                    'after' => waLocale::format($compressed_size / 1000),
                    'profit' => (1 - $compressed_size / $original_size) * 100
                );
                // Записываем в лог весь прогресс
                if ($settings['logging']) {
                    shopTinycompress::log(implode(" ; ", $data) . " ; file: " . $image_path, 'log');
                }
            } catch (Exception $e) {
                shopTinycompress::log($e->getMessage() . "; file: " . $image_path);
            }
        }
    }

    public function productDelete($ids)
    {
        $tiny_model = new shopTinycompressModel();
        $tiny_model->deleteByField('product_id', $ids);
    }

    public function productSave($params)
    {
        // Выполняем чистку таблицы от несуществующих изображений
        if (!empty($params['data']['id'])) {
            $id = $params['data']['id'];
            $tiny_model = new shopTinycompressModel();
            $image_ids = $tiny_model->select("image_id")->where("product_id = i:id", array("id" => $id))->fetchAll(null, true);
            if ($image_ids) {
                $image_model = new shopProductImagesModel();
                $product_image_ids = $image_model->select("id")->where("product_id = i:id", array("id" => $id))->fetchAll(null, true);
                $delete = array_diff($image_ids, $product_image_ids);
                if ($delete) {
                    $tiny_model->deleteByField("image_id", $delete);
                }
            }
        }
    }

}
