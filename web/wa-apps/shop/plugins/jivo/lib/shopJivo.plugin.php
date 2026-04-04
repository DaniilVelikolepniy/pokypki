<?php

class shopJivoPlugin extends shopPlugin
{
    public function frontendHead()
    {
        if (!$this->getSettings('show_plugin') || $this->getSettings('hide_in_mobile')==1 && waRequest::isMobile()){
            return;            
        }        
        $head = "\n<!-- JivoChat Plugin -->\n";
        $head .= $this->getCustomWidget();        
            $code = $this->getSettings('code');
            if (!empty($code)) {
                $head .= $code;
            } else {
                $head .= '<script>alert("'._wp('JivoChat code is not set').'.\n'._wp('Add JivoChat code in the plugin settings').'.");</script>';
            }        
        $head .= "\n<!-- JivoChat Plugin -->\n";
        return $head;
    }

    public function getCustomWidget() 
    {
        if (!$this->getSettings('show_plugin') || ($this->getSettings('custom_widget_pos') == 0) || ($this->getSettings('custom_widget_pos') > 0 && waRequest::isMobile()) || ($this->getSettings('hide_in_mobile') && waRequest::isMobile())) {
            return '';
        }        
        $head = '<link href="'.$this->getPluginStaticUrl().'css/jivosite.css" rel="stylesheet">';
        $head .= '<!--[if IE 8]><link href="'.$this->getPluginStaticUrl().'css/jivoie8.css" rel="stylesheet"><![endif]-->';
        $head .= '<script src="'.$this->getPluginStaticUrl().'js/jivosite.js"></script>';
        $custom_widget_settings = array(
            'custom_widget_pos' => (int) $this->getSettings('custom_widget_pos'),
            'custom_widget_online_text' => $this->getSettings('custom_widget_online_text'),
            'custom_widget_offline_text' => $this->getSettings('custom_widget_offline_text'),
            'custom_widget_bg_color' => $this->getSettings('custom_widget_bg_color'),
            'custom_widget_font_color' => $this->getSettings('custom_widget_font_color'),
        ); 
        $head .= '<script>var jivo_custom_widget_settings = '.json_encode($custom_widget_settings).'</script>';
        return $head;
    }
   
    public function textFilter($text = '')
    {
        return htmlspecialchars(substr(strip_tags($text), 0, 255), ENT_QUOTES, 'UTF-8');
    } 
    
}
