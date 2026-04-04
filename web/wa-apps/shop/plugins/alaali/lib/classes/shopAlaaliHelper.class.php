<?php

/**
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */

class shopAlaaliHelper {

    /**
     * путь к картинке для фронтенда
     * @var string
     */
    protected static $IMG_URL = null;

    /**
     * полный путь к картинкам характеристик
     * @var string
     */
    protected static $IMG_DIR = null;

    /**
     * массив 'selectable' характеристик(из которых генерируются артикулы)
     * @var array
     */
    protected static $features = null;

    /**
     * все характеристики(без значений) - для связи id<->code
     * @var type
     */
    protected static $all_features = null;

    /**
     * массив картинок характеристик общих для всех продуктов
     * @var array
     */
    protected static $public_img_list = array();

    /**
     * массив картинок характеристик конкретного продукта
     * @var array
     */
    protected static $product_img_list = array();

    /**
     * это для хэлпера getSelectable массив картинок характеристик конкретного продукта(будет работать кэшем при использованиии этого хэлпера)
     */
    protected static $product_id = null;
    protected static $features_images = null;
    /**
     * постоянные типа вывода в бэкенде, также используются для фронтеэда в методе getFeaturesImg (SELECTABLE_ONLY)
     */
    const SELECTABLE_ONLY = 2;
    const VIEW_BY_PRODUCT_TYPES = 1;
    const ALL_FEAUTRES = 0;


    /**
     * Возвращает массив характеристик с изображениями(если они есть)
     * @param int $product_id
     * @param int $view  0 - все характеристики, 1 - по типам, 2 - только "артикульные" (по большей части уже не акутально. но для совместимости пусть будет).
     * Не акутуально, потому что выборка характеристик из базы и так везде идёт с условием что selectable=1.
     *
     * @param int $feature_code - если нужна только конкретная характеристика
     * @return array
     */
    public static function getFeatures( $product_id = null, $view = self::ALL_FEAUTRES, $no_cache = false) {

        if ( !is_int($product_id) ) { intval($product_id); }

        if ( is_null( self::$IMG_DIR ) ) {
            self::$IMG_DIR = wa()->getDataPath('features', true, 'shop');
        }
        if ( is_null(self::$IMG_URL) ) {
            self::$IMG_URL = wa()->getDataUrl('features', true, 'shop');
        }

        $features_model = new shopFeatureModel();
        self::$features = $features_model->select("*")->where("selectable=1")->order('id')->fetchAll('id');
        //self::$features = $features_model->getAll();

        if ( empty(self::$public_img_list) ) {
            self::$public_img_list = self::getFeaturesImgList();
        }

        if ( $product_id ) {
            if ( $no_cache == false && empty(self::$product_img_list) ) {
                self::$product_img_list = self::getProductFeaturesImgList( $product_id );
            } else if($no_cache == true) {
                self::$product_img_list = self::getProductFeaturesImgList( $product_id );
            }
            $product_img_url = self::getProductImgPath($product_id,true);
            $product = new shopProduct($product_id);
            $product_type_id = $product['data']['type_id'];

            $product_f_types = $features_model->getByType($product_type_id, null, false);
            foreach ($product_f_types as $value){
                $tmp_arr[$value['id']] = $value;
            }
            $product_f_type = ifset($tmp_arr,array());
            unset($tmp_arr);
        }

        foreach(self::$features as $f_id => &$feature) {
            if( !is_null($product_id)) {
                if (!array_key_exists($feature['id'], $product_f_type)){
                    unset(self::$features[$f_id]);
                    continue;
                }
            }
            //$feature['values'] = array();
            $feature['values'] = $features_model->getFeatureValues($feature);
            foreach ($feature['values'] as $id => $val) {

                if ( strstr($feature['type'], '.') ) {
                    self::$features[$f_id]['type'] = str_replace('.', '_', $feature['type']);
                }

                $filename = $feature['id']."_".$id."_".$feature['type'];
                $img = null;

                //$real_filename = self::getImageifExist(self::$product_img_list, $filename);
                //перебор и preg_grep по скорости примерно одинаковы, оставляю preg_grep
                $res = preg_grep("/$filename\..*/", self::$product_img_list);
                $real_filename = array_shift($res);
                if ($product_id && $real_filename ) {
                    $img = $product_img_url.$real_filename;
                } else {
                    //$real_filename = self::getImageifExist(self::$public_img_list, $filename);
                    $res = preg_grep("/$filename\..*/", self::$public_img_list);
                    $real_filename = array_shift($res);
                    if( $real_filename ) {
                        $img = self::$IMG_URL."/images/".$real_filename;
                    }
                }

                if ($feature['type'] != 'color') {
                    $value = $val; //значение характеристики
                } else {
                    $value = $val['value']; //название цвета
                }
                $feature['values'][$id] = array('id' => $id, 'value' => htmlspecialchars($value), 'img' => $img);
            }
            self::$features[$f_id]['name'] = htmlspecialchars(self::$features[$f_id]['name']);
        }
        unset($feature);

        return self::$features;
    }

