<?php

class shopJivoPluginBackendSaveController extends waJsonController
{
    public function execute()
    {
        try {
            $jivo = wa()->getPlugin('jivo');
            $show_plugin = waRequest::post('show_plugin', 0, waRequest::TYPE_INT);
            $custom_widget_pos = waRequest::post('custom_widget_pos', 0, waRequest::TYPE_INT);
            $hide_in_mobile = waRequest::post('hide_in_mobile', 0, waRequest::TYPE_INT);
            $custom_widget_online_text = waRequest::post('custom_widget_online_text', '', waRequest::TYPE_STRING_TRIM);
            $custom_widget_offline_text = waRequest::post('custom_widget_offline_text', '', waRequest::TYPE_STRING_TRIM);
            $custom_widget_bg_color = waRequest::post('custom_widget_bg_color', '#c12613', waRequest::TYPE_STRING_TRIM);
            $custom_widget_font_color = waRequest::post('custom_widget_font_color', '#ffffff', waRequest::TYPE_STRING_TRIM);
            $code = waRequest::post('code');

            if (empty($custom_widget_bg_color)) {
                $custom_widget_bg_color = '#c12613';
            }
            if (empty($custom_widget_font_color)) {
                $custom_widget_font_color = '#ffffff';
            }

            if (!preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $custom_widget_bg_color) || !preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $custom_widget_font_color)) {
                throw new waException(_wp('Invalid value of background color or font color'));
            }

            if (!$code) {
                throw new waException(_wp('The JivoChat code is not specified').'.');
            }            
            
            //Save
            $jivo->saveSettings(array(
                'show_plugin' => $show_plugin,
                'custom_widget_pos' => $custom_widget_pos,
                'hide_in_mobile' => $hide_in_mobile,
                'custom_widget_online_text' => $jivo->textFilter($custom_widget_online_text),
                'custom_widget_offline_text' => $jivo->textFilter($custom_widget_offline_text),
                'custom_widget_bg_color' => $custom_widget_bg_color,
                'custom_widget_font_color' => $custom_widget_font_color,
                'code' => $code
            ));
           
            $this->response['message'] = _wp('Saved');
        } catch (Exception $e) {
            $this->setError($e->getMessage());
        }
    }
}
