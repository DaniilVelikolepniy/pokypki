<?php

/*
 * @author Gaponov Igor <gapon2401@gmail.com>
 */

class shopTinycompressPluginBackendHandlerController extends waJsonController
{

    public function execute()
    {
        $method_name = waRequest::post("data", "default") . 'Action';

        if (method_exists($this, $method_name)) {
            $this->$method_name();
        } else {
            $this->errors = 1;
        }
    }

    private function defaultAction()
    {
        $settings = shopTinycompressHelper::getSettings();
        if (!empty($settings['api_key'])) {
            $api = new shopTinycompress($settings['api_key']);
            if ($api->validate()) {
                $this->response['status'] = true;
                $this->response['message'] = _wp("API connection successful");
            } else {
                $this->response['message'] = _wp('Validation of API key failed.');
                $this->response['status'] = false;
            }
            $compression_count = $api->getCompressionCount();
            if ($compression_count !== null) {
                $this->response['message'] .= "<br><div class='compression_count" . ($compression_count == shopTinycompress::FREE_COMPRESSIONS ? " warning" : "") . "'>";
                if ($compression_count == shopTinycompress::FREE_COMPRESSIONS) {
                    $link = '<a href="https://tinypng.com/developers" target="_blank">' . _wp('TinyPNG API account') . '</a>';
                    $this->response['message'] .= sprintf(_wp('You have reached your limit of %s free compressions this month') . '.', '<span class="tinycompress-digit">' . $compression_count . '</span>');
                    $this->response['message'] .= sprintf(_wp('If you need to compress more images you can change your %s') . '.', $link);
                } else {
                    $this->response['message'] .= sprintf(_wp('You have made %s compressions this month') . '.', '<span class="tinycompress-digit">' . $compression_count . '</span>');
                }
                $this->response['message'] .= "</div>";
                $this->response['message'] .= "<div style='margin-top: 20px;'><a class='button blue' href='javascript:void(0)' id='s-compress-button'>" . _wp("Compress all images") . "</a></div>";
            }
        } else {
            $this->errors = _wp("Specify API key");
        }
    }

}
