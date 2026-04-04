<?php

/**
 * Settings data manipulation.
 *
 * Class shopDirpicPluginSettings
 */
class dirpicSettings
{
	/**
	 * @desc Formatting data on extract
	 *
	 * @param $sizes
	 *
	 * @return array
	 */
	public static function formatSizes($sizes)
	{
		if (!is_array($sizes)) {
			return '';
		}

		$result = array();
		foreach ($sizes as $size) {
			$size_info = shopImage::parseSize((string)$size);
			$type = $size_info['type'];
			$width = $size_info['width'];
			$height = $size_info['height'];
			if ($type == 'max' || $type == 'crop' || $type == 'width') {
				$result[] = array($type => $width);
			} else {
				if ($type == 'height') {
					$result[] = array($type => $height);
				} elseif ($type == 'rectangle') {
					$result[] = array('rectangle' => array($width, $height));
				}
			}
		}

		return $result;
	}


	/**
	 * @desc Checking to be positive values
	 *
	 * @param $size
	 *
	 * @return bool|int
	 */
	public static function checkSize($size)
	{
		$size = (int)$size;
		if ($size <= 0) {
			return false;
		}

		return $size;
	}


	/**
	 * @desc From array of num and strings(111, "111x0"...) to "width" => 111, "height" => 0...
	 *
	 * @param $sizes - accepts array of string and int, strings like "200x0"
	 *
	 * @return array - returns hash string => int
	 */
	public static function processSizes($sizes)
	{
		$numSizes = array();

		foreach ($sizes as $size) {
			if (is_int($size)) {
				// means - chosen "max:{size}"
				$numSizes[] = $size;
			} elseif (is_string($size)) {
				$wh = explode('x', $size);
				$numSizes[] = array(
					'width'  => (int)$wh[0],
					'height' => (int)$wh[1],
				);
				unset($wh);
			}
		}

		return $numSizes;
	}
} 