<?php

/**
 * Обработка цены
 */
class shopYmleasyimportCalcPrice
{

    public static function get_default_calcprice()
    {
        $res = 
'/* 
    наименования тэгов YML соответствуют наименованиям переменных, которые можно использовать в скрипте,
    например, если в YML есть тэг <price>, то его значение можно получить через $price или $data["price"].
    доступны стандартные математические операции: +, -, /, *, >, <, >=, <=, (), == равно, != неравно,
    логические операции: && и, || или, ! не, empty() проверка на пустое значение, = присвоить значение.
    Чтобы увидеть список всех доступных переменных - запустите импорт в "режиме отладки" и посмотрите лог
*/
$result = $price;     /* цена */
$resultold = 0;       /* зачеркнутая цена */
$resultpurchase = 0;  /* закупочная цена */

/*  
    пример - если задана старая цена, и она больше текущей, то присваиваем текущей цене значение старой, умноженной на 0.8
    if (($priceold) && ($priceold > $price)) { $result = $priceold * 0.8; } 
*/';
    
        return $res;        
    }
    
    public static function execute(&$data, &$outvalue, $pricetype = 1) {
        
        $result = true;
        $error = '';
        $outvalue = '';
        
        foreach ($data as $i => $v) {
            $data[$i] = str_replace('\'','"', $v);
        }
        
        $calcprice = $data['calcprice']; unset($data['calcprice']);
        if (!isset($data['price'])) { $data['price'] = '0'; }

        $descriptorspec = array(
           0 => array("pipe", "r"), // stdin это канал, из которого потомок будет читать
           1 => array("pipe", "w"), // stdout это канал, в который потомок будет записывать
           2 => array("pipe", "w"), // stderr это файл для записи
        );
        
        $php_content_header = '$data=unserialize(\''.serialize($data).'\'); ';
        foreach ($data as $key => $value) {
            $php_content_header .= '$'.$key.'=$data[\''.$key.'\']; ';
        }
        $php_content_header .= '$result=0; $resultold=0; $resultpurchase=0; ';
        

        $pipes = array();
        
        try
        {            
            $process = proc_open(PHP_BINDIR.'/php ', $descriptorspec, $pipes);
        }
        catch (Exception $e) {
            $outvalue = 'Ошибка запуска proc_open: '.$e->GetMessage();
            return false;
        }

        // возвращаем результат в зависимости от типа цены
        if ($pricetype == 1) $php_content_footer = 'echo $result;';         // цена
        if ($pricetype == 2) $php_content_footer = 'echo $resultold;';      // зачеркнутая цена
        if ($pricetype == 3) $php_content_footer = 'echo $resultpurchase;'; // закупочная цена
        $php_content = '<?php   '.$php_content_header.'   '.$calcprice.'   '.$php_content_footer.'   ?>';
        
        if (is_resource($process)) {
            
            fwrite($pipes[0], $php_content); 
            fclose($pipes[0]); 
            
            while(!feof($pipes[1])) { 
                $outvalue .= fgets($pipes[1], 1024); 
            }
            while(!feof($pipes[2])) { 
                $error .= fgets($pipes[2], 1024); 
            }

            fclose($pipes[1]); 
            fclose($pipes[2]);
            proc_close($process);
        }
        
        if ($error) {
            $outvalue = $error;
            return false;
        }
        else {
            $outvalue = $outvalue;
            return true;
        }    
    }
}    