    /**
     * альяс для getFeaturesImg_id
     */
    public static function getFeaturesImg($product_id = null, $selectable_only = true, $no_cache = false) {
        $args = func_get_args();
        return call_user_func_array('shopAlaaliHelper::getFeaturesImg_id', $args);
    }

    /**
     * Возвращает массив содержащий пути к изображениям характеристик.
     * ключи массива характеристик - id характеристики
     * @param int $product_id || array $product
     * @param boolen $selectable_only
     * @param boolen $no_cache
     * @return array $img
     *      [feture_id]  array
     *          [id]     array ID характеристик
     *             [n]   int
     *          [img]    array изображения характеристик
     *             [n]   string
     *          [value]   array значение характеристики
     *             [n]   string
     */
    public static function getFeaturesImg_id($product_id = null, $selectable_only = true, $no_cache = false) {

        if ( !is_null($product_id) && !is_array($product_id) ){
            settype($product_id,'int');
        }
        if( $selectable_only ) {
            self::getFeatures( $product_id, self::SELECTABLE_ONLY, $no_cache);
        } else {
            self::getFeatures( $product_id, 0, $no_cache);
        }
        $img = array();
        foreach (self::$features as $f) {
            $f_id = $f['id'];
            $img[$f_id] = array('id' => array(),
                                'img' => array(),
                                'value' => array()
                                ); //даже если нет ни одной картинки, пусть будет пустой массив - чтобы не делать лишей проверки в шаблоне на существование массива.
            foreach ($f['values'] as $v_id => $v) {
                if( !is_null($v['img']) ) {
                    $img[$f_id]['id'][$v_id] = $v_id;
                    $img[$f_id]['img'][$v_id] = $v['img'];
                    $img[$f_id]['value'][$v_id] = $v['value'];
                }
            }
        }
        return $img;
    }

    /**
     * Возвращает массив содержащий пути к изображениям характеристик.
     * ключи массива характеристик - код характеристики
     * Основной хэлпер для вызова из шаблонов.
     * @param int $product_id || array $product
     * @param boolen $selectable_only
     * @param boolen $no_cache
     * @return array $img
     *      [feture_id]  array
     *          [id]     array ID характеристик
     *             [n]   int
     *          [img]    array изображения характеристик
     *             [n]   string
     *          [value]   array значение характеристики
     *             [n]   string
     */
    public static function getFeaturesImg_code($product_id = null, $selectable_only = true, $no_cache = false) {

        if ( !is_null($product_id) && !is_array($product_id) ){
            settype($product_id,'int');
        }
        if( $selectable_only ) {
            self::getFeatures( $product_id, self::SELECTABLE_ONLY, $no_cache);
        } else {
            self::getFeatures( $product_id, 0, $no_cache);
        }

        $img = array();
        foreach (self::$features as $f) {
            $f_code = $f['code'];
            $img[$f_code] = array('id' => array(),
                                'img' => array(),
                                'value' => array()
                                ); //даже если нет ни одной картинки, пусть будет пустой массив - чтобы не делать лишей проверки в шаблоне на существование массива.
            foreach ($f['values'] as $v_id => $v) { //дублируем все ключи значением характеристики
                if( !is_null($v['img']) ) {
                    $img[$f_code]['id'][$v_id] = $v_id;
                    $img[$f_code]['id'][$v['value']] = $v_id;
                    $img[$f_code]['img'][$v_id] = $v['img'];
                    $img[$f_code]['img'][$v['value']] = $v['img'];
                    $img[$f_code]['value'][$v_id] = $v['value'];
                    $img[$f_code]['value'][$v['value']] = $v['value'];
                }
            }
        }
        return $img;
    }

