<?php

class shopRegionsFileCleaner
{
    private $plugin_path;

    public function __construct($path)
    {
        $this->plugin_path = $path;
    }

    public function clean()
    {
        $plugin_path_length = strlen($this->plugin_path);
        $files = $this->scanDir($this->plugin_path);
        $filelist_json = file_get_contents("{$this->plugin_path}/lib/config/filelist.json");
        $filelist = json_decode($filelist_json, true);
        $filelist = array_fill_keys($filelist, true);

        foreach ($files as $file) {
            $relative_file = substr($file, $plugin_path_length + 1);

            if (!isset($filelist[$relative_file])) {
                waFiles::delete($file);
            }
        }
    }

    private function scanDir($dir)
    {
        $files = array_diff(scandir($dir), array('.', '..'));
        $result = array();

        foreach ($files as $file) {
            $file = realpath("{$dir}/{$file}");

            if (is_dir($file)) {
                $result = array_merge($result, $this->scanDir($file));
            } else {
                $result[] = $file;
            }
        }

        return $result;
    }
}
