<?php

/**
 * Class dirpicImages
 *
 * Handling sizes, image's paths, image's sizes from settings
 * and sizes settings.
 */
class dirpicImages
{

	/**
	 * Image extensions allowed for upload.
	 *
	 * @var array
	 */
	public static $allowedExtensions = array('JPG', 'jpg', 'jpeg', 'gif', 'png');
	public static $toExtension = 'jpg';

	/**
	 * Default thumb size, present always.
	 *
	 * @var string
	 */
	public static $defaultThumbSize = '96x0';

	/**
	 * Is extension is allowed (jpg, jpeg, gif, png)
	 *
	 * @param $extension
	 *
	 * @return bool
	 */
	public static function isExtensionAllowed($extension)
	{
		return in_array($extension, self::$allowedExtensions);
	}

	/**
	 * Get Dirpic plugin sizes settings.
	 *
	 * @return array
	 */
	public static function getSettingSizes()
	{
		// getting all sizes for thumbs operation
		$imageSizes = unserialize(wa()->getSetting('image_sizes_custom', array(), 'shop.dirpic'));
		$imageSizes[] = self::$defaultThumbSize;
		$imageSizes = dirpicSettings::processSizes($imageSizes);

		return $imageSizes;
	}

	/**
	 * Creating thumbs.
	 * All images are set to one extension, for user convinience.
	 *
	 * @param $sFilePath
	 * @param array $aSizes
	 * @param int|null $iCategoryId
	 * @param int $iQuality
	 * @param int $iSharpen
	 *
	 * @throws waException
	 */
	public static function createThumbs($sFilePath, $aSizes, $iCategoryId = null, $iQuality = 90, $iSharpen = 15)
	{

		if(is_null($iCategoryId))
			throw new waException('[Dirpic] id is mandatory');

		// save path declaration.
		$sImagesPath = wa()->getDataPath("dirpic/dirpics/{$iCategoryId}/", true, 'shop', true);

		// checking write rights.
		if (!is_writeable($sImagesPath)) {
			$sError = 'Недостаточно прав на запись в директорию: ' . $sImagesPath;
			waLog::log('[Dirpic].chmod ' . $sError);
			throw new waException($sError);
		}

		// foreach settings sizes
		foreach ($aSizes as $aSize) {

			// means - chosen "max:{size}"
			if (count($aSize) < 2) {
				$width = $aSize;
				$height = $aSize;

				$imageFileName =
					$sImagesPath . $iCategoryId . '.' . $aSize . '.' . dirpicImages::$toExtension;
			} else {
				$width = $aSize['width'];
				$height = $aSize['height'];

				// forming file name /wa-data/dirpic/dirpics/{dirpic.id}/{dirpic.id}{sizexsize}{extension}
				$sFileW = ($width > 0) ? $width : '0';
				$sFileH = ($height > 0) ? $height : '0';
				$imageFileName =
					$sImagesPath . $iCategoryId . '.' . $sFileW . 'x' . $sFileH . '.' . dirpicImages::$toExtension;
			}

			try {
				$oImage = waImage::factory($sFilePath, waImage::Gd);
				// saving dirpic original.
				$oImage->save($sImagesPath . $iCategoryId . '.' . 'origin' . '.' . dirpicImages::$toExtension);
				$oImage->resize($width, $height);
				// shrpening. TODO: make optionsl in settings.
				$oImage->sharpen($iSharpen);
				$oImage->save($imageFileName, $iQuality);
			} catch (waException $e) {
				waLog::log('[Dirpic].thumbs: ' . $e->getMessage());
				throw new waException('[Dirpic].thumbs: ' . $e->getMessage());
			}
		}
		clearstatcache();
	}


	/**
	 * @desc     When category is deleted, deleting all dirpic data
	 *
	 * @param $iCategoryId
	 * @return bool
	 */
	public function deleteDirpics($iCategoryId)
	{
		// deleting image
		$sPath = sprintf("dirpic/dirpics/%d/", $iCategoryId);
		$imagePath = wa()->getDataPath($sPath, true, 'shop', false);
		if(!$this->clearImageDirectory($imagePath)) {
			waLog::log('[Dirpic]: Error deleting dirpic data.');
		}
	}


	/**
	 * @desc Clearing from all images in directory.
	 *
	 * @param string $imagePath
	 *
	 * @return bool
	 */
	private function clearImageDirectory($imagePath)
	{
		return waFiles::delete($imagePath);
	}
}