<?php

class shopRegionsSxGeoCityLoader
{
    const RESOURCE_URL = 'https://sypexgeo.net/files/SxGeoCity_utf8.zip';
    private $data_dir_path;
    private $zip_path;
    private $new_dir_path;
    private $old_dir_path;
    private $current_dir_path;

    public function load()
    {
        $this->checkZipModule();
        $this->assignPaths();
        $this->recreateNewDir();
        $this->downloadZipToDataDir();
        $this->extractZipToNewDir();
        $this->deleteOldDir();
        $this->moveCurrentDirToOldDir();
        $this->moveNewDirToCurrentDir();
        $this->deleteZip();
        $this->deleteOldDir();
    }

    private function checkZipModule()
    {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException("Cannot unzip file.");
        }
    }

    private function assignPaths()
    {
        $this->data_dir_path = $this->createDataDir();
        $this->new_dir_path = "{$this->data_dir_path}/new/";
        $this->zip_path = "{$this->data_dir_path}/SxGeoCity.zip";
        $this->old_dir_path = "{$this->data_dir_path}/old/";
        $this->current_dir_path = "{$this->data_dir_path}/current/";
    }

    private function createDataDir()
    {
        return wa()->getDataPath('plugins/regions/sxgeocity/', false, 'shop');
    }

    private function recreateNewDir()
    {
        $this->deleteNewPath();
        $this->createNewPath();
    }

    private function deleteNewPath()
    {
        try {
            waFiles::delete($this->new_dir_path);
        } catch (Exception $e) {
            throw new RuntimeException('Cannot delete new dir', 0, $e);
        }
    }

    private function createNewPath()
    {
        if (!waFiles::create($this->new_dir_path, true)) {
            throw new RuntimeException("Cannot create new dir.");
        }
    }

    private function downloadZipToDataDir()
    {
        file_put_contents($this->zip_path, fopen(self::RESOURCE_URL, 'r'));
    }

    private function extractZipToNewDir()
    {
        $zip = new ZipArchive();

        if ($zip->open($this->zip_path) !== true) {
            throw new RuntimeException("Cannot unzip file.");
        }

        $zip->extractTo($this->new_dir_path);
        $zip->close();
    }

    private function deleteOldDir()
    {
        try {
            waFiles::delete($this->old_dir_path);
        } catch (Exception $e) {
            throw new RuntimeException('Cannot delete old dir.', 0, $e);
        }
    }

    private function moveCurrentDirToOldDir()
    {
        if (file_exists($this->current_dir_path)) {
            waFiles::move($this->current_dir_path, $this->old_dir_path);
        }
    }

    private function moveNewDirToCurrentDir()
    {
        waFiles::move($this->new_dir_path, $this->current_dir_path);
    }

    private function deleteZip()
    {
        try {
            waFiles::delete($this->zip_path);
        } catch (Exception $e) {
            throw new RuntimeException('Cannot delete zip.', 0, $e);
        }
    }
}
