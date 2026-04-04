<?php 

class contactmeBackendProfileAction extends waViewAction
{	
	public function execute()
	{
        
        
    	$id = waRequest::get('id', 0, 'int');
        $profile = $this->getConfig()->getProfile($id); 
        $field_types = $this->getConfig()->getFieldTypes(); 
		
        $this->view->assign('profile', $profile);
        $this->view->assign('field_types', $field_types);
        
	
	}
}