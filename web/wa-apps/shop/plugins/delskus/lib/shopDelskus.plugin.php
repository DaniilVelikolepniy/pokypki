<?php

/**
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */

class shopDelskusPlugin extends shopPlugin {

    public function backendProduct($param) {
        if($param->checkRights()){
            $plugin_url = wa()->getPlugin('delskus')->getPluginStaticUrl();
            $root_url = wa()->getAppPath();
            $smarty = new waPluginsActions();
            $show_bottom_buttons = false;
            if ( count($param['data']['skus']) > 20 ) {
                $show_bottom_buttons = true;
            }
            $toolbar_section = $smarty->display(
                                array('plugin_url'=>$plugin_url, 'show_bottom_buttons' => $show_bottom_buttons),
                                $root_url."/plugins/delskus/templates/actions/backendDelskus.html", true
                            );
            if ($param['data']['id'] != "new") {
                return ( array( 'toolbar_section' => $toolbar_section ));
            }
        }
        return false;
    }
}