    /**
     * Это хелпер для плагина listfeatures. Ну и вообще для вызова из списков продуктов.
     * Важно! $product должен быть с массивом features(это делает вызов $features = $wa->shop->features($products) в шаблоне)
     * Он сильно облегчённый(для ускорения) и отдаёт только существующие изображения значений характеристик товара.
     * Через стандартный хэлпер getFeaturesImg_code время отдачи страницы в 3-4 раза увеличивается.
     *
     * @param array $product
     * @return array [
     *  'feature_code' => array[
     *          'id' => feature_value_id,
     *          'img'=> feature_img_url
     *      ]
     * ]
     */
    public static function getImg($product){
        if ( !is_array($product)){
            return false;
        }
        if (empty($product['features'])){
            return false;
        }
        if ( is_null( self::$IMG_DIR ) ) {
            self::$IMG_DIR = wa()->getDataPath('features', true, 'shop');
        }
        if ( is_null(self::$IMG_URL) ) {
            self::$IMG_URL = wa()->getDataUrl('features', true, 'shop');
        }
        if ( empty(self::$public_img_list) ) {
            self::$public_img_list = self::getFeaturesImgList();
        }
        self::$product_img_list = self::getProductFeaturesImgList( $product['id'] );
        $product_img_url = self::getProductImgPath($product['id'],true);

        if ( is_null(self::$all_features) ) {
            $f_model = new shopFeatureModel();
            foreach($f_model->getAll() as $f){
                self::$all_features[$f['code']]['id'] = $f['id'];
                self::$all_features[$f['code']]['type'] = str_replace('.', '_', $f['type']);
            }
        }
        unset($f);

        $images = array();
        foreach($product['features'] as $f_code=>$values){
            foreach($values as $v_id=>$v){
                $filename = self::$all_features[$f_code]['id']."_".$v_id."_".self::$all_features[$f_code]['type'];
                $img = null;
                if ( $real_filename = self::getImageifExist(self::$product_img_list, $filename) ) {
                    $img = $product_img_url.$real_filename;
                } else {
                    if( $real_filename = self::getImageifExist(self::$public_img_list, $filename) ) {
                        $img = self::$IMG_URL."/images/".$real_filename;
                    }
                }
                if ($img){
                    $images[$f_code][$v_id]['image'] = $img;
                    if (self::$all_features[$f_code]['type'] != 'color') {
                        $images[$f_code][$v_id]['value'] = $v; //значение характеристики
                    } else {
                        $images[$f_code][$v_id]['value'] = $v['value']; //название цвета
                    }
                }
            }
        }
        return $images;
    }

    /**
     * основной хэлпер для вывода во фронтенд массива с картинками услуг.
     * @param string $service_ids (comma is delimiter)
     * @return boolean
     */
    public static function getServices($service_ids = null) {

        if ( is_null(self::$IMG_URL) ) {
            self::$IMG_URL = wa()->getDataUrl('features', true, 'shop');
        }
        $service_model = new shopServiceModel();
        $service_variant = new shopServiceVariantsModel();
        if ( is_null($service_ids) ){
            $ss = $service_model->getAll();
        } else {
            $s_ids = array();
            foreach(explode(',',$service_ids) as $s_id){
                $s_ids[] = (int) $s_id;
            }
            $ss = $service_model->getByField('id', $s_ids, true);
        }

        $service_images = self::getServicesImgList( ifset($s_ids, null) );
        $services = array();
        foreach($ss as $service){
            $s_id = $service['id'];
            $services[$s_id] = $service;
            //$services[$s_id]['variants'] = $service_variant->getByField('service_id', $s_id, true);
            $variants = $service_variant->get($s_id);
            foreach($variants as $key=>$variant){
                $services[$s_id]['variants'][$variant['id']] = $variant;
            }
            $services[$s_id]['images_exists'] = false;
            foreach($services[$s_id]['variants'] as $key=>$variant) {
                $filename = $s_id."_".$variant['id'];
                $real_file = false;
                if (!empty($service_images[$s_id]) && is_array($service_images[$s_id]) && count($service_images[$s_id]) > 0){
                    $real_file = self::getImageifExist( $service_images[$s_id], $filename );
                }
                if($real_file){
                    $services[$s_id]['variants'][$key]['image'] = self::$IMG_URL.'/services/'.$s_id.'/'.$real_file;;
                    if ( $services[$s_id]['images_exists'] == false ){
                        $services[$s_id]['images_exists'] = true;
                    }
                }
            }
        }
        return $services;
    }

