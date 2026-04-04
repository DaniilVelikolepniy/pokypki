<?php

class shopYmleasyimportYmlTransport extends shopYmleasyimportTransport
{
    private $importsettings;
    private $statistics = array('cat_total' => 0, 'cat_upd' => 0, 'prod_total' => 0, 'prod_upd' => 0, 'img_total' => 0, 'img_upd' => 0, 'starttime' => 0);

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    // обработка ошибок
    function log_error($errno, $errmsg, $filename, $linenum) { shopYmleasyimportLog::log_error(waRequest::post('id', 0), $errno, $errmsg, $filename, $linenum); }
    function log_info($text, $caption='') { shopYmleasyimportLog::log_info(waRequest::post('id', 0), $text, $caption); }
    function log_debug($text, $caption='debug') { if ($this->importsettings['debug'] == 1) { shopYmleasyimportLog::log_info(waRequest::post('id', 0), $text, $caption); } }
    function log_error_exception(Exception $e) { return shopYmleasyimportLog::log_error_exception($this->importsettings['id'], $e); }
    
    private $reader;
    private $path = array();
    private $product_features = array(); // для обработки характеристик
    private $product_sku_param = array(); // для обновления артикулов
    
    private static $node_map = array(
        "yml_catalog/shop/categories" => self::STAGE_CATEGORY,
        "yml_catalog/shop/offers"     => self::STAGE_PRODUCT,
    );
    private static $node_name_map = array(
        self::STAGE_CATEGORY => array(
            'category',
            'next'
        ),
        self::STAGE_PRODUCT => array(
            'offer',
            'next'
        ),
    );

    public function init($importsettings)
    {
        $this->product_features = array();
        $this->product_sku_param = array();
        
        $this->importsettings = $importsettings;
        $this->statistics['starttime'] = microtime(true);
        $this->__UpdateProgressInfo(0, 1, false);
        
        $errors = array(); $result = true;
        $this->validate($result, $errors);
    }

	private function getReportString() {
	    
	    $result = '';
	    $result .= 'категорий - '.$this->statistics['cat_total'];
	    $result .= ' (добавлено - '.($this->statistics['cat_total'] - $this->statistics['cat_upd']);
	    $result .= ', обновлено - '.$this->statistics['cat_upd'].') ';
	    
	    $result .= 'товаров - '.$this->statistics['prod_total'];
	    $result .= ' (добавлено - '.($this->statistics['prod_total'] - $this->statistics['prod_upd']);
	    $result .= ', обновлено - '.$this->statistics['prod_upd'].') ';
	    
	    $result .= 'изображений - '.$this->statistics['img_total'];
	    $result .= ' (добавлено - '.($this->statistics['img_total'] - $this->statistics['img_upd']);
	    $result .= ', обновлено - '.$this->statistics['img_upd'].') ';
	    
	    if ($this->statistics['starttime'] != 0) {
	        $interval = round(microtime(true) - $this->statistics['starttime'], 3); 
	        $result .= 'время выполнения - '.sprintf('%d:%02d:%02d', floor($interval / 3600), floor($interval / 60) % 60, $interval % 60).' сек';
	    } 
	        
        $result .= ' (процесс - '.getmypid().')';
	        
	    return $result;
	}   
	
	public function __UpdateProgressInfo($current, $count, $is_finish) {
	    
	    if ( $current == $count) {
	        $is_finish = true;
	       // $this->log_info('$is_finish=true, cnt='.$count.', current='.$current);
	    }
	    
	    $model = new shopYmleasyimportYmlModel;
	    $yml = $model->getById( $this->importsettings['id'] );

	    $fields = array();
	    $fields['last_update'] = date("Y-m-d H:i:s");
	    $fields['statistics'] = serialize($this->statistics);

	    if ($count > 0) {
	        $persent = round($current / $count * 100, 2); if ($persent > 100) $persent = 100;
	        $fields['progress'] = $persent;
	    }    
	    
	    if ($is_finish) {

	        if ($yml['ready'] != 2) {
                $fields['report'] = 'Импорт успешно завершен! '.$this->getReportString();
	        }  
	        $fields['ready'] = ($yml['ready'] == 2) ? 2: 1;
	        $fields['offset'] = -1;

	    } else {
	        if (isset($fields['progress'])) { $progress_persent = $fields['progress']; } else { $progress_persent = 0; }
	        $fields['report'] = 'Выполняется импорт ('.$progress_persent.'%) '.$this->getReportString();
	    }     

        $model = new shopYmleasyimportYmlModel;
        $model->updateById( $this->importsettings['id'] , $fields);	 

	}		


