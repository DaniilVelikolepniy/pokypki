<?php

class shopYmleasyimportPluginBackendProcessController extends waJsonController
{
    private $importsettings;
    
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    // обработка ошибок
    function log_error($errno, $errmsg, $filename, $linenum) { shopYmleasyimportLog::log_error( waRequest::post('id', 0) , $errno, $errmsg, $filename, $linenum); }
    function log_info($text, $caption='') { shopYmleasyimportLog::log_info( waRequest::post('id', 0) , $text, $caption); }
    function log_debug($text, $caption='debug') { if ($this->importsettings['debug'] == 1) { shopYmleasyimportLog::log_info( waRequest::post('id', 0), $text, $caption); } }
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////       
    
    public function validateImport(&$data, &$errors) {
        
        if ($data['type_id'] == 0) { 
            $errors['2'] = 'Необходимо указать тип товара по умолчанию '; 
            $errors['info'] = $errors['2'];
            $this->log_info($errors['info']);
            
        };        

        if ($data['url'] == "") { 
            $errors['1'] = 'Необходимо указать ссылку на yml'; 
            $errors['info'] = $errors['1'];
            $this->log_info($errors['info']);            
        }

        return (count($errors) == 0);        
    }      

    public function OnBeforeImport($id, &$data) {
            
        $this->log_info('>>>>>>>>>>>>>> Старт импорта '.$data['url']);
        
        // ИД прайса
        $ymleasyimport_price_id = md5($data['url']);
        $model = new shopYmleasyimportYmlModel;
        $model->updateById($id, array('ready' => 0));
        
        if ($data['s1'] == 1) { 
            $this->log_info('Обнуляем кол-во товаров перед импортом');
            $model->exec('update `shop_product` set `count` = 0 where `ymleasyimport_price_id` = \''.$ymleasyimport_price_id.'\'');
        }

        if ($data['s2'] == 1) { 
            $this->log_info('Снимаем доступность товаров перед импортом');
            $model->exec('update `shop_product_skus` set `available` = 0 where `ymleasyimport_price_id` = \''.$ymleasyimport_price_id.'\'');
        }
        
        if ($data['s6'] == 1) { 
            $this->log_info('ВКЛЮЧЕН РЕЖИМ ОБНОВЛЕНИЯ - НОВЫЕ ТОВАРЫ НЕ СОЗДАЮТСЯ, ОБНОВЛЯЮТСЯ ТОЛЬКО ЦЕНЫ И НАЛИЧИЕ!');
        }
        else {
            // очищаем характеристики товаров и выбранные опции
            $model->exec('delete from `shop_product_features` where `ymleasyimport_price_id` = \''.$ymleasyimport_price_id.'\'');
            $model->exec('delete from `shop_product_features_selectable` where `ymleasyimport_price_id` = \''.$ymleasyimport_price_id.'\'');
            
            // ищем товары по уникальному ключу и прописываем его в запись товара (поиск соответствий для уже загруженных товаров)
            // только если уникальным ключом товара выбран артикул!
            $model = new waModel;
            if ($data['typeid_id'] == 2) { // vendorCode
                $this->log_info('Установлена настройка импорта: уникальный ключ товара = VendorCode (артикул)');
                $this->log_info('Обновляем уникальный ключ для товаров, которые уже присутствуют в БД и ключ им еще не назначен (для поиска соответствий в процессе импорта)...');
                $model->exec('UPDATE `shop_product` p, `shop_product_skus` s SET p.`ymleasyimport_id` = MD5( s.sku ) WHERE s.product_id = p.id and p.ymleasyimport_id is null ');
            }    
        }    

        $this->log_info('Запуск парсера...');
    }
    
    
    public function execute()
    {
		$id = waRequest::post('id', array());
		$name= waRequest::post('name', array());
		$url = waRequest::post('url', array());
		$category_id = waRequest::post('category_id', array());
		$type_id = waRequest::post('type_id', array());
		$typeid_id = waRequest::post('typeid_id', array());
		$typename_id = waRequest::post('typename_id', array());
		$typeurl_id = waRequest::post('typeurl_id', array());
		$s1 = waRequest::post('s1') ? 1 : 0;
		$s2 = waRequest::post('s2') ? 1 : 0;
		$s3 = waRequest::post('s3') ? 1 : 0;
		$s4 = waRequest::post('s4') ? 1 : 0;
		$s5 = waRequest::post('s5') ? 1 : 0;
		$s6 = waRequest::post('s6') ? 1 : 0;
		$http_login = waRequest::post('http_login', array());
		$http_passw = waRequest::post('http_passw', array());
		$func = waRequest::post('func', array());
		$calcprice = waRequest::post('calcprice', array());
		$features_selectable = waRequest::post('features_selectable', '');
		$debug = waRequest::post('debug', array());
		$offset = waRequest::post('offset', array());
		$fn = waRequest::post('fn', ''); 
		$statistics = waRequest::post('statistics', '');
		
		$link = array(
					"id" => (int)$id,
					"name" => (string)$name,
					"url" => (string)$url,
					"type_id" => (int)$type_id,
					"category_id" =>(int)$category_id,
					"typeid_id" =>(int)$typeid_id,
					"typename_id" =>(int)$typename_id,
					"typeurl_id" =>(int)$typeurl_id,
					"s1" =>(int)$s1,
					"s2" =>(int)$s2,
					"s3" =>(int)$s3,
					"s4" =>(int)$s4,
					"s5" =>(int)$s5,
					"s6" =>(int)$s6,
					"http_login" => (string)$http_login,
					"http_passw" => (string)$http_passw,
					"calcprice" => (string)$calcprice,
					"features_selectable" => (string)$features_selectable,
					"transport" => 'yml',
					"debug" => (int)$debug,
					"offset" => (int)$offset,
					"fn" => (string)$fn,
					"statistics" => (string)$statistics,
				);	
        $this->importsettings = $link;

        ////////////////////////////////////////////////
        // сохранение
		if ($func=='save') {
    		$model = new shopYmleasyimportYmlModel;
    		$model->updateById($id, $link);
    		
    		shopYmleasyimportLog::log_delete($id); 
    		$this->log_debug('$link=<pre>'.print_r($link, true).'</pre>');
    		
            $this->getResponse()->addHeader('Content-type', 'application/json');
    		$this->response = array(
              'result' => ($id > 0),
              'id' => $id,
              'name' => $name,
              'func' => $func,
              'post' => print_r(waRequest::post(), true),
    		);
		}
		
        ////////////////////////////////////////////////
        // запуск
		elseif ($func=='run') {
		    
		    // очищаем лог
            shopYmleasyimportLog::log_delete($id);     
		    $result = $this->validateImport($link, $errors);
            if ($result) { 
                $this->OnBeforeImport($id, $link); 
            }
		    
            // callback для AJAX
            $this->getResponse()->addHeader('Content-type', 'application/json');
    		$this->response = array(
              'result' => $result,
              'errors' => $errors,
              'id' => $id,
              'name' => $name,
              'func' => $func,
              'hash' => md5($id),
              'offset' => 0
    		);
	
		}
		
	}

}