<?php

class shopListpricecategoryPluginBackendSetListPriceController extends waJsonController
{
    public function execute()
    {
        $category_id = waRequest::post('category_id',0);
        $listprice_mode = waRequest::post('listprice_mode','clear');
        $listprice_percent_value = waRequest::post('listprice_percent_value',0);
        $listprice_real_percent_value = waRequest::post('listprice_real_percent_value',0);
        $listprice_fixed_value = waRequest::post('listprice_fixed_value',0);
        
        
        $key = array('shop', 'listpricecategory');
        $app_settings_model = new waAppSettingsModel();
        $round_decimal=$app_settings_model->get($key, 'round_decimal', 0);
        $products_count=$app_settings_model->get($key, 'products_count', 50);
        
        
        
        $productModel= new shopProductModel();
        $productSkuModel= new shopProductSkusModel();
		
        $ids=array();

        if ($category_id > 0) {
                $productsCollection=new shopProductsCollection('category/'.$category_id);
                $ids = array_keys($productsCollection->getProducts('*',0,$products_count));
                foreach($ids as $product_id) {
                    
                    
                    if ($listprice_mode == 'percent') {
                        $skus=$productSkuModel->getByField('product_id', $product_id, true);
                        foreach ($skus as $sku) {
                            $new_compare_price=0;
                            $price=$sku['price'];
                            if ((100-$listprice_percent_value) > 0) {
                                $new_compare_price=round($price/(100-$listprice_percent_value)*100,$round_decimal);        
                            }
                            $productSkuModel->updateById($sku['id'], array('compare_price'=>$new_compare_price));
                        }
                        
                        $product=$productModel->getById($product_id);
                        $new_compare_price=0;
                        $price=$product['price'];
                        if ((100-$listprice_percent_value) > 0) {
                            $new_compare_price=round($price/(100-$listprice_percent_value)*100,$round_decimal);        
                        }
                        $productModel->updateById($product['id'], array('compare_price'=>$new_compare_price));
                        
                        
                        
                    } else if ($listprice_mode == 'real_percent') {
                        $skus=$productSkuModel->getByField('product_id', $product_id, true);
                        foreach ($skus as $sku) {
                            $new_price=0;
                            $price=$sku['price'];
                            if ((100-$listprice_percent_value) > 0) {
                                $new_price=round($price*$listprice_real_percent_value/100,$round_decimal); 
                                $new_price=round($price-$new_price,$round_decimal);      
                            }
                            $productSkuModel->updateById($sku['id'], array('price'=>$new_price));
                            $productSkuModel->updateById($sku['id'], array('compare_price'=>$price));
                        }
                       
                        $product=$productModel->getById($product_id);
                        $new_price=0;
                        $price=$product['price'];
                        
                        if ((100-$listprice_percent_value) > 0) {
                            $new_price=round($price*$listprice_real_percent_value/100,$round_decimal); 
                            $new_price=round($price-$new_price,$round_decimal);
                        }
                        $productModel->updateById($product['id'], array('price'=>$new_price));
                        $productModel->updateById($product['id'], array('compare_price'=>$price));
                        
                       
                    } else if ($listprice_mode == 'fixed') {

                        $productModel->updateById($product_id, array('compare_price'=>$listprice_fixed_value));
                        $productSkuModel->updateByField('product_id', $product_id, array('compare_price'=>$listprice_fixed_value));
                        
                   
                     
                    } else if ($listprice_mode == 'return_price') {
                        $skus=$productSkuModel->getByField('product_id', $product_id, true);
                        foreach ($skus as $sku) {
                            $price=$sku['compare_price'];
                            $compare_price=0;
                            $productSkuModel->updateById($sku['id'], array('price'=>$price));
                            $productSkuModel->updateById($sku['id'], array('compare_price'=>$compare_price));
							$productModel->correct($product_id);
                        }
                    } else if ($listprice_mode == 'correct_price') {
                    	$productModel->correct($product_id);
                    }else {
                       
                        $productModel->updateById($product_id, array('compare_price'=>0));
                        $productSkuModel->updateByField('product_id', $product_id, array('compare_price'=>0));
                    }
                    
                }
        }
			
        
		
        
    }
}