    /**
     * Возвращает пути ко всем найденым изображениям общих характеристик.
     * Названия файлов картинок - исключительно цифры, нижнее подчеркивание и английские названия
     * типов харатекристик(double,varchar,color,text,range,dimension).
     * Поэтому используем scandir(он кэшируется на уровне ОС).
     * @return array
     */
    public static function getFeaturesImgList() {
        if ( is_null( self::$IMG_DIR ) ) {
            self::$IMG_DIR = wa()->getDataPath('features', true, 'shop');
        }
        $filelist = scandir(self::$IMG_DIR.'/images');
        if ( !$filelist ) {
            $filelist = array(); //если нет такой директории, возвращаем пустой массив
            return $filelist;
        }
        $filelist = array_diff( $filelist, array('..', '.') );
        return $filelist;
    }

    /**
     * Возвращает массив содержащий пути к изорбражениям характеристик конкретного товара
     * Названия файлов картинок - исключительно цифры, нижнее подчеркивание и английские названия
     * типов харатекристик(double,varchar,color,text,range,dimension).
     * Поэтому используем scandir(он кэшируется на уровне ОС).
     * @param int $product_id
     * @return array|boolean
     */
    public static function getProductFeaturesImgList( $product_id = null) {
        if ( ifset($product_id) ) {

            if ( !is_int($product_id) ) { settype($product_id,'int'); }

            $filelist = scandir(self::getProductImgPath($product_id));
            if ( !$filelist) {
                $filelist = array(); //если нет такой директории, возвращаем пустой массив
                return $filelist;
            }
            $filelist = array_diff( $filelist, array('..', '.') );
        } else {
            $filelist = array();
        }
        return $filelist;
    }

    /**
     * Это старый метод, вставлен костыль для id > 10000
     * Возвращает путь к директории изображений характеристик конкретного продукта
     * @param int $product_id
     * @param boolen $url какой путь вернуть. false - абсолютный, true -относительный
     * @return string
     */
    public static function getProductImgPath( $product_id, $url = false) {

        if ( !is_int($product_id) ) { settype($product_id,'int'); }
        if ( !is_bool($url) ) { settype($url,'bool'); }

        $str = str_pad( $product_id, 4, '0', STR_PAD_LEFT );

        $path =  'features/products/'.substr($str, -2).'/'.substr($str, -4, 2)."/$product_id";

        if (!$url) {
            $fullpath = wa()->getDataPath($path, true, 'shop')."/";
        } else {
            $fullpath = wa()->getDataUrl($path, true, 'shop')."/";
        }
        return $fullpath;
    }

    /**
     * Удаление папки c изображениями.
     * @param string $dir
     * @return boolean
     */
    public function delProductFeaturesImages($dir) {
        $uninstall_errors = array();
        if (!file_exists($dir)) {
            return true;
        }

        if (!is_dir($dir)) {
            return @unlink($dir);
        }
        foreach (scandir($dir) as $item) {
            if ($item == '.' || $item == '..') {
                continue;
            }
            if (!$this->delProductFeaturesImages($dir . DIRECTORY_SEPARATOR . $item)) {
                waLog::log("Cant remove dir $dir/$item", $file='error.log');
                $uninstall_errors[] = "Cant remove dir $dir/$item";
            }
        }
        if ( ! @rmdir($dir) ) {
            waLog::log("Cant remove dir $dir", $file='error.log');
            $uninstall_errors[] = "Cant remove dir $dir";
        }
        return empty($uninstall_errors) ? true : false;
    }

    /**
     * Возвращает путь к папке изображений услуг.
     * @return string
     */
    public static function getServicesImgPath() {
        if ( is_null( self::$IMG_DIR ) ) {
            self::$IMG_DIR = wa()->getDataPath('features', true, 'shop');
        }
        $dir = self::$IMG_DIR.'/services';
        return $dir;
    }

    /**
     * Возвращает пути ко всем найденым изображениям услуг.
     * @return array
     */
    public static function getServicesImgList($s_ids = null) {
        if ( is_null( self::$IMG_DIR ) ) {
            self::$IMG_DIR = wa()->getDataPath('features', true, 'shop');
        }

        if ( !is_dir(self::$IMG_DIR.'/services') ) {
            return array();
        }

        $filelist = array();
        if ( !is_null($s_ids) ){
            //только заданные услуги
            foreach($s_ids as $srv_id){
                if (!is_dir(self::$IMG_DIR.'/services/'.$srv_id) ){
                    continue;
                }
                foreach(glob(self::$IMG_DIR.'/services/'.$srv_id."/*", GLOB_NOSORT) as $img){
                    $filelist[$srv_id][] = $img;
                }
            }
        } else {
            //все услуги
            foreach(glob(self::$IMG_DIR.'/services/*', GLOB_ONLYDIR) as $srv_subdir) {
                $srv_id = (int) basename ($srv_subdir);
                foreach(glob($srv_subdir."/*", GLOB_NOSORT) as $img){
                    $filelist[$srv_id][] = $img;
                }
            }
        }
        return $filelist;
    }

