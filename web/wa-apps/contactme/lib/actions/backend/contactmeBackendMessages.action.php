<?php 

class contactmeBackendMessagesAction extends waViewAction
{	
	public function execute()
	{
        
        $limit_by_page = 30;
        $page = waRequest::post('page', 1, 'int');
        
        if (!$page) {
            $page = 1;
        }
        
        $message_model = new contactmeMessageModel();
        
        $start = ($page - 1)*$limit_by_page;
        $sql = "select m.*, p.name as profile_name from ".$message_model->getTableName()." m, contactme_profile p where p.id=m.profile_id and m.status <> 'deleted' order by m.create_datetime desc limit $start, $limit_by_page";
        $messages = $message_model->query($sql)->fetchAll('id');
        
        foreach ($messages as &$m) {
            $m['contact'] = [];
            if ($m['contact_id'] > 0) {
                $contact = new waContact($m['contact_id']);
                $m['contact']['name'] = $contact->getName();
                $m['contact']['photo_url'] = $contact->getPhoto('24');
                
            }
        }
        unset($m);
        
        $sql = "select count(*) as c from ".$message_model->getTableName()." where status <> 'deleted'";
        $count = $message_model->query($sql)->fetchField('c');
    	
        $this->view->assign('messages', $messages);
        $this->view->assign('page', $page);
        $this->view->assign('count', $count);
        $this->view->assign('pages_count', ceil($count/$limit_by_page));
        
	
	}
}