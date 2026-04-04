<?php

/*
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */

/**
 * перенос изображений характерисnик товара в "правильное" место
 * ./23/45/xxx.jpg -> ./23/45/4523/xxx.jpg
 */
try {
    $path = wa('shop')->getDataPath('features/products', true);
    if( file_exists($path) ) {
        $lvl1_subs = scandir($path);
        if(!$lvl1_subs)
        {
            throw new waException("Alaali update(1.0.8).Can't open dir: ".$path);
        }
        $lvl1_subs = array_diff( $lvl1_subs, array('..', '.') );
        if ( count($lvl1_subs) > 0) {
            foreach ($lvl1_subs as $sub1) {
                $path1 = $path.'/'.$sub1;
                $lvl2_subs = scandir($path1);
                if(!$lvl2_subs)
                {
                    throw new waException("Alaali update(1.0.8).Can't open dir: ".$path1);
                }
                $lvl2_subs = array_diff( $lvl2_subs, array('..', '.') );
                foreach($lvl2_subs as $sub2) {
                    $path2 = $path1.'/'.$sub2;
                    $filelist = scandir($path2);
                    if(!$filelist)
                    {
                        throw new waException("Alaali update(1.0.8).Can't open dir: ".$path2);
                    }
                    $filelist = array_diff( $filelist, array('..', '.') );
                    if( !empty($filelist) ) {
                        $product_id = "$sub2"."$sub1";
                        settype($product_id,'int');
                        $path3 = $path2."/".$product_id;
                        if ( ! file_exists($path3) && ! mkdir($path3, 0775, true) )
                        {
                            throw new waException("Alaali update(1.0.8).Can't create dir: ".$path3);
                        }
                        foreach ($filelist as $img_file) {
                            $old=$path2."/".$img_file;
                            if( is_file($old) ) {
                                $new=$path3."/".$img_file;
                                $res = rename($old, $new);
                                if ( $res == false ) {
                                    throw new waException("Alaali update(1.0.8).Can't move file $old to $new");
                                }
                            }
                        }
                    }
                }
            }
        }
    }
} catch (waException $e) {
    echo $e->getMessage();
}
