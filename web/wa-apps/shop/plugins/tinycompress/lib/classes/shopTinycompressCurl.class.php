<?php

/*
 * @author Gaponov Igor <gapon2401@gmail.com>
 */

class shopTinycompressCurl extends shopTinycompress
{

    protected function request_options()
    {
        $options = array(
            CURLOPT_URL => self::TINY_URL,
            CURLOPT_USERPWD => 'api:' . $this->api_key,
            CURLOPT_BINARYTRANSFER => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_HEADER => true,
            CURLOPT_CAINFO => self::get_ca_cert(),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT => 'Shop-Script TinyCompress plugin ' . wa()->getPlugin('tinycompress')->getVersion() . ' cURL'
        );

        return $options;
    }

    protected function request($file, $file_path)
    {
        $request = curl_init();
        curl_setopt_array($request, $this->request_options());
        if ($file) {
            curl_setopt($request, CURLOPT_POSTFIELDS, $file);
        }

        $response = curl_exec($request);
        if ($response === false || $response === null) {
            return array(array(
                    'error' => 'CurlError',
                    'message' => sprintf("cURL: %s [%d]", curl_error($request), curl_errno($request))
                ), null
            );
        }

        $header_size = curl_getinfo($request, CURLINFO_HEADER_SIZE);
        $status_code = curl_getinfo($request, CURLINFO_HTTP_CODE);
        $headers = self::parse_headers(substr($response, 0, $header_size));

        if (isset($headers["compression-count"])) {
            self::set_compression_count(intval($headers["compression-count"]));
        }
        curl_close($request);

        return array(self::decode(substr($response, $header_size)), $headers, $status_code);
    }

    protected function output_options($url)
    {
        return array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CAINFO => self::get_ca_cert(),
            CURLOPT_SSL_VERIFYPEER => true
        );
    }

    protected function output($url)
    {
        $request = curl_init();
        curl_setopt_array($request, $this->output_options($url));

        $response = curl_exec($request);
        curl_close($request);

        return $response;
    }

}
