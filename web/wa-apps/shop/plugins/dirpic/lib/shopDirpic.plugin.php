<?php

/**
 * Class sitePagepicPlugin
 *
 * @author Ulashev Roman <truetamtam@gmail.com>
 */
class shopDirpicPlugin extends shopPlugin
{
    /**
     * @desc For view image in categories admin area.
     *
     * @param $data
     *
     * @return array
     */
    public function titleSuffix($data)
    {

        $resHtml = array('title_suffix' => '');

        if (isset($data['info']['id'])) {
            $model = new shopCategoryModel();
            $catData = $model->getById((int)$data['info']['id']);

            if (!isset($catData['dirpic']))
                return false;

            $imageName = $catData['dirpic'];
            if (strlen($imageName) > 0) {
                $imagePath = wa()->getDataUrl('dirpic/dirpics/' . $data['info']['id'] . '/' . $imageName, true, 'shop');
                $html = '<img style="float: left; padding-right: 15px;" src="' . $imagePath . '">
                            <span style="clear:both;"></span>';
                $resHtml['title_suffix'] = $html;
            }
        }

        return $resHtml;
    }


    /**
     * @desc As a must.
     * @return string
     */
    public function getPath()
    {
        return $this->path;
    }


    /**
     * @desc When category is deleted, deleting all dirpic data
     *
     * @param array $data
     */
    public function clearOnCategoryDelete($data = array())
    {
        $dirpicImages = new dirpicImages();
        $dirpicImages->deleteDirpics((int)$data['id']);
    }


}
