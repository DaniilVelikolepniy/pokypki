<?php

/**
 * Class shopDirpicPluginBackendCattreeController
 *
 * Responsible for redactor tree forming.
 */
class shopDirpicPluginBackendCattreeController extends waJsonController
{
	private $oCategoryModel;
	private $iCategoryId;
	private $sMode;


	function __construct()
	{
		$this->oCategoryModel = new shopCategoryModel();

		$iCatId = waRequest::get('category_id', 0, waRequest::TYPE_INT);
		$this->sMode = waRequest::get('mode', 'root', waRequest::TYPE_STRING);

		$this->iCategoryId = $iCatId;
	}


	/**
	 * Default action.
	 * Getting first row of categories tree.
	 */
	public function execute()
	{
		// explicitly setting header to json.
		// weird that waJsonController is sending text/html
		wa()->getResponse()->addHeader('Content-type', 'application/json', true);

		$iDepth = $this->sMode == 'children' ? 1 : 0;
		$aCategories = $this->oCategoryModel->getTree($this->iCategoryId, $iDepth);

		$this->response = $this->formatData($aCategories);
	}


	/**
	 * Forming data array of categories.
	 *
	 * @param $aData
	 *
	 * @return array
	 */
	private function formatData($aData)
	{
		$aCategories = array();
		$sDirpicDataPath = wa()->getDataPath('dirpic/dirpics', true, 'shop', false);
		$sDirpicDataUrl = wa()->getDataUrl('dirpic/dirpics', true, 'shop');

		// categories item
		//
		// id: int
		// title: string
		// key: int
		// folder:  bool
		// lazy: bool
		foreach ($aData as $cat) {

			if ($cat['id'] == $this->iCategoryId) {
				continue;
			}

			$aCatItem = array();
			$sDirpic = file_exists($sDirpicDataPath . '/' . $cat['id'] . '/' . $cat['dirpic']) ?
				$cat['dirpic'] : '';

			$aCatItem['title'] = $cat['name'];
			$aCatItem['key'] = (int)$cat['id'];
			$aCatItem['dirpic'] = $sDirpic;
			$aCatItem['dirpicDataUrl'] = $sDirpicDataUrl;
			$iSubCatsCount = count($this->oCategoryModel->getSubcategories((int)$cat['id']));
			$aCatItem['folder'] = true;
			$aCatItem['lazy'] = $iSubCatsCount > 0 ? true : false;

			$aCategories[] = $aCatItem;
		}

		return $aCategories;
	}

} 