    private function stepCategory(&$current_stage, &$count, &$processed)
    {
        ///////////////////////////////////////////////////////
        // РЕЖИМ ОБНОВЛЕНИЯ - КАТЕГОРИИ НЕ ТРОГАЕМ
        if ($this->importsettings['s6'] == 1) return true;
        ///////////////////////////////////////////////////////
        
        
        if (!isset($this->map[self::STAGE_CATEGORY])) {
            $this->map[self::STAGE_CATEGORY] = array();
        }
        $map = $this->map[self::STAGE_CATEGORY];
        $node = $this->element();
        
        $id = self::attribute($node, 'id');
        $category = array('name' => (string)$node,);
        $category['url'] = shopHelper::transliterate($category['name']);
        $parent_id = self::attribute($node, 'parentId');
        
        $category['ymleasyimport_id'] = md5($parent_id.$id.$category['url']);
        $category['include_sub_categories'] = 1; // Включить товары из подкатегорий

        if (($parent_id !== '') && isset($map[$parent_id])) {
            $parent_id = $map[$parent_id];
        } else {
            $parent_id = null;
        }
        if ( ($parent_id == null) && ($this->importsettings['category_id'] != 0) )
            $parent_id = $this->importsettings['category_id'];
            
        $this->statistics['cat_total']++;
        
        $model = new shopCategoryModel();
        $check_cat = $model->GetByField('ymleasyimport_id', $category['ymleasyimport_id'] );
        if (!$check_cat) {
           $this->map[self::STAGE_CATEGORY][$id] = $model->add($category, $parent_id);
        }   
        else {
           $this->statistics['cat_upd']++;
           $this->map[self::STAGE_CATEGORY][$id] = $check_cat['id'];
        }  

        ++$current_stage;
        ++$processed;

        $this->__UpdateProgressInfo(0, 1, false);  
        
        return true || $current_stage < $count[self::STAGE_CATEGORY];
    }
    
    
    private function stepProduct(&$current_stage, &$count, &$processed)
    {
        
        $map = $this->map[self::STAGE_CATEGORY];
        $node = $this->element();
        
        /* ИД прайса */
        $ymleasyimport_price_id = md5($this->importsettings['url']);
        
        /* ИД товара */
        $id = self::attribute($node, 'id');
        $group_id = self::attribute($node, 'group_id');
        $productname = self::field($node, 'name');

		/* разбираем составные ИД = XXX|YYY|ZZZ */
        $id_arr = explode("|", $id);
		$id_arr_cnt = count($id_arr);
		if ($id_arr_cnt > 1) {
			$id = "";
			for($i=1; $i<=($id_arr_cnt-1); $i++)
				$id .= $id_arr[$i-1];
		}  
		  
        $model = new shopProductModel;
        
        if ($this->importsettings['typeid_id'] == 0) { $ymleasyimport_id = md5($id.self::field($node, 'url').self::field($node, 'vendorCode')); }
        if ($this->importsettings['typeid_id'] == 1) { $ymleasyimport_id = md5(self::field($node, 'url').self::field($node, 'vendorCode')); }
        if ($this->importsettings['typeid_id'] == 2) { $ymleasyimport_id = md5(self::field($node, 'vendorCode')); }
        if ($this->importsettings['typeid_id'] == 3) { $ymleasyimport_id = md5(self::field($node, 'url')); }
        if ($this->importsettings['typeid_id'] == 4) { $ymleasyimport_id = md5($id); }
        if ($this->importsettings['typeid_id'] == 5) { 
            $ymleasyimport_id = md5($group_id); 
        }

        $check_product = $model->GetByField('ymleasyimport_id', $ymleasyimport_id );
        $this->statistics['prod_total']++;

        if (!$check_product) {
            
            //////////////////////////////////////////////////////////////////////////////////////////
            // РЕЖИМ ОБНОВЛЕНИЯ
            if ($this->importsettings['s6'] == 1) {
                ++$current_stage;
                ++$processed;
                $this->__UpdateProgressInfo($current_stage, $count[self::STAGE_PRODUCT], false);                
                return true;
            }
            //////////////////////////////////////////////////////////////////////////////////////////
            $product = new shopProduct();
        }  
        else {
          $id_check = (int)$check_product['id'];
          $product = new shopProduct( $id_check );
          $this->statistics['prod_upd']++;
        }  
        
        // ВЫПОЛНЯЕМ ТОЛЬКО НЕ В РЕЖИМЕ ОБНОВЛЕНИЯ!
        if ($this->importsettings['s6'] != 1) {
            
            $product['ymleasyimport_id'] = $ymleasyimport_id;
            $product['ymleasyimport_price_id'] = $ymleasyimport_price_id;
            
            // создаем имя товара согласно настройкам
            if ($this->importsettings['typename_id'] == 0) { $productname = self::field($node, 'name'); }
            if ($this->importsettings['typename_id'] == 1) { $productname = self::field($node, 'model'); }
            if ($this->importsettings['typename_id'] == 2) { $productname = self::field($node, 'typePrefix').' '.self::field($node, 'vendor').' '.self::field($node, 'model'); }
            
            $this->log_debug("###################### $productname (id = $id, group_id = $group_id) ######################");           
            
            //$product['meta_title'] = "";   
            //$product['meta_description'] = "";
            //$product['meta_keywords'] = "";
    
            // Новым товарам ставим тип товара выбранный в плагине
            if (!$check_product) {
               $product['summary'] = self::field($node, 'summary'); 
               $product['description'] = self::field($node, 'description');
               $product->type_id = $this->importsettings['type_id']; 
               $product->name = $productname;
            }   
    		   
    		/* генерируем ссылку на товар только для новых добавляемых товаров */   
    		if (!$check_product) {
    		    
    		    if ($this->importsettings['typeurl_id'] == 0) { $url = shopHelper::transliterate($productname); }
    		    if ($this->importsettings['typeurl_id'] == 1) { $url = shopHelper::transliterate( self::field($node, 'vendorCode') ); }
    		    if ($this->importsettings['typeurl_id'] == 2) { $url = shopHelper::transliterate( $id ); }
    		    
    			if (preg_match('@/([^/])/(\?(utm_[^=]+=[^&]+)*)?@', $url, $matches)) {
    				$product->url = $matches[1];
    			} else {
    				$product->url = $url;
    			}
    		}	
    
            /* категории товара - только для новых добавляемых товаров */
            if (!$check_product) {
                
                $tmp_arr = array();
                foreach((array)$product->categories as $a => $b)
                    $tmp_arr[count($tmp_arr)] = $b['id'];
                    
                foreach ( self::xpath($node, 'categoryId') as $category) {
                    $category = (string)$category;
                    if (!empty($map[$category])) {
                        $tmp_arr[count($tmp_arr)] = $map[$category];
                    }
                }
                $product->categories = $tmp_arr;
            }
            
    
            // если валюта рубли - исправляем код
            $currency = self::field($node, 'currencyId');
            if ($currency == 'RUR') {
                $currency = 'RUB';
            }
            
            // если валюта не задана - берем текущую
            if ($currency == '') {
                $m = new waModel;
                $m = $m->query('select code from shop_currency where sort = 0')->fetchAll();
                if ($m) {
                    $m = $m[0];
                    $currency = $m['code'];
                }
            }    
            
            $product->currency = $currency;
        }
        
        
        // удаляем все артикулы товара по ИД товара
        $sku = $product->skus;
        if (!empty($sku)) {
            $product_skus_model = new shopProductSkusModel;
            
            $sku_data = array(
                'product_id' => $product['id'],
               // 'sku' => self::field($node, 'vendorCode')
            );
            
            $sku_arr = $product_skus_model->getByField($sku_data, true);
            if ($sku_arr) {
                foreach ($sku_arr as $row => $sku_elem)
                {
                    $sku_id = (int)$sku_elem['id'];
                    $product_skus_model->deleteById($sku_id);
                }    
            }
        }
        
        // РАСЧЕТ ЦЕНЫ
        $price = self::get_calc_price($node, 1);
        $priceold = self::get_calc_price($node, 2);
        $pricepurchase = self::get_calc_price($node, 3);
        
        // ОСТАТКИ ТОВАРА
        $prod_count = null; // бесконечность
        if ($this->importsettings['s5'] == 1) {
            $qnt = self::field($node, 'quantity');
            $this->log_debug('Обновлено кол-во товара (остатки) из yml = '.$qnt);
            if (isset($qnt))
                $prod_count = (int)$qnt;
        }

        /* ДОБАВЛЯЕМ 1 АРТУКУЛ ЗАНОВО */
        $product->skus = array(
             -1 => array(
                'sku' => self::field($node, 'vendorCode'),
                'price' => $price,
                'compare_price' => $priceold,
                'purchase_price' => $pricepurchase,
                'available'=> (self::attribute($node, 'available') === 'true') ? 1 : 0,
                'count' => $prod_count,
                'stock' => (self::attribute($node, 'available') === 'true') ? null : 0,
                'ymleasyimport_price_id' => $ymleasyimport_price_id
            ),
        );

        /* ХАРАКТЕРИСТИКИ ТОВАРА */
        $features = array(); 
        foreach ( self::xpath($node, 'param') as $p) {

            $fcode = self::transliterate_ex( (string)$p['name'] );
            $features[ $fcode ] = trim((string)$p[0].' '.(string)$p['unit']);
            $this->product_features[$ymleasyimport_id][$fcode][] = $features[ $fcode ];
            $this->product_sku_param[$ymleasyimport_id][$fcode][] = $features[ $fcode ];
        }
        
        /* ИНФОРМАЦИЯ ДЛЯ ОБНОВЛЕНИЯ АРТИКУЛОВ В РЕЖИМЕ ОПЦИЙ ТОВАРОВ */
        $this->product_sku_param[$ymleasyimport_id]['price'][] = $price;
        $this->product_sku_param[$ymleasyimport_id]['compare_price'][] = $priceold;
        $this->product_sku_param[$ymleasyimport_id]['purchase_price'][] = $pricepurchase;
        $this->product_sku_param[$ymleasyimport_id]['available'][] = (self::attribute($node, 'available') === 'true') ? 1 : 0;
        $this->product_sku_param[$ymleasyimport_id]['count'][] = $prod_count;
        $this->product_sku_param[$ymleasyimport_id]['stock'][] = (self::attribute($node, 'available') === 'true') ? null : 0;
        $this->product_sku_param[$ymleasyimport_id]['ymleasyimport_price_id'][] = $ymleasyimport_price_id;
        $this->product_sku_param[$ymleasyimport_id]['sku'][] = self::field($node, 'vendorCode');
        
        // выравниваем кол-во элементов массива product_sku_param
        $max = 0;
        foreach ($this->product_sku_param[$ymleasyimport_id] as $key => $val)
           if (count($val) > $max) $max = count($val);
           
        foreach ($this->product_sku_param[$ymleasyimport_id] as $key => $val)
            while (count($val) < $max) {
                $val[] = $val[0];
                $this->product_sku_param[$ymleasyimport_id][$key] = $val;
            }
        /////////////////////////////////////////////////////////////////    
        
        $product_features_model = new shopProductFeaturesModel;
        $product_skus_model = new shopProductSkusModel;
        $feus_model = new shopProductFeaturesSelectableModel;        
        $feus_model->deleteByProducts(array($product->id));
        $product_skus_model->deleteByField(array('product_id' => $product->id));
        $product_features_model->deleteByField(array('product_id' => $product->id));
            
        $product->sku_type = shopProductModel::SKU_TYPE_FLAT;
        $product['features'] = $this->product_features[$ymleasyimport_id];
        
        /* поиск ссылки на видео (youtube) */
        if ($this->importsettings['s4'] == 1)
            $product['video_url'] = $this->youtube_search('AIzaSyDMdEYQ-Tv27qtKHmGBs8bNtpq1SPGSgf8', $productname, 1) ;

        $this->log_debug('Характеристики товара <pre>'.print_r($this->product_features[$ymleasyimport_id], true).'</pre>');
        $product->save();
        

        ///////////////////////////////////////////////////////////////////////////////////////
        // ОПЦИИ ТОВАРА
        $tmp_arr = array();
        $tmp_arr = explode(',', strtolower($this->importsettings['features_selectable']));
        foreach ($tmp_arr as $i => $val) {
            $tmp_arr[$i] = self::transliterate_ex( trim($val) );
        }    
            
        $this->log_debug('Опции товара при заказе (из характеристик) <pre>'.print_r($tmp_arr, true).'</pre>');    

        $shopFeatureModel = new shopFeatureModel;
        $product_features_model = new shopProductFeaturesModel;
        $product_skus_model = new shopProductSkusModel;
        $feus_model = new shopProductFeaturesSelectableModel;
        
        $find_getOption_features_selectable = false;
        $features_selectable_by_code = array();
        $features_selectable = $feus_model->getByProduct($product->id);
        
        $q = $shopFeatureModel->query('select sf.code, spf.* from `shop_product_features` spf
                                    inner join `shop_feature` sf on sf.id = spf.feature_id
                                    where spf.product_id = '.$product->id)->fetchAll();
        if ($q) {
            foreach ($q as $i => $row) 
                $features_selectable[$row['feature_id']][$row['feature_value_id']] = $row['feature_value_id'];
        }                                    

        $features = $shopFeatureModel->getById(array_keys($features_selectable));
        foreach($features_selectable as $fid => $data) {
            if (in_array($features[$fid]['code'], $tmp_arr)) {
                $features_selectable_by_code[$features[$fid]['code']] = $data;
                $find_getOption_features_selectable = true;
            }    
        }
        
        if ( $find_getOption_features_selectable === true ) {
            
            
            
            $feus_model->deleteByProducts(array($product->id));
            $product_skus_model->deleteByField(array('product_id' => $product->id));
            $product_features_model->deleteByField(array('product_id' => $product->id));

            // Собственно, сохранение, генерируем артикулы
            $product->sku_type = shopProductModel::SKU_TYPE_SELECTABLE;
            $product->features_selectable = $features_selectable_by_code;
            $product->skus = array();
            $product['base_price_selectable'] = $price;
            $product['compare_price_selectable'] = $priceold;
            $product['purchase_price_selectable'] = $pricepurchase;
            $product['count'] = 0;
            $product->save(); 
            
            ////////////////////////////////////////////////////////////////////////////
            // Удаляем лишние комбинации, заполняем параметры артикулов
            $new = array();
            $sku_data_no_compare_names_arr = array('price', 'compare_price', 'purchase_price', 'available', 'count', 'stock', 'ymleasyimport_price_id', 'sku');
            foreach ($this->product_sku_param[$ymleasyimport_id] as $key=>$val) { 
                
                if ((in_array($key, $tmp_arr)) ||
                   (in_array($key, $sku_data_no_compare_names_arr)))
                   
                    foreach ($val as $k=>$v) 
                       $new[$k][$key] = $v; 
            } 

            $skus = $product_skus_model->getByField(array('product_id' => $product->id), true);
            foreach( $new as $i => $sku_data) {
                
                foreach( $skus as $k => $sku) {
                    
                    $is_update = true;
                    foreach( $sku_data as $key => $val) {
                        if (!in_array($key, $sku_data_no_compare_names_arr)) {
                            if (strpos($sku['name'], $val) === false)
                               $is_update = false;
                        }   
                    }    
                    
                    if ($is_update === true) {
                        $product_skus_model->updateById($sku['id'], $sku_data);
                        $feus_model->updateByField(array('product_id' => $product->id), $sku_data);
                    }                      
                }        
            }

            foreach( $skus as $i => $sku)
               $product_skus_model->deleteByField(array('id' => $sku['id'], 'ymleasyimport_price_id' => null));
            ////////////////////////////////////////////////////////////////////////////

        }  

        // ВЫПОЛНЯЕМ ТОЛЬКО НЕ В РЕЖИМЕ ОБНОВЛЕНИЯ!
        if ($this->importsettings['s6'] != 1) {
            
            ///////////////////////////////////////////////////////////////////////////////////////
            // загружаем изображения товаров, если стоит такая опция
            if ($this->importsettings['s3'] == 1) {
                foreach (self::xpath($node, 'picture') as $picture) {
                    if ($image_url = (string)$picture) {
                        $product_id = $product->getId();
                        $this->processProductImage($product_id, $image_url);
                    }
                }
            }
        }    

        unset($product);        
        ++$current_stage;
        ++$processed;
        $this->__UpdateProgressInfo($current_stage, $count[self::STAGE_PRODUCT], false);

        return true || $current_stage < $count[self::STAGE_PRODUCT]; 
    }


	////////////////////////////////////////////////////////////////////////////////////////////////
	/// ИЗОБРАЖЕНИЕ ТОВАРА
	////////////////////////////////////////////////////////////////////////////////////////////////
    private function processProductImage(&$product_id, &$image_url)
    {
        $this->images[] = array(
            $product_id,
            $image_url
        );

        try {
            $name = preg_replace('@[^a-zA-Zа-яА-Я0-9\._\-]+@', '', basename(urldecode($image_url)));
    
            $ymleasyimport_id = md5($product_id.$image_url);
            $model = new shopProductImagesModel;
            $check_product_image = $model->GetByField('ymleasyimport_id', $ymleasyimport_id );
            $this->statistics['img_total']++;	
            
            // обрабатываем картинку, если она еще не обработана
            if (!$check_product_image) {
                
                $file = $this->getTempPath('pi');
                $image_url_safe = preg_replace("/ /","%20",$image_url); 

                if ((waFiles::delete($file, true)) && (waFiles::upload($image_url_safe, $file)) && (file_exists($file))) {
                    $this->addProductImage($product_id, $file, $name, null, $ymleasyimport_id);
                }        
            }
            else {
                $this->statistics['img_upd']++;
            }
        }    
        catch (Exception $e) {
            $this->log_error_exception($e);
        }        
    }

    //////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    //////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    //////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    //////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    //////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    //////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    //////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    private static function xmlToArray(&$element) {
        
        $result = array();
        $arr = (array) $element;
        foreach ($arr as $n => $v) {
           if (!(strpos($n, 'price') === false)) {
                $result[$n] = $v; 
           }    
        }
        return $result;
    }	
    
