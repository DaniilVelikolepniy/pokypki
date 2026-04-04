<?php
class shopSeopagePlugin extends shopPlugin
{
	public function sitemap($route)
	{
		if($this->getSettings('on')) {
			$urls = array();

			$page_url = wa()->getRouteUrl('shop/frontend/productPage', array('product_url' => '%PRODUCT%', 'page_url' => '%PAGE%'), true);

			$page_model = new shopSeopagePageModel();
			$pages = $page_model->getAvailablePagesJoinProducts('p.sitemap = 1', 'p.url');

			foreach($pages as $page) {
				foreach($page['products'] as $product) {
					$data = array(
						'loc' => str_replace('%PRODUCT%', urlencode($product['url']), str_replace('%PAGE%', urlencode($page['url']), $page_url)),
						'changefreq' => $page['changefreq'],
						'priority' => floatval($page['priority'] / 100)
					);

					if(!empty($page['lastmod']))
						$data['lastmod'] = $page['lastmod'];
					else
						$data['lastmod'] = $page['edit_datetime'];

					$urls[] = $data;
				}
			}

			return $urls;
		}
	}

	public function routing($route = array())
	{
		if(!$this->getSettings('on'))
			return;

		$page_model = new shopSeopagePageModel();
		$pages = $page_model->getAvailablePages();

		if(empty($pages))
			return;

		$routes = array();

		$routes['seopage/preview/<page_url:[^/]+>/<code>/'] = 'frontend/page';

		$assign_all_url_types = $this->getSettings('assign_all_url_types');

		if(!isset($route['url_type']))
			$route['url_type'] = 0;

		foreach($pages as $page) {
			if($assign_all_url_types) {
				$routes['<product_url:[^/]+>/<page_url:' . $page['url'] . '>/'] = 'frontend/page';
				$routes['product/<product_url:[^/]+>/<page_url:' . $page['url'] . '>/'] = 'frontend/page';
				$routes['<category_url>/<product_url:[^/]+>/<page_url:' . $page['url'] . '>/'] = 'frontend/page';
			} else {
				switch($route['url_type']) {
					case 0:
						$routes['<product_url:[^/]+>/<page_url:' . $page['url'] . '>/'] = 'frontend/page';
						break;
					case 1:
						$routes['product/<product_url:[^/]+>/<page_url:' . $page['url'] . '>/'] = 'frontend/page';
						break;
					case 2:
						$routes['<category_url>/<product_url:[^/]+>/<page_url:' . $page['url'] . '>/'] = 'frontend/page';
						break;
				}
			}
		}

		return $routes;
	}

	public function productsCollection($params)
	{
		$collection = $params['collection'];
		$hash = $collection->getHash();

		if(count($hash) == 2 && $hash[0] == 'seopage') {
			$rule_id = intval($hash[1]);

			$products_instance = new shopSeopagePluginProducts($rule_id * -1);

			$product_ids = $products_instance->findProducts();

			if($product_ids)
				$collection->addWhere('p.id IN (' . implode(',', $product_ids) . ')');
			else
				$collection->addWhere('FALSE');

			$collection->addTitle('Товары по установленному правилу SEO-страниц');

			return true;
		}
	}

	public function backendProduct($product)
	{
		if(!$this->getSettings('on'))
			return;
	}

	public function backendProducts()
	{
		if(!$this->getSettings('on'))
			return;

		$count = 0;

		if(!$count)
			$count = '';

		return array(
			'sidebar_top_li' => '<li id="s-seopage"><a href="#/seopage/"><span class="count">' . $count . '</span><i class="icon16" style="background-image: url(\'' . $this->getPluginStaticUrl() . 'img/seopage.png\'); background-size: 16px 16px;"></i>SEO-страницы</a></li> <script src="' . $this->getPluginStaticUrl() . 'js/seopage.backend.js"></script> <script src="' . $this->getPluginStaticUrl() . 'js/seopage.backend.products.js"></script>',
			'toolbar_organize_li' => '<li><a id="seopage-create-collection" href="#"><i class="icon16" style="background-image: url(\'' . $this->getPluginStaticUrl() . 'img/seopage.png\'); background-size: 16px 16px;"></i>Создать список для SEO-страниц</a></li> <script src="' . $this->getPluginStaticUrl() . 'js/seopage.backend.products.organize.js"></script>'
		);
	}

	public function frontendHead()
	{
		if(!$this->getSettings('on') || !$this->getSettings('canonical_product'))
			return;

		$param = waRequest::param();

		if($param['app'] == 'shop' && !empty($param['plugin']) && $param['plugin'] == 'seopage' && !empty($param['product_url'])) {
            $seopage_page_params = wa()->getView()->getVars('seopage_page_params');

            $should_use_link_canonical = true;
            if ($seopage_page_params && empty($seopage_page_params['use_link_canonical'])) {
                $should_use_link_canonical = false;
            }

            if ($should_use_link_canonical) {
                $category_url = waRequest::param('url_type') == 2 ? $param['category_url'] : '';

                $canonical = wa()->getRouteUrl('shop/frontend/product', array(
                    'category_url' => $category_url,
                    'product_url' => $param['product_url']
                ), true);

                wa()->getView()->assign('canonical', $canonical);
            }
		}

		return '';
	}

	public function frontendProduct($product)
	{
		if(!$this->getSettings('on'))
			return;

		$page_model = new shopSeopagePageModel();
		$pages = $page_model->getProductPages($product);

		if(empty($pages))
			return;

		$current_pages = $product->offsetGet('pages');

		$view = wa()->getView();
		$view->assign('product', $product);
		foreach($pages as $page) {
            $page_name = ifset($page['name'], '');
            $page_name = !empty($page['use_smarty_in_name']) ? $view->fetch('string:' . $page_name) : $page_name;

            $content = $view->fetch('string:' . ifset($page['content']));

			$current_pages[] = array(
				'id' => -7000 - intval($page['id']),
				'product_id' => $product->getId(),
				'name' => $page_name,
				'title' => $page_name,
				'url' => ifset($page['url']),
				'content' => $content,
				'status' => 1
			);
		}

		$product->offsetSet('pages', $current_pages);
	}

	public function getControlsInstance()
	{
		if(!isset($this->controls))
			$this->controls = new shopSeopagePluginControls();

		return $this->controls;
	}

	public static function getPreviewUrl()
	{
		$url = rtrim(
			wa()->getRouteUrl('/frontend/productPage', array(
				'product_url' => 'страница_товара',
				'page_url' => ''
			), true
		), '/');

		$url = waIdna::dec($url);

		return $url;
	}

	public static function getFrontendPreviewUrl($page_url)
	{
		return wa()->getRouteUrl('/frontend/page', array(
			'page_url' => $page_url,
			'code' => self::getPreviewCode($page_url)
		));
	}

	public static function getPreviewCode($page_url)
	{
		$page_content_model = new shopSeopagePageContentModel();

		$page = $page_content_model->getByField('url', $page_url);

		if($page) {
			return md5('SEOPAGE_PREVIEW_' . $page['id'] . '_' . $page_url);
		} else
			return false;
	}
}
