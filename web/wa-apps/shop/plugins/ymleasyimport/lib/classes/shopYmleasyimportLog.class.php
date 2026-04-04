<?php

/**
 * Запись логов
 */
class shopYmleasyimportLog
{
    public static function log_error_exception($id, Exception $e) {
        $errcode = $e->getCode(); $errmsg = $e->getMessage(); $errfile = $e->getFile(); $errline = $e->getLine();
        self::log_error($id, $errcode, $errmsg, $errfile, $errline );
        return "<i class=\"icon16 no\"></i>Ошибка импорта: $errmsg = $errfile = $errline";
    }    
    
    public static function get_logtext($id) {

        $dir = wa()->getConfig()->getPath('log').'/shop/plugins/ymleasyimport/';
        $fn = $dir.'ymleasyimport_'.md5($id).'.log';  

        if (file_exists($fn)) {
            $fd = fopen($fn, "r");
            $contents = fread($fd, filesize($fn));
            $contents = str_replace("\r\n","<br>",$contents);
            fclose($fd);
        }
        else
            $contents = 'Нет данных';
        
        return $contents;
    }
    
    public static function log_delete($id) {
        
        $dir = wa()->getConfig()->getPath('log').'/shop/plugins/ymleasyimport/';
        $fn = $dir.'ymleasyimport_'.md5($id).'.log';  
        waFiles::delete($fn, true);
    }

    public static function log_info($id, $text, $caption = '') {
        if (!$caption) { $caption = 'i'; }
        self::log_error($id, $caption, $text, '', '');
    }
    
    public static function log_error($id, $errno, $errmsg, $filename, $linenum) {
        
        $fn = 'shop/plugins/ymleasyimport/ymleasyimport_'.md5($id).'.log';  
        
        $filename = str_replace($_SERVER['DOCUMENT_ROOT'], '', $filename);
        $err = "[$errno] $errmsg";
        if ($filename != '') $err.= " = $filename";
        if ($linenum != '') $err.= " = $linenum";
        $err.= "\r\n";
            
        waLog::log($err, $fn);
    }
    
}    