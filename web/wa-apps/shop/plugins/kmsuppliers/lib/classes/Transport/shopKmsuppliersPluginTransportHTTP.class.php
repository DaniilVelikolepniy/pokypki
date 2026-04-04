<?php

/**
 * Class shopKmsuppliersPluginTransportHTTP
 */
class shopKmsuppliersPluginTransportHTTP extends shopKmsuppliersPluginTransport
{
    /**
     * @var string
     */
    protected $file;

    /**
     * @var string
     */
    protected $url;

    /**
     * @var array
     */
    protected $parsed_url;

    /**
     * @var string
     */
    protected $username;

    /**
     * @var string
     */
    protected $password;

    /**
     * Идентификатор подключения к FTP
     *
     * @var resource|false
     */
    protected $conn_id;

    /**
     * @var resource
     */
    protected $save_file;

    /**
     * @var string
     */
    protected $path;

    /**
     * @var waNet
     */
    protected $wanet;

    /**
     * @var array
     */
    protected $waNetOptions = [
        'timeout' => 300,
        'verify'  => false, // верим всем
        'log'     => 'kmsuppliers/download.log',
        'format'  => waNet::FORMAT_RAW,
    ];

    /**
     * shopKmsuppliersPluginTransportHTTP constructor.
     *
     * @param array $supplier
     */
    public function __construct(array $supplier)
    {
        parent::__construct($supplier);

        $this->username = !empty($this->supplier['settings']['username']) ? $this->supplier['settings']['username'] : '';
        $this->password = !empty($this->supplier['settings']['password'])
            ? base64_decode($this->supplier['settings']['password']) : '';
        $this->url = !empty($this->supplier['settings']['url']) ? $this->supplier['settings']['url'] : '';

        if ($this->url) {
            $this->parsed_url = parse_url($this->url);
        }

        // если есть для http - думаем что это basic
        if (!empty($this->username) && !empty($this->password)) {
            $this->waNetOptions['authorization'] = true;
            $this->waNetOptions['login'] = $this->username;
            $this->waNetOptions['password'] = $this->password;
        }
    }

    /**
     * @return waNet
     */
    public function getWanet()
    {
        if ($this->wanet === null) {
            $this->wanet = new waNet($this->waNetOptions);
        }

        return $this->wanet;
    }

    /**
     * @return bool
     */
    public function isValid()
    {
        $valid = $this->getUrl()
            && !empty($this->parsed_url['scheme'])
            && !empty($this->parsed_url['host'])
            && !empty($this->parsed_url['path']);

//        shopKmsuppliersPluginHelper::log('Поставщик: ' . $this->supplier['settings']['name'] . ' - ссылкы ' . $this->url . ' : ' . $valid);
        return $valid;
    }

    /**
     * @return bool
     */
    public function getUrl()
    {
        return $this->url;
    }

    /**
     * @param $path
     *
     * @return bool|int|void
     */
    public function getFile($path)
    {
        $this->file = false;
        $this->path = $path;
        try {
            switch ($this->parsed_url['scheme']) {
                case 'http':
                case 'https':
                    $this->file = $this->downloadHttp();
                    break;
                case 'ftp':
                case 'ftps':
                    $this->file = $this->downloadFtp();
                    break;
            }
        } catch (waException $ex) {
            $this->error = $ex->getMessage();
            $this->logError();
        }

        return $this->file;
    }

    /**
     * @return bool|int
     * @throws waException
     */
    private function downloadHttp()
    {
        $response = $this->getWanet()->query($this->getUrl());

        if (empty($response)) {
            throw new waException('Пустой файл', 404);
        }

        return waFiles::write($this->path, $response);
    }

    /**
     * @return bool|int
     * @throws waException
     */
    private function downloadFtp()
    {
        if (!function_exists('ftp_connect')) {
            throw new waException('FTP functions are disabled on your server');
        }
        $filesize = false;
        $server = $this->parsed_url['host'];
        $port = !empty($this->parsed_url['port']) ? $this->parsed_url['port'] : 21;
        $remote_file = $this->parsed_url['path'];
        $this->conn_id = ftp_connect($server, $port);

        if (!$this->conn_id) {
            throw new waException('FTP error for '.$this->supplier['name'].': '.print_r(error_get_last(), 1));
        }

        $this->username = empty($this->username) ? 'Anonymous' : $this->username;
        $this->password = empty($this->password) ? 'Anonymous' : $this->password;
        $login = ftp_login($this->conn_id, $this->username, $this->password);
        if (!$login) {
            ftp_close($this->conn_id);
            throw new waException('FTP error for '.$this->supplier['name'].': '.print_r(error_get_last(), 1));
        }

        if (!empty($this->supplier['settings']['ftp']['passive'])) {
            ftp_pasv($this->conn_id, true);
        }
        ftp_set_option($this->conn_id, FTP_TIMEOUT_SEC, 250);

        if (strpos($remote_file, '*') > 0) {
            $files = ftp_nlist($this->conn_id, $remote_file);
            if (!$files) {
                $this->cleanup(true);
                throw new waException('FTP error for '.$this->supplier['name'].': No file found by mask');
            }
            $remote_file = reset($files);
        }

        $this->save_file = fopen($this->path, 'wb');
        $remote_size = ftp_size($this->conn_id, $remote_file);
        if (!ftp_fget($this->conn_id, $this->save_file, $remote_file, FTP_BINARY)) {
            $this->cleanup(true);
            throw new waException(
                'FTP error for '.$this->supplier['name'].': '
                .print_r(error_get_last(), 1)
            );
        }
        if ($remote_size != ($filesize = filesize($this->path))) {
            $this->cleanup(true);
            throw new waException(
                'FTP files different sizes error for '.$this->supplier['name'].': '
                .print_r(error_get_last(), 1)
            );
        }

        // finally
        $this->cleanup();

        return $filesize;
    }

    /**
     * @param bool $unlink
     */
    private function cleanup($unlink = false)
    {
        ftp_close($this->conn_id);
        fclose($this->save_file);
        if ($unlink) {
            @unlink($this->path);
        }
    }
}
