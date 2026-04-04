<?php

class shopRegionsDadataClient
{
    private static $instance;

    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            $settings = shopRegionsSettings::getInstance();

            if ($settings->dadata_api_key) {
                self::$instance = new shopRegionsDadataClient(
                    $settings->dadata_api_key,
                    $settings->dadata_secret_key
                );
            }
        }

        return self::$instance;
    }

    private $auth_key;
    private $secret_key;

    public function __construct($auth_key, $secret_key)
    {
        $this->auth_key = $auth_key;
        $this->secret_key = $secret_key;
    }

    public function querySuggestions($url, $data, $method)
    {
        $net = new waNet([
            'format' => waNet::FORMAT_JSON,
            'request_format' => waNet::FORMAT_JSON,
            'authorization' => true,
            'auth_type' => 'Token',
            'auth_key' => $this->auth_key,
            'timeout' => 2
        ]);

        return $net->query("http://suggestions.dadata.ru/suggestions/api/4_1/rs{$url}", $data, $method);
    }

    public function queryCleaner($url, $data, $method)
    {
        if (empty($this->secret_key)) {
            throw new waException('Dadata secret key is required');
        }

        $net = new waNet([
            'format' => waNet::FORMAT_JSON,
            'request_format' => waNet::FORMAT_JSON,
            'authorization' => true,
            'auth_type' => 'Token',
            'auth_key' => $this->auth_key,
            'timeout' => 2
        ], [
            'X-Secret' => $this->secret_key
        ]);

        return $net->query("https://cleaner.dadata.ru/api/v1{$url}", $data, $method);
    }
}
