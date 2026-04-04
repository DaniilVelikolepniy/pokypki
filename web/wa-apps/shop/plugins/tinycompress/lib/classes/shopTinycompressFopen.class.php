<?php

/*
 * @author Gaponov Igor <gapon2401@gmail.com>
 */

class shopTinycompressFopen extends shopTinycompress
{

    protected function request_options($file)
    {
        return array(
            'http' => array(
                'method' => 'POST',
                'header' => array(
                    'Accept-Charset: UTF-8, *;q=0',
                    'Content-type: image/png',
                    'Authorization: Basic ' . base64_encode('api:' . $this->api_key),
                    'User-Agent: Shop-Script TinyCompress plugin ' . wa()->getPlugin('tinycompress')->getVersion() . ' fopen',
                ),
                'content' => $file
            ),
            'ssl' => array(
                'cafile' => self::get_ca_cert(),
                'verify_peer' => true
            )
        );
    }

    protected function request($file, $file_path)
    {
        $context = stream_context_create($this->request_options($file));
        $request = @fopen(self::TINY_URL, 'r', false, $context);

        $status_code = null;
        if ($http_response_header && count($http_response_header) > 0) {
            $http_code_values = explode(' ', $http_response_header[0]);
            if (count($http_code_values) > 1) {
                $status_code = intval($http_code_values[1]);
            }
        }

        if (!$request) {
            $headers = self::parse_headers($http_response_header);
            if (isset($headers["compression-count"])) {
                self::set_compression_count(intval($headers["compression-count"]));
            }
            return array(array(
                    'error' => 'FopenError',
                    'message' => 'Could not compress',
                ), $headers, $status_code
            );
        }

        $response = stream_get_contents($request);
        $meta_data = stream_get_meta_data($request);
        $headers = self::parse_headers($meta_data['wrapper_data']);
        if (isset($headers["compression-count"])) {
            self::set_compression_count(intval($headers["compression-count"]));
        }
        fclose($request);

        return array(self::decodeFopen($response, $headers, $file_path), $headers, $status_code);
    }

    private static function decodeFopen($text, $headers, $file_path)
    {
        $result = json_decode($text, true);
        if ($result === null && !empty($headers['content-length']) && $headers['content-length'] > 0) {
            $filesize = filesize($file_path);
            $result = array(
                "output" => array(
                    "size" => $headers['content-length'],
                    "ratio" => round($headers['content-length']/$filesize, 4)
                ),
                "input" => array(
                    "size" => $filesize,
                )
            );
        } elseif ($result === null) {
            throw new waException(sprintf('JSON: %s [%d]', PHP_VERSION_ID >= 50500 ? json_last_error_msg() : 'Error', json_last_error()));
        }
        return $result;
    }

    protected function output_options()
    {
        return array(
            'http' => array(
                'method' => 'GET',
            ),
            'ssl' => array(
                'cafile' => self::get_ca_cert(),
                'verify_peer' => true
            )
        );
    }

    protected function output($url)
    {
        $context = stream_context_create($this->output_options());
        $request = @fopen($url, 'rb', false, $context);

        if ($request) {
            $response = stream_get_contents($request);
            fclose($request);
        } else {
            $response = '';
        }

        return $response;
    }

}
