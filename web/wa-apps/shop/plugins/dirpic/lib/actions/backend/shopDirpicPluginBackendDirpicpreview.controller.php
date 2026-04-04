<?php

/**
 * Class shopDirpicPluginBackendDirpicpreviewController
 *
 * Dirpic on click preview.
 */
class shopDirpicPluginBackendDirpicpreviewController extends waJsonController
{


	/**
	 * Getting category dirpic url.
	 */
	public function execute()
	{
		wa()->getResponse()->addHeader('Content-type', 'application/json', true);

		$iCategoryId = waRequest::get('category_id', null, waRequest::TYPE_INT);
		$oCategoryModel = new shopCategoryModel();

		$aCategory = $oCategoryModel->getById($iCategoryId);
		$sDirpicUrl =
			wa()->getDataUrl('dirpic/dirpics/' . $iCategoryId . '/' . $aCategory['dirpic'], true, 'shop', true);

		if (strlen($aCategory['dirpic']) < 1) {
			$this->errors[] = 'Dirpic директории отсутствует.';
		}

		$this->response = array('dirpicurl' => $sDirpicUrl);
	}
}