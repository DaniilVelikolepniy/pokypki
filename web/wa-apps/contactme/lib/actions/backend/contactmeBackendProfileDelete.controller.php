<?php 

class contactmeBackendProfileDeleteController extends waJsonController
{
	public function execute()
	{   
        
        $profile_id = waRequest::post('profile_id', 0, 'int');
        $profile_model = new contactmeProfileModel();
        $fields_model = new contactmeFieldsModel();
        $data_model = new contactmeDataModel();
        
        if ($profile_id > 0) {
            $profile_model->deleteById($profile_id);
            $fields_model->deleteByField('profile_id', $profile_id);
            $data_model->deleteByField('profile_id', $profile_id);
        }
    
    
    }
}