<?php 

class contactmeBackendAction extends waViewAction
{	

    private $app_id='contactme';
    
	public function execute()
	{
        
		$profile_model = new contactmeProfileModel();
        $profiles = $profile_model->getAll('id');
        
        $app = wa($this->app_id);
        $app_version = $app->getVersion();
        $app_version = explode('.', $app_version);
        array_map(function($key) use (&$app_version){
            if ($key > 2) { unset($app_version[$key]);}
        },array_keys($app_version));
        $app_version = implode('.', $app_version);
        $app_url = wa()->getAppStaticUrl($this->app_id);
        
        $store_app_url = "https://www.webasyst.ru/store/app/contactme/";
        //link dictionary
        $help_panel_dict = [
            _w("Report a bug / Suggest an improvement") => "https://welldi.ru/podderzhka/",
            _w("Write a review") => $store_app_url . "reviews/",
            _w("Instructions") => $store_app_url . "instruktsii/",
        ];
        $this->view->assign('plugin_version', $app_version);
        $this->view->assign('plugin_url', $app_url);
        $this->view->assign('help_panel_dict', $help_panel_dict);

        
        $this->view->assign('profiles', $profiles);
        
	}
}