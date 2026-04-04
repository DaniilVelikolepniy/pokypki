<?php 

class contactmeConfig extends waAppConfig
{

    public function getSettings() {
        $settings = array();
        $model = new waAppSettingsModel();
        $settings['sender'] = $model->get('contactme', 'sender', '');
        $settings['subject'] = $model->get('contactme', 'subject', '');
        $settings['recipient'] = $model->get('contactme', 'recipient', '');
        $settings['cc_recipient'] = $model->get('contactme', 'cc_recipient', '');
        $settings['sending_url'] = $model->get('contactme', 'sending_url', '');
        $settings['placing'] = $model->get('contactme', 'placing', 'bottom');
        $settings['round'] = $model->get('contactme', 'round', '');
        $settings['rotate'] = $model->get('contactme', 'rotate', '');
        $settings['css'] = $model->get('contactme', 'css', '');
        $settings['header'] = $model->get('contactme', 'header', _w('Send us a message'));
        $settings['button'] = $model->get('contactme', 'button', '');
        $settings['captcha'] = $model->get('contactme', 'captcha', 0);
        $settings['file'] = $model->get('contactme', 'file', 0);
        $settings['placeholder'] = $model->get('contactme', 'placeholder', _w('Your message'));
        $settings['subject_placeholder'] = $model->get('contactme', 'subject_placeholder', _w('Message subject'));
        $settings['submit'] = $model->get('contactme', 'submit', _w('Submit'));
        $settings['txt_req'] = $model->get('contactme', 'txt_req', 1);
        $settings['txt_show'] = $model->get('contactme', 'txt_show', 1);
        $settings['req_warning'] = $model->get('contactme', 'req_warning', _w('Please fill all required fields.'));
        $settings['agreement'] = $model->get('contactme', 'agreement', 0);
        $settings['agreement_link'] = $model->get('contactme', 'agreement_link', '');
        $settings['agreement_text'] = $model->get('contactme', 'agreement_text', _wp('I consent to the processing of personal data'));
        return $settings;
    }


    
    
    public function getProfile($id, $simple=false)
	{
        
        if ($id > 0) {
            $profile_model = new contactmeProfileModel();
    		$profile = $profile_model->getById($id);
            if (!empty($profile)) {
                
                $data_model = new contactmeDataModel();
                $data = $data_model->query("select * from ".$data_model->getTableName()." where profile_id=i:profile_id", array('profile_id' => $id))->fetchAll('name');
                if ($simple) {
                    $profile['data'] = [];
                    foreach ($data as $d) {
                        $profile['data'][$d['name']] = $d['value'];
                    }
                } else {
                    $profile['data'] = $data;
                }
                $fields_model = new contactmeFieldsModel();
                $profile['fields'] = $fields_model->query("select * from ".$fields_model->getTableName()." where profile_id=$id order by sort")->fetchAll('id');
            } else {
                $profile = [];
            }
        } else {
            $profile = [];
        }

        return $profile;
	}


    public function getDefaultData() {
        $data = array();
        $model = new waAppSettingsModel();
        $data['on'] = 0;
        $data['send'] = 0;
        $data['sender'] = '';
        $data['subject'] = _w('A new message from your site');
        $data['recipient'] = '';
        $data['cc_recipient'] = '';
        $data['sending_url'] = '';
        $data['placing'] = 'bottom';
        $data['round'] = '';
        $data['rotate'] = '';
        $data['css'] = '';
        $data['header'] = _w('Send us a message');
        $data['button'] = _w('Send a message');
        $data['captcha'] = 0;
        $data['submit'] = _w('Submit');
        $data['border_radius'] = '5px';
        $data['border_color'] = '#e7e7e7';
        $data['req_warning'] = _w('Please fill all required fields.');

        return $data;
    }
    
    public function getFieldTypes() {
        
        return array(
            'text' => ['name' => _w('Single line text field'), 'type' => 'text'],
            'email' => ['name' => _w('Email field'), 'type' => 'email'],
            'tel' => ['name' => _w('Phone field'), 'type' => 'tel'],
            'textarea' => ['name' => _w('Big text field (textarea)'), 'type' => 'textarea'],
            'checkbox' => ['name' => _w('Checkbox'), 'type' => 'checkbox'],
            'file' => ['name' => _w('File'), 'type' => 'file'],
            );
        
    }
    

    

}