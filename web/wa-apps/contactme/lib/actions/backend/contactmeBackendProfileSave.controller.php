<?php 

class contactmeBackendProfileSaveController extends waJsonController
{
	public function execute()
	{        

        
        $data = waRequest::post();
        $profile_id = 0;
        if (isset($data['profile_id'])) {
            $profile_id = $data['profile_id'];
            unset($data['profile_id']);
        }
        if (isset($data['_csrf'])) {
            unset($data['_csrf']);
        }
        if (isset($data['name'])) {
            $name = $data['name'];
            unset($data['name']);
        }
        
        if (!isset($data['round'])) {
            $data['round'] = 0;
        }
        if (!isset($data['rotate'])) {
            $data['rotate'] = 0;
        }
        if (!isset($data['on'])) {
            $data['on'] = 0;
        }
        if (!isset($data['send'])) {
            $data['send'] = 0;
        }
        if (!isset($data['captcha'])) {
            $data['captcha'] = 0;
        }
        
        $profile_model = new contactmeProfileModel();
        $data_model = new contactmeDataModel();
        
    	$profile_model->updateById($profile_id, ['name'=>$name], 'IGNORE');
        $data_model->deleteByField("profile_id", $profile_id);
        if (!empty($data)) {
            foreach($data as $key=>$value) {
                $data_model->insert(['profile_id' => $profile_id, 'name' =>$key, 'value' => $value], 1);
            }
        }

	}
    
}