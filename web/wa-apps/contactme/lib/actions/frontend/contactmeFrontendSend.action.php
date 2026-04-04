<?php

class contactmeFrontendSendAction extends waViewAction
{

    public function execute()
    {
        
        $req_error = 0;
        $file_error = 0;
        $profile = [];

        $profile_id = waRequest::post('profile_id', 0, 'int');
        $form_id = waRequest::post('form_id', '', 'string');
        $current_page_name = waRequest::post('current_page_name', '', 'string');
        if ($profile_id > 0) {
            $contactme = wa('contactme');
            $profile = $contactme->getConfig()->getProfile($profile_id, true);
        }
        
        if (!empty($profile) and $profile['data']['on'] > 0) {
            
            $bot_name = htmlspecialchars(waRequest::post('name'));
            $bot_email = htmlspecialchars(waRequest::post('email'));
            $bot_url = htmlspecialchars(waRequest::post('url'));
            
            $data = [];
            
            if (!empty($bot_name) or !empty($bot_email) or !empty($bot_url)) {
                $result = 0;    //это бот!
            } elseif ((($profile['data']['captcha'] > 0) && (wa()->getCaptcha()->isValid())) or !$profile['data']['captcha']) {
                
                $contact_id = wa()->getUser()->getId();
                $message = array('profile_id' => $profile_id, 'create_datetime' => date('Y-m-d H:i:s'), 'contact_id' => $contact_id, 'status' => 'new', 'referer_name' => $current_page_name, 'referer_url' => $_SERVER['HTTP_REFERER']);
                $message_values_model = new contactmeMessageValuesModel();
                $message_model = new contactmeMessageModel();
                $message_id = $message_model->insert($message);
                
                
                $attach = array();
                
                if (!empty($profile['fields'])) {
                    foreach ($profile['fields'] as $id=>$field) {
                        $message_data = ['profile_id' => $profile_id, 'message_id' => $message_id, 'name' => $field['name'], 'field_id' => $id, 'field_type' =>$field['type']];
                        if ($field['show'] > 0 && $field['type'] <> "file") {
                            if ($field['required'] > 0 && waRequest::post('contactme_'.$id) == "") {
                                $req_error = 1;
                            } else {
                                
                                $data[$id]['name'] = $field['name'];
                                $data[$id]['value'] = htmlspecialchars(waRequest::post('contactme_'.$id));
                                $message_data['value'] = htmlspecialchars(waRequest::post('contactme_'.$id));
                            }
                            
                        } elseif ($field['type'] == "file") {
                            
                            $file = waRequest::file('contactme_'.$id);
                            
                            if ($file->uploaded()) {
                                
                                $allowed = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'txt', 'doc', 'docx', 'pdf', 'xlsx', 'xls', 'xml', 'csv', 'zip', 'gz', 'rar');
                                if (!in_array(strtolower($file->extension), $allowed)) {
                                    $file_error = 1;
                                } else {
                                    $new_filename = $id.'.'.$file->extension;
                                    $path = wa()->getDataPath('files/'.$message_id.'/', true, 'contactme', true);
                                    $file->moveTo($path, $new_filename);
                                    $message_data['value'] = $message_id."/".$new_filename;
                                    
                                    $data[$id]['name'] = $field['name'];
                                    $data[$id]['value'] = $new_filename;
                                    $attach[] = ['tmp_name' => $path.$new_filename, 'name' => $new_filename];
                                }
                            } elseif ($field['required'] > 0) {
                                $file_error = 1;
                            }
                            
                            
                        }
                        $message_values_model->insert($message_data);
                    }
                }
               
                if ($file_error > 0) {
                    $result = -2;
                    if ($message_id) {
                        $message_model->deleteById($message_id);
                        $message_values_model->deleteByField('message_id', $message_id);
                        if (is_dir($path)) {
                            $this->deletePath(rtrim($path, '/'));
                        }
                    }
                } elseif ($req_error > 0) {
                    $result = 0;
                    
                } else {
                    if ($profile['data']['send'] > 0) {
                        $html = $this->getHtml($data);
                        $html .= _w('Referer').": '".$current_page_name."', ".$_SERVER['HTTP_REFERER'];
                        $subject = $profile['data']['subject']?$profile['data']['subject']:_w('Message from your site');
                    
                        $result = $this->mailSending($subject, $html, $profile['data']['sender'], $profile['data']['recipient'], $profile['data']['cc_recipient'], $attach);
                    } else {
                        $result = 1;
                    }
                }
                
            } else {
                $result = -1;
            }
        } else {
            $result = 0;
        }
    
        
        $this->view->assign('contactme_result', $result);
        $this->view->assign('contactme_settings', $profile);
        $this->view->assign('max_filesize', $this->file_upload_max_size());
        
    }
    
    
    
    private function getHtml($items = array()) {
        $html= "";
        
        foreach($items as $id=>$item) {
            $html .= "<p><b>$item[name]: </b>$item[value]</p>";
        }
        
        return $html;
    }
    
    
    private function mailSending($subject, $body, $from, $to, $copy, $attach)
	{
        
    	$mail_message = new waMailMessage($subject, $body);
        
        if ($this->emailCheck($from) and $this->emailCheck($to)) {
            $mail_message->setFrom($from);
        	$mail_message->setTo($to);  
            if (!empty($copy) and $this->emailCheck($copy)) {
                $mail_message->addCc($copy);
            }
            if (!empty($attach)) {
                foreach ($attach as $at) {
                    $mail_message->addAttachment($at['tmp_name'], $at['name']);
                }
            }
            
        	return $mail_message->send();
        } else {
            return 0;
        }
        	
	}
    
    private function emailCheck($email) {
    
        if(preg_match("|^[-0-9a-z_\.]+@[-0-9a-z_^\.]+\.[a-z]{2,6}$|i", $email)) {
              return true;
           }
           else {
              return false;
           } 
    
    }
    
    
    
    private function file_upload_max_size() {
        $max_size = -1;
        $max = ini_get('post_max_size');
    
        $post_max_size = $this->parse_size($max);
        if ($post_max_size > 0) {
            $max_size = $post_max_size;
        }
        $upload_max = $this->parse_size(ini_get('upload_max_filesize'));
        if ($upload_max > 0 && $upload_max < $max_size) {
            $max = ini_get('upload_max_filesize');
        }
    
        return $max;
    }
        
    private function parse_size($size) {
        $unit = preg_replace('/[^bkmgtpezy]/i', '', $size); 
        $size = preg_replace('/[^0-9\.]/', '', $size); 
        if ($unit) {
            return round($size * pow(1024, stripos('bkmgtpezy', $unit[0])));
        }
        else {
            return round($size);
        }
    }
    
    
    private function deletePath($path)
    {
        if (is_dir($path) === true)
        {
            $files = array_diff(scandir($path), array('.', '..'));
            foreach ($files as $file)
            {
                unlink(realpath($path) . '/' . $file);
            }
            return rmdir($path);
        }
        else if (is_file($path) === true)
        {
            return unlink($path);
        }
        return false;
    }
}