    private static function transliterate_ex($str) { 
       $str = str_replace (':','_', $str);
       $str = shopHelper::transliterate( $str );
       $str = str_replace ('-','_', $str);
       return $str;
    }    
      
	private function get_calc_price(&$element, $pricetype = 1) {
        
	    $env = array(); $debug_var = ''; $value = 0;
        if ($pricetype == 1) $error_default_price = self::field($element, 'price', 'double');
        if ($pricetype == 2) $error_default_price = 0;  
        if ($pricetype == 3) $error_default_price = 0;
	    
	    
	    $env['calcprice'] = $this->importsettings['calcprice'];
        $product_id = self::attribute($element, 'id');

	    $param = array();
	    foreach ( self::xpath($element, 'param') as $p) {
           $fcode = self::transliterate_ex( (string)$p['name'] );
           $param[ $fcode ] = (string)$p[0];
        }
        
        $namespaces = $this->xmlToArray($element);
	    foreach ( $namespaces as $n => $v) {
           $fcode = self::transliterate_ex($n);
           $param[ $fcode ] = $v;
        }        
        
        foreach ( $param as $n => $v) {
            $env[$n] = $v;
            if ($this->importsettings['debug'] == 1) 
                $debug_var .= '$'.$n.' = '.$v."\r\n";
        }    

        if ($pricetype == 1)
            $this->log_debug('Список переменных доступных для расчета цены товара '."\r\n".$debug_var);
        
	    if (shopYmleasyimportCalcPrice::execute($env, $value, $pricetype)) {

	        if ($value) {
                if ($pricetype == 1) $this->log_debug('Обновлена цена товара = '.$value);
                if ($pricetype == 2) $this->log_debug('Обновлена зачеркнутая цена товара = '.$value);
                if ($pricetype == 3) $this->log_debug('Обновлена закупочная цена товара = '.$value);
	            return (double)$value;
	        }
	        else {
	            return $error_default_price;
	        }
	    }
	    else {
            $this->log_info('Ошибка при расчете цены ($pricetype = '.$pricetype.'): '.$value );
            return $error_default_price;
	    }
 
	}
	

    protected function getStepMethod($stage)
    {
        $methods = array(
            'step'.ucfirst($stage),
        );
        $method_name = null;
        foreach ($methods as $method) {
            if (method_exists($this, $method)) {
                $method_name = $method;
                break;
            }
        }
        if (!$method_name) {
            $this->log_info(sprintf("Unsupported actions %s", implode(', ', $methods)));
        }

        return $method_name;
    }


    private function uploadYml()
    {
        $url = $this->getOption('url');
        $data['http_login'] = $this->getOption('http_login');
        $data['http_passw'] = $this->getOption('http_passw');
        if (empty($url)) {
            throw new waException(_wp('Не указан URL'));
        } else {
            $name = parse_url($url, PHP_URL_HOST).'.xml';
            $path = wa()->getTempPath('plugins/ymleasyimport/yml/'.$name);
            try {
                $this->log_info('Загружаем файл с yml данными на сервер...');
                $this->_uploadfile($url, $path, $data);
                
            } catch (waException $ex) {
                $this->log_info($ex->getMessage());
                throw new waException(sprintf(_wp('Ошибка при загрузке YML-файла: %s'), $ex->getMessage()));
            }
        }
        return $name;
    }
    
    // загрузка файла на сервер
    private function _uploadfile($url, $path, &$data)
    {
        $ch = curl_init($url);
        $username = $data['http_login']; 
        $password = $data['http_passw'];
        
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_BINARYTRANSFER, true);
        if (($username != '') && ($password != '')) {
            curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);       
            curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");  
        }
        $output = curl_exec($ch);
        $fh = fopen($path, 'w');
        fwrite($fh, $output);
        fclose($fh);    
    }
    
    public function validate($result, &$errors)
    {
        try {
            $file = $this->uploadYml();
            $this->addOption('path', array('value' => $file));
        } catch (waException $ex) {
            $result = false;
        }
        return parent::validate($result, $errors);
    }


    public function count()
    {
        $counts = array();
        $method = null;
        $this->openXml();
        
        try 
        {
            while ($this->read($method)) {
                $method = 'unknown_count';
                if ($this->reader->depth >= 2) {
                    if ($stage = $this->getStage()) {
                        list($node, $method) = self::$node_name_map[$stage];
                        if ($method == 'next') {
                            $map = array_flip(self::$node_map);
                            $path = ifset($map[$stage], '/').'/'.$node;
                        } else {
                            $path = null;
                        }
                        while (($current_stage = $this->getStage())) {
                            if ($current_stage != $stage) {
                                $stage = $current_stage;
                                list($node, $method) = self::$node_name_map[$stage];
                                if ($method == 'next') {
                                    $map = array_flip(self::$node_map);
                                    $path = ifset($map[$stage], '/').'/'.$node;
                                } else {
                                    $path = null;
                                }
                            }
                            if (!isset($counts[$stage])) {
                                $counts[$stage] = 0;
                                $method_ = 'read';
                            } else {
                                $method_ = $method;
                            }
    
                            if ($this->read($method_, $path)) {
                                if ($this->reader->nodeType == XMLReader::ELEMENT) {
                                    if ($this->reader->name == $node) {
                                        ++$counts[$stage];
                                    }
                                }
                            } else {
                                $method = 'end_count';
                                $this->read($method);
                                break 2;
                            }
    
                        }
                    }
                    $method = 'next';
                }
            }
        
            if ($r = $this->getXmlError()) {
                throw new Exception('XML ошибка парсера: '.$r);
            }

        } catch (Exception $ex) {
            $errstr = $this->log_error_exception($ex);
            $this->setErrorState($errstr); 
        }
        
        $this->reader->close();
        return $counts;
    }

    private function setErrorState($errstr) {
	    $model = new shopYmleasyimportYmlModel;
	    $id = waRequest::post('id', 0);
	    $model->updateById($id, array('ready'=> 2, 'report' => $errstr));
    }

    private function getStage($path = null)
    {
        $stage = null;
        $node_path = implode('/', array_slice($path ? $path : $this->path, 0, 3));
        if (isset(self::$node_map[$node_path])) {
            $stage = self::$node_map[$node_path];
        }

        return $stage;
    }

    public function step(&$current, &$count, &$processed, $current_stage, &$error)
    {
        /////////////////////////////////////////////////////////////////////////
	    $model = new shopYmleasyimportYmlModel;
	    $this->importsettings = $model->getById( waRequest::post('id', 0) );
	    if ($this->importsettings['statistics'] != '')
	        $this->statistics = unserialize($this->importsettings['statistics']);
	    /////////////////////////////////////////////////////////////////////////
        
        static $read_method = null;
        static $offset = array();

        $result = true;
        $stage = null;
        try {
            $chunk = 30;

            while ($while = $this->read($read_method)) {
                $read_method = 'unknown_import';
                if ($this->reader->depth >= 2) {
                    if ($stage = $this->getStage()) {

                        $method_name = $this->getStepMethod($stage);
                        if (
                            $method_name &&
                            ($current[$stage] < $count[$stage])
                        ) {

                            list($node, $read_method) = self::$node_name_map[$stage];
                            if ($read_method == 'next') {
                                $map = array_flip(self::$node_map);
                                $path = ifset($map[$stage], '/').'/'.$node;
                            } else {
                                $path = null;
                            }

                            while (($cur_stage = $this->getStage()) && ($cur_stage == $stage)) {

                                if (!isset($offset[$stage])) {
                                    $offset[$stage] = 0;
                                    $internal_read_method = 'read';
                                } else {
                                    $internal_read_method = $read_method;
                                }

                                if ($this->read($internal_read_method, $path)) {
                                    if ($this->reader->nodeType == XMLReader::ELEMENT) {
                                        if ($this->reader->name == $node) {
                                            ++$offset[$stage];
                                            if ($current[$stage] < $offset[$stage]) {
                                                $result = $this->$method_name($current[$stage], $count, $processed[$stage]);
                                                if ($current[$stage] && ($current[$stage] === $count[$stage])) {
                                                    $complete_method = 'complete'.ucfirst($stage);
                                                    if (method_exists($this, $complete_method)) {
                                                        $this->$complete_method();
                                                    }
                                                    $result = false;
                                                }
                                                if (!$result) {
                                                    break 2;
                                                }
                                                if (--$chunk <= 0) {
                                                    $read_method = 'skip';
                                                    break 2;
                                                }
                                            }
                                        }
                                    }
                                } else {
                                    $read_method = 'end';
                                    $this->read($read_method);
                                    break 2;
                                }
                            }
                        }
                    }
                    $read_method = 'next';
                }
            }
        
            if ($r = $this->getXmlError()) {
                throw new Exception('XML ошибка парсера: '.$r);
            }

        } catch (Exception $ex) {
            $errstr = $this->log_error_exception($ex);
            $this->setErrorState($errstr); 
        }

        return ifempty($result);
    }


    private function element()
    {
        if (!$this->reader) {
            throw new waException('Empty XML reader');
        }
        $element = $this->reader->readOuterXml();

        return simplexml_load_string(trim($element));
    }

    private function xpath($element, $xpath)
    {
        if ($namespaces = $element->getNamespaces(true)) {
            $name = array();
            foreach ($namespaces as $id => $namespace) {
                $element->registerXPathNamespace($name[] = 'wa'.$id, $namespace);
            }
            $xpath = preg_replace('@(^[/]*|[/]+)@', '$1'.implode(':', $name).':', $xpath);
        }

        return $element->xpath($xpath);
    }

    private static function field(&$element, $field, $type = 'string')
    {
        $value = $element->{$field};
        switch ($type) {
            case 'xml':
                break;
            case 'intval':
            case 'int':
                $value = intval(
                    str_replace(
                        array(
                            ' ',
                            ','
                        ),
                        array(
                            '',
                            '.'
                        ),
                        (string)$value
                    )
                );
                break;
            case 'floatval':
            case 'float':
                $value = floatval(
                    str_replace(
                        array(
                            ' ',
                            ','
                        ),
                        array(
                            '',
                            '.'
                        ),
                        (string)$value
                    )
                );
                break;
            case 'doubleval':
            case 'double':
                $value = doubleval(
                    str_replace(
                        array(
                            ' ',
                            ','
                        ),
                        array(
                            '',
                            '.'
                        ),
                        (string)$value
                    )
                );
                break;
            case 'array':
                $value = (array)$value;
                break;
            case 'string':
            default:
                $value = trim((string)$value);
                break;
        }

        return $value;
    }

    private static function attribute(&$element, $attribute)
    {
        $value = (string)$element[$attribute];
        $value = preg_replace_callback(
            '/\\\\u([0-9a-f]{4})/i',
            array(
                __CLASS__,
                'replaceUnicodeEscapeSequence'
            ),
            $value
        );
        $value = preg_replace_callback(
            '/\\\\u([0-9a-f]{4})/i',
            array(
                __CLASS__,
                'htmlDereference'
            ),
            $value
        );

        return $value;
    }

    private static function htmlDereference($match)
    {
        if (strtolower($match[1][0]) === 'x') {
            $code = intval(substr($match[1], 1), 16);
        } else {
            $code = intval($match[1], 10);
        }

        return mb_convert_encoding(pack('N', $code), 'UTF-8', 'UTF-32BE');
    }

    private static function replaceUnicodeEscapeSequence($match)
    {
        return mb_convert_encoding(pack('H*', $match[1]), 'UTF-8', 'UCS-2BE');
    }

    private function openXml()
    {
        if ($this->reader) {
            $this->reader->close();
        } else {
            $this->reader = new XMLReader();
        }
        $name = $this->getOption('path');
        $path = wa()->getTempPath('plugins/ymleasyimport/yml/'.$name);

        if (!file_exists($path) && is_file($path)) {
            throw new waException('XML file missed');
        }
        
        libxml_use_internal_errors(true);
        libxml_clear_errors();
        if (!@$this->reader->open($path, null, LIBXML_NONET)) {
            $this->log_info('Ошибка открытия XML файла '.$path);
            throw new waException('Ошибка открытия XML файла');
        }
    }


    protected function getXmlError()
    {
        $messages = array();
        $errors = libxml_get_errors();
        foreach ($errors as $error) {
            $messages[] = sprintf('#%d@%d:%d %s', $error->level, $error->line, $error->column, $error->message);
        }
        libxml_clear_errors();

        return implode("\n", $messages);
    }


    private function path()
    {
        $node = (string)$this->reader->name;
        $depth = (int)$this->reader->depth;

        $this->path = array_slice($this->path, 0, $depth);
        $this->path[$depth] = $node;
        if ($depth) {
            $this->path += array_fill(0, $depth, '—');
        }

        return $this->path;
    }

    private function read($method = 'read', $node = null)
    {
        if (!$this->reader) {
            $this->openXml();
        }
        $result = null;
        switch ($method) {
            case 'skip':
                $result = true;
                break;
            case 'next':
                if ($node) {
                    $base = explode('/', $node);
                    $name = array_pop($base);
                    $depth = count($base);
                    $base = implode('/', $base);

                    do {
                        $result = $this->read($method, false);
                        $path = implode('/', array_slice($this->path, 0, $depth));

                    } while (
                        $result &&
                        ($path == $base) &&
                        (($this->reader->nodeType != XMLReader::ELEMENT) || ($this->reader->name != $name))
                    );
                } else {
                    $result = $this->reader->next();
                }
                break;
            case 'read':
            default:
                $result = $this->reader->read();
                break;
        }
        $this->path();

        return $result;
    }

    protected function getContextDescription()
    {
        $url = $this->getOption('url');
        $url = parse_url($url, PHP_URL_HOST);
        return empty($url) ? '' : sprintf(_wp('Импортировать данные из %s'), $url);
    }
    
    function youtube_search($apikey, $search, $limit){

        $search = trim($search);
        $search = str_replace (' ',',', $search);
        $search = str_replace (',,',',', $search);
    	//$search =  urlencode($search);
    	$url = "https://www.googleapis.com/youtube/v3/search?part=snippet&q=$search&type=video&maxResults=$limit&key=$apikey";
    	$this->log_debug('Запрос данных youtube = '.$url);
    	
    	$ch = curl_init();
    	curl_setopt($ch, CURLOPT_USERAGENT, "Mozilla/5.0 (Windows NT 5.1; rv:7.0.1) Gecko/20100101 Firefox/7.0.1");
    	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
    	curl_setopt($ch, CURLOPT_HEADER, false);
    	curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); //если выпадает ошибка на эту строку - попробуйте закомментировать её
    	curl_setopt($ch, CURLOPT_URL, $url);
    	curl_setopt($ch, CURLOPT_REFERER, $url);
    	curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
    	$out = curl_exec($ch);
    	curl_close($ch);
    	
    	$result = '';
    	if ($out) {
    	    $out = json_decode($out, true);
    	    $this->log_debug('Ответ на запрос поиска видео-записи youtube = <pre>'.print_r($out, true).'</pre>');
    	    
            if (isset($out['items'])) $out = $out['items'];
            if (isset($out[0])) $out = $out[0];
            if (isset($out['id'])) $out = $out['id'];
            if (isset($out['videoId'])) { 
                $result = 'http://youtu.be/'.$out['videoId'];     
                $this->log_debug('Для товара найдена видео-запись '.$result);
            }    
    	}    
    	
    	return $result;
    }

}