    /**
     * проверка существования изображения.
     * @param type $images_array
     * @param type $filename string
     * @return boolean
     */
    public static function getImageifExist(&$images_array, $filename) {
        foreach($images_array as $file) {
            $img_basename = strtolower(pathinfo($file, PATHINFO_FILENAME));
            if($filename == $img_basename){
                return basename($file);
            }
        }
        return false;
    }


    /**
     * Этот хэлпер добавился в v1.2.
     * Универсальный хэлпер для получения html-кода картинки конкретного значения характеристики товара.
     * Массива характерстик с картинками запрашивается для товара один раз и потом кэшируется в статике. Проверка идёт по id-товара. если поменялся - запрвшиваем снова.
     * @param int $pid
     * @param int $fid
     * @param int,string $vid
     * @param int $by_value 0 или 1. Это для одиночного значения характеристики в виде строки(обычно это "Выбор значения из списка (select)").
     * @param string $class
     * @return string
     */
    public static function getImgHtml($pid = null, $fid = null, $vid = null, $by_value = false, $class = 'alaali-img'){
        if ( !is_null($pid) && !is_null($fid) && !is_null($vid) ) {

            if (is_null(self::$features_images) || self::$product_id != $pid){
                self::$product_id = $pid;
                self::$features_images = self::getFeaturesImg($pid, false, true);
            }

            if( !$by_value && !empty(self::$features_images[$fid]) && in_array($vid, self::$features_images[$fid]['id']) ){
                return "<img src='".self::$features_images[$fid]['img'][$vid]."' title='".self::$features_images[$fid]['value'][$vid]."' class='".$class."'>";
            }

            if ( $by_value && in_array($vid, self::$features_images[$fid]['value']) ) {
                $vid = key(self::$features_images[$fid]['value']);
                return "<img src='".self::$features_images[$fid]['img'][$vid]."' title='".self::$features_images[$fid]['value'][$vid]."' class='".$class."'>";
            }
        }
        return false;
    }

    /**
     * Этот хэлпер добавился в v1.2.
     * Используется, например, для вывода в фильтре товаров.
     * Получение картинок идёт через скан директории с картинками, а не через перебор массива характеристик. Это сильно убыстряет работу.
     * Картинки уже обёрнуты в img-тэг
     * Включение параметра title при большом кол-ве характеристик и значений добавит тормозов.
     * @param string $class название css-класса
     * @param bool $keyiscode ключи массива изображений - код характеристики(по умолчанию - id характеристик)
     * @param bool $settitle добавлять title на картинку
     * @return array
     */
    public static function getCommon($class = "alaali", $keyiscode = false, $settitle = false){
        $IMG_DIR = wa()->getDataPath('features/images/', true, 'shop');
        $IMG_URL = wa()->getDataUrl('features/images/', true, 'shop');

        $allimages = glob($IMG_DIR."*", GLOB_NOSORT);
        $images = array();

        if ($settitle || $keyiscode){
            $features_model = new shopFeatureModel();
            $features = $features_model->select("*")->where("selectable=1")->order('id')->fetchAll('id');
        }

        foreach($allimages as $img){
            $filename = basename($img);
            $parts = explode('_',$filename);
            if ($parts[0] && $parts[1] && is_numeric($parts[0]) && is_numeric($parts[1]) ) {
                $fid = $parts[0];
                $vid = $parts[1];
                if (empty($images[$fid][$vid])) {
                    if ($settitle && !empty($features[$fid])){ //возможно картинка есть, а характеристики нет(хуков на удление характеристик нет, поэтому изображения сохраняются)
                        $values = $features_model->getFeatureValues($features[$fid]);
                        if( empty($values[$vid])) {
                            $html = "<img src='".$IMG_URL.$filename." class='".$class."'>";
                        } else {
                            $html = "<img src='".$IMG_URL.$filename."' title='". strip_tags($values[$vid]) . "' class='".$class."'>";
                        }
                    } else {
                        $html = "<img src='".$IMG_URL.$filename."' class='".$class."'>";
                    }
                    if ($keyiscode && !empty($features[$fid])){
                        $images[$features[$fid]["code"]][$vid] = $html;
                    } else {
                        $images[$fid][$vid] = $html;
                    }
                }
            }
        }
        return $images;
    }
}
