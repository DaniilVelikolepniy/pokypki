<?php 

class contactmeBackendMessageAction extends waViewAction
{	
	public function execute()
	{
        
        
        $message_id = waRequest::get('message_id', 0, 'int');
        
        if ($message_id > 0) {
            
            $message_model = new contactmeMessageModel();
            //$message = $message_model->getById($message_id);
            $sql = "select m.*, p.name as profile_name from ".$message_model->getTableName()." m, contactme_profile p where p.id=m.profile_id and m.id=i:message_id";
            $message = $message_model->query($sql, array('message_id' => $message_id))->fetch();
            
        } 
        if (!empty($message)) {
            $path = wa()->getDataUrl('files/', true, 'contactme', true);
            
            $message_values_model = new contactmeMessageValuesModel();
            $message['values'] = $message_values_model->getByField('message_id', $message_id, true);
            
            if (!empty($message['values'])) {
                foreach ($message['values'] as &$v) {
                    if ($v['field_type'] == 'file') {
                        $v['download_url'] = $path.$v['value'];
                    }
                }
                unset($v);
            }
        
        
            $message['contact'] = [];
            if ($message['contact_id'] > 0) {
                $contact = new waContact($message['contact_id']);
                $message['contact']['name'] = $contact->getName();
                $message['contact']['photo_url'] = $contact->getPhoto('24');
                
            }
            
            $message_model->updateById($message_id, ['status' => 'read']);
        }
        
        
        $this->view->assign('message', $message);
        
        
	
	}
}