<?php 

class contactmeBackendProfileAddController extends waJsonController
{
	public function execute()
	{        

        
        $name = waRequest::post('name', _w('Noname'), 'string');
        
        $model = new contactmeProfileModel();
        $id = $model->insert(['name' => $name]);
        if ($id > 0) {
            $default_data = $this->getConfig()->getDefaultData();
            $data_model = new contactmeDataModel();
            foreach ($default_data as $key=>$value) {
                $data_model -> insert(['profile_id' => $id, 'name' => $key, 'value' => $value], 2);
            }
            $url = './#profile/'.$id;
        } else {
            $url = './';
        }
        
        $this->redirect($url);

	}
    
}