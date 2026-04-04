<?php 

class contactmeBackendFieldsSaveController extends waJsonController
{
	public function execute()
	{        

        $fields =  waRequest::post('fields', [], 'array');
        $profile_id = waRequest::post('profile_id', 0, 'int');
        
        if ($profile_id > 0) {
            
            $fields_model = new contactmeFieldsModel();
            $fields_model->deleteByField('profile_id', $profile_id);
            
            if (!empty($fields)) {
                foreach ($fields as $f) {
                    $f['profile_id'] = $profile_id;
                    $fields_model->insert($f, 1);
                }
            }
        }
        

	}
    
}