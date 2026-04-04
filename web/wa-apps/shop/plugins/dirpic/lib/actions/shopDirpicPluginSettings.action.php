<?php

/**
 * File shopDirpicPluginSettings.action.php
 *
 * @author Ulashev Roman <truetamtam@gmail.com>
 *
 * @param $settings array
 */
class shopDirpicPluginSettingsAction extends waViewAction
{

	/**
	 * @var array
	 */
	protected $settings;

	/**
	 * Saving dirpic settings on "plugins" tab page.
	 *
	 * @desc Settings execute method
	 */
	public function execute()
	{
		$pluginSettings = new waAppSettingsModel();

		// unserializing and fetch sizes data
		$customSizes = unserialize($pluginSettings->get(array('shop', 'dirpic'), 'image_sizes_custom'));
		$this->settings['image_sizes'] = !$customSizes ? array() : $customSizes;

		if (waRequest::getMethod() == 'post') {
			$this->save($this->settings);
			$this->view->assign('saved', 1);
		}

		// copy/paste templates
		$templatesPath = wa()->getAppPath('plugins/dirpic/templates', 'shop');
		$this->view->assign('template_categories', file_get_contents($templatesPath . '/' . 'CPCategories.html'));
		$this->view->assign('template_subcategories', file_get_contents($templatesPath . '/' . 'CPSubCategories.html'));
		$this->view->assign('template_level_categories', file_get_contents($templatesPath . '/' . 'CPLevelCategories.html'));

		$this->settings['image_sizes'] = array(
			'system' => dirpicSettings::formatSizes(array('default' => dirpicImages::$defaultThumbSize)),
			'custom' => dirpicSettings::formatSizes($this->settings['image_sizes'])
		);

		// Dirpic version.
		$dirpic = wa()->getPlugin('dirpic');
		$this->view->assign('version', $dirpic->getVersion());

		$this->view->assign('settings', $this->settings);
	}


	/**
	 * @desc Settings format sizes and save.
	 *
	 * @param $settings - post data to format
	 */
	private function save(&$settings)
	{

		// delete sizes
		if ($delete = waRequest::post('delete', array(), waRequest::TYPE_ARRAY_INT)) {
			foreach ($delete as $k) {
				if (isset($settings['image_sizes'][$k])) {
					unset($settings['image_sizes'][$k]);
				}
			}
		}

		// sizes
		if ($types = waRequest::post('size_type', array())) {
			$sizes = waRequest::post('size', array());
			$width = waRequest::post('width', array());
			$height = waRequest::post('height', array());
			foreach ($types as $k => $type) {
				if ($type == 'rectangle') {
					$w = dirpicSettings::checkSize($width[$k]);
					$h = dirpicSettings::checkSize($height[$k]);
					if ($w && $h) {
						$settings['image_sizes'][] = $w . 'x' . $h;
					}
				} else {
					$size = dirpicSettings::checkSize($sizes[$k]);
					if (!$size) {
						continue;
					}
					switch ($type) {
						case 'crop':
							$settings['image_sizes'][] = $size . 'x' . $size;
							break;
						case 'height':
							$settings['image_sizes'][] = '0x' . $size;
							break;
						case 'width':
							$settings['image_sizes'][] = $size . 'x0';
							break;
						case 'max':
							$settings['image_sizes'][] = $size;
							break;
					}
				}
			}
		}

		$settings['image_sizes'] = array_values((array)$settings['image_sizes']);

		// to plugin settings
		$pluginSettings = new waAppSettingsModel();
		$serialisedImageSizes = serialize($settings['image_sizes']);
		$pluginSettings->set(array('shop', 'dirpic'), 'image_sizes_custom', $serialisedImageSizes);
	}
}