<?php
  
class contactmeViewHelper extends waAppViewHelper
{

    private $settings = array();
    private $fields = array();
    
    
    public function init() {
        
        return "";
        
    }
    
    public function display($profile_id=0) {
        
        $html = "";
        
        if ($profile_id > 0) {
            $contactme = wa('contactme');
            $profile = $contactme->getConfig()->getProfile($profile_id, true);
            
            if (!empty($profile) and $profile['data']['on'] > 0) {
                
                $profile['data']['css'] = '{literal}'.$profile['data']['css'].'{/literal}';
                
                $id =  uniqid($profile_id."_", false);
                $view = $contactme->getView();
                $view->assign('id', $id);
                $view->assign('contactme_profile_id', $profile_id);
                $view->assign('contactme_fields', $profile['fields']);
                $view->assign('contactme_path', wa()->getAppStaticUrl('contactme'));
                $view->assign('contactme_data', $profile['data']);
                $view->assign('contactme_version', $contactme->getVersion());
                $view->assign('current_page_name', $this->getCurrentPage());
                $view->assign('contactme_incorrect_message', _w('Incorrect value'));
                if (empty($profile['data']['sending_url'])) {
                    $view->assign('contactme_send_path', wa()->getRouteUrl('contactme/send'));
                } else {
                    $view->assign('contactme_send_path', $profile['data']['sending_url']);
                }
                $html = $view->fetch('templates/actions/frontend/Default.html');
            
            
                
                if ($profile['data']["placing"] == 'helper') {
                    $html .= "<a class='contactme-helper-button  btn btn-small btn-dark-gray' tabindex='0' id='contactme-$profile_id' data-id='contactme_$id'>".$profile["data"]["button"]."</a>";
                }
            }
            
            
        }
        return $html;
        
    }
    
    
    public function form($profile_id=0) {
        
        $html = "";
        
        if ($profile_id > 0) {
            $contactme = wa('contactme');
            $profile = $contactme->getConfig()->getProfile($profile_id, true);
            
            if (!empty($profile) and $profile['data']['on'] > 0) {
                
                $profile['data']['css'] = '{literal}'.$profile['data']['css'].'{/literal}';
                
                $id =  uniqid($profile_id."_", false);
                $view = $contactme->getView();
                $view->assign('id', $id);
                $view->assign('contactme_profile_id', $profile_id);
                $view->assign('contactme_fields', $profile['fields']);
                $view->assign('contactme_path', wa()->getAppStaticUrl('contactme'));
                $view->assign('contactme_data', $profile['data']);
                $view->assign('contactme_version', $contactme->getVersion());
                $view->assign('current_page_name', $this->getCurrentPage());
                $view->assign('contactme_incorrect_message', _w('Incorrect value'));
                if (empty($profile['data']['sending_url'])) {
                    $view->assign('contactme_send_path', wa()->getRouteUrl('contactme/send'));
                } else {
                    $view->assign('contactme_send_path', $profile['data']['sending_url']);
                }
                $html = $view->fetch('templates/actions/frontend/Form.html');
            
            }
            
            
        }
        return $html;
        
    }
    
    public function getCurrentPage() 
    {
        $page_name = wa()->getResponse()->getTitle();
        if ($product = wa()->getView()->getVars('product')) {
            if (isset($product['name'])) {
                $page_name = $product['name'];
            }
        } elseif ($category = wa()->getView()->getVars('category')) {
            if (isset($category['name'])) {
                $page_name = $category['name'];
            }
        } elseif ($post = wa()->getView()->getVars('post')) {
            if (isset($post['title'])) {
                $page_name = $post['title'];
            }
        } elseif ($page = wa()->getView()->getVars('page')) {
            if (isset($page['name'])) {
                $page_name = $page['name'];
            }
        }
        return $page_name;
    }
    
    
      
}