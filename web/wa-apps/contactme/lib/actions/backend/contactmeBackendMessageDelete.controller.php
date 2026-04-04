<?php 

class contactmeBackendMessageDeleteController extends waJsonController
{
	public function execute()
	{   
        
        $message_id = waRequest::post('message_id', 0, 'int');
        $message_model = new contactmeMessageModel();
        
        $message_model->updateById($message_id, ['status' => 'deleted']);
    
    }
}