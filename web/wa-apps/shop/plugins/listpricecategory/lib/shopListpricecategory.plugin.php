<?php
class shopListpricecategoryPlugin extends shopPlugin
{

    public function backendProducts()
    {
		$key = array('shop', 'listpricecategory');
        $app_settings_model = new waAppSettingsModel();


        $show_correct_price_menu_item = $app_settings_model->get($key, 'show_correct_price_menu_item', 0);
		
        $view = wa()->getView();
        $category_id=waRequest::get('category_id','');
        $view->assign('category_id',$category_id);
		$view->assign('show_correct_price_menu_item',$show_correct_price_menu_item);
        if($category_id) {
            return array(
                'title_suffix' => $view->fetch($this->path.'/templates/CategoryListPriceSetDialog.html')
            );
        }
    }
 
}

