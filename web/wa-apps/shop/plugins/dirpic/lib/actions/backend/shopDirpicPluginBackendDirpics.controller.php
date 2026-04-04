<?php

/**
 * File shopDirpicPluginBackendRedactor.action.php
 *
 * @author Ulashev Roman <truetamtam@gmail.com>
 *
 * @param $settings array
 */
class shopDirpicPluginBackendDirpicsController extends waUploadJsonController
{

    /**
     * @var dirpicImages
     */
    private $_imagesHelper;
    private $_dirpicImage;

    /**
     * Dirpic controller constructor.
     */
    function __construct()
    {
        $this->_imagesHelper = new dirpicImages;
    }


    // uploaded and no errors data for tree.
    //{"files": [
    //  {
    //    "name": "picture1.jpg",
    //    "size": 902604,
    //    "url": "http:\/\/example.org\/files\/picture1.jpg",
    //    "thumbnailUrl": "http:\/\/example.org\/files\/thumbnail\/picture1.jpg",
    //    "deleteUrl": "http:\/\/example.org\/files\/picture1.jpg",
    //    "deleteType": "DELETE"
    //  },
    //]}
    // remove
    //{"files": [
    //  {
    //    "picture1.jpg": true
    //  }
    //]}
    /**
     * Main process and files response.
     */
    protected function process()
    {
        $files = array();

        $sRequestMethod = waRequest::method();
        // creating or deleting images
        if ($sRequestMethod == 'post' && waRequest::post('mode', '', waRequest::TYPE_STRING) == 'upload') {
            $file = waRequest::file('dirpic');

            if ($this->processFile($file)) {
                // result image information is set in registerDirpic
                // set in $tthis->_dirpicImage
                $this->registerDirpic($file);
            }

            $files[] = $this->_dirpicImage;
            $this->response = array('files' => $files);

        } elseif ($sRequestMethod == 'post' && waRequest::post('mode', '', waRequest::TYPE_STRING) == 'delete') {
            $this->deleteDirpic();
        }
    }


    /**
     * Processing uploaded file,
     * making thumbs or deleting thumbs,
     * record to shop_category -> dirpic
     *
     * @param waRequestFile $file
     *
     * @return bool
     */
    protected function processFile(waRequestFile $file)
    {
        if ($file->uploaded()) {
            if (!$this->isValid($file)) {
                return false;
            }
            //checking size.
            // is extension allowed?
            if (!dirpicImages::isExtensionAllowed($file->extension)) {
                $this->errors[] = 'Расширение файла не разрешено.';
                waLog::log('[Dirpic].extension.not.allowed');

                return false;
            }

            try {
                // creating thumbs.
                $aSizes = dirpicImages::getSettingSizes();
                $iCategoryId = waRequest::post('category_id', null, waRequest::TYPE_INT);

                if (is_null($iCategoryId)) {
                    waLog::log('[Dirpic].no.category_id');
                    return false;
                }

                dirpicImages::createThumbs($file->tmp_name, $aSizes, $iCategoryId);
            } catch (waException $e) {
                waLog::log('[Dirpic].thumbs: ' . $e->getMessage());
                return false;
            }

            return true;
        } else {
            $this->errors[] = sprintf(_w('Failed to upload file %s.'), $file->name) . ' (' . $file->error . ')';
            waLog::log('[Dirpic].processFile ' . $file->error);

            return false;
        }
    }


    /**
     * @param waRequestFile $file
     *
     * @return bool
     */
    private function registerDirpic(&$file)
    {
        $oCategoryModel = new shopCategoryModel();
        $iCategoryId = waRequest::post('category_id');

        $sFileName = $iCategoryId . '.' . dirpicImages::$defaultThumbSize . '.' . dirpicImages::$toExtension;
        $sAppend = DIRECTORY_SEPARATOR . $iCategoryId . DIRECTORY_SEPARATOR;
        $sFileUrl = wa()->getDataUrl('dirpic/dirpics', true, 'shop', true) . $sAppend . $sFileName;

        // setting result image properties.
        $this->_dirpicImage['name'] = $file->name;
        $this->_dirpicImage['size'] = $file->size;
        $this->_dirpicImage['url'] = $sFileUrl;
        $this->_dirpicImage['thumbnailUrl'] = $sFileUrl;

        try {
            $oCategoryModel->updateById($iCategoryId, array('dirpic' => $sFileName));
        } catch (waException $e) {
            $this->errors[] = 'Ошибка записи в базу данных.';
            waLog::log('[Dirpic].register.dirpic: ' . $e->getMessage());

            return false;
        }

        return true;
    }


    /**
     * Delete dirpic from categories record.
     *
     * @return bool
     */
    private function deleteDirpic()
    {
        $iCategoryId = waRequest::post('category_id', null, waRequest::TYPE_INT);
        if (is_null($iCategoryId)) {
            $this->errors[] = 'id категории отсутствует.';
            waLog::log('[Dirpic]: category_id не определён.');
        }
        $oCategoryModel = new shopCategoryModel();
        try {
            if ($oCategoryModel->updateById($iCategoryId, array('dirpic' => ''))) {
                // clearing category thumbs.
                if (!waFiles::delete(wa()->getDataPath("dirpic/dirpics/{$iCategoryId}", true, 'shop', false))) {
                    waLog::log('[Dirpic].delete.category.thumbs.failed');
                }
                $this->response = array('deleteMessage' => 'id:' . $iCategoryId . ' удалено.');
            }
        } catch (waException $e) {
            $this->errors[] = 'Не удалось удалить. Попробуйте ещё раз, позже.';
            waLog::log('[Dirpic].delete: ' . $e->getMessage());

            return false;
        }

        return true;
    }


}