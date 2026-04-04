<?php

/*
 * @author Gaponov Igor <gapon2401@gmail.com>
 */
require_once(wa()->getAppPath('plugins/tinycompress/lib/vendor/autoload.php'));

class shopTinycompress
{
    const FREE_COMPRESSIONS = 500;

    public function __construct($api_key)
    {
        \Tinify\setKey($api_key);
    }

    /**
     * Check api key
     *
     * @return bool
     */
    public function validate()
    {
        try {
            \Tinify\validate();
        } catch (\Tinify\Exception $e) {
            return false;
        }
        return true;
    }

    /**
     * Get the rest of the available count of compressions
     *
     * @return int
     */
    public function getCompressionCount()
    {
        return \Tinify\compressionCount();
    }

    /**
     * Compress file
     *
     * @param string $file
     * @return int - File size
     * @throws waException
     */
    public function compressFile($file)
    {
        $compressed_size = 0;
        if (!file_exists($file)) {
            throw new waException(_wp('File does not exist'));
        }

        try {
            $result = \Tinify\fromFile($file)->result();
            if ($result->size()) {

                // Get unique filename
                $file_ins = waImage::factory($file);
                $temp_path = wa()->getTempPath('tinycompress', 'shop');
                $ext = $file_ins->getExt();
                $filename = uniqid() . '.' . $ext;
                while (file_exists($temp_path . $filename)) {
                    $filename = uniqid() . '.' . $ext;
                }
                $compressed_file = $temp_path . $filename;

                // Save optimized image
                $compressed_size = $result->toFile($compressed_file);

                // Check the size. If it less than original, then replace
                if (file_exists($compressed_file) && $compressed_size < filesize($file)) {
                    waFiles::delete($file);
                    waFiles::move($compressed_file, $file);
                }
            }

        } catch(\Tinify\AccountException $e) {
            throw new waException(sprintf(_wp("The error message is: %s"), $e->getMessage()));
        } catch(\Tinify\ClientException $e) {
            throw new waException(_wp("Check your source image and request options."));
        } catch(\Tinify\ServerException $e) {
            throw new waException(_wp("Temporary issue with the Tinify API."));
        } catch(\Tinify\ConnectionException $e) {
            throw new waException(_wp("A network connection error occurred."));
        } catch(Exception $e) {
            throw new waException(_wp("Unhandled error"));
        }

        return ifempty($compressed_size, 0);
    }

    /**
     * Log errors to file
     *
     * @param string $message
     * @param string $type
     * @throws waException
     */
    public static function log($message, $type = 'error')
    {
        $path = wa()->getConfig()->getPath('log');
        if ($type == 'error') {
            waFiles::create($path . '/shop/tinycompress_error.log');
            waLog::log($message, 'shop/tinycompress_error.log');
        } else {
            waFiles::create($path . '/shop/tinycompress_compress.log');
            waLog::log($message, 'shop/tinycompress_compress.log');
        }
    }
}