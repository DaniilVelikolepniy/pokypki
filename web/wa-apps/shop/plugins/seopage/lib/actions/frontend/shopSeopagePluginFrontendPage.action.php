<?php

class shopSeopagePluginFrontendPageAction extends shopFrontendProductPageAction
{
	public function execute()
	{
		$plugin = wa('shop')->getPlugin('seopage');
		if(!$plugin->getSettings('on'))
			throw new waException('Page not found', 404);

		waRequest::setParam('action', 'productSeopage');

		$preview = false;

		$page_url = waRequest::param('page_url');
		if($code = waRequest::param('code')) {
			if(shopSeopagePlugin::getPreviewCode($page_url) !== false && $code == shopSeopagePlugin::getPreviewCode($page_url)) {
				$preview = true;
			} else
				throw new waException('Page not found', 404);
		}

		$product_model = new shopProductModel();
		if(!$preview) {
			$product = $product_model->getByField('url', waRequest::param('product_url'));

			if(!$product)
				throw new waException('Product not found', 404);
		} else {
			$product = $product_model->query("SELECT * FROM {$product_model->getTableName()} LIMIT 1")->fetchAssoc();
		}

		$product = new shopProduct($product, true);

		$this->view->assign('product', $product);
		$this->getBreadcrumbs($product, true);

		$page_model = new shopSeopagePageModel();
		$page = $page_model->frontendPage($page_url, $product, $preview);

		if(!$page)
			throw new waException('Page not found', 404);

		$theme = waRequest::param('theme', 'default');
		$this->view->setThemeTemplate(new waTheme($theme, 'shop'), 'product.page.html');
		$content = $this->view->fetch('string:' . ifset($page['content']));

        $this->view->assign('reviews_total_count', $this->getReviewsTotalCount($product['id']));

        $page_name = ifset($page['name'], '');
        $page_name = !empty($page['use_smarty_in_name']) ? $this->view->fetch('string:' . $page_name) : $page_name;

		$frontend_page = array(
			'id' => -7000 - intval($page['id']),
			'product_id' => $product->getId(),
			'name' => $page_name,
			'title' => $page_name,
			'url' => ifset($page['url']),
			'content' => $content,
			'status' => 1
		);

		if($preview) {
			$current_pages = $product->offsetGet('pages');

			$frontend_page['name'] .= ' (предварительный просмотр)';
			$current_pages[] = $frontend_page;

			$product->offsetSet('pages', $current_pages);
		}

		$this->view->assign('page', $frontend_page);
		$this->view->assign('seopage_page_params', $page);

        $page_title = !empty($page['title']) ? $this->view->fetch('string:' . $page['title']) : $page_name;

        $this->getResponse()->setTitle($page_title);

		$this->getResponse()->setMeta(array(
			'keywords' => $this->view->fetch('string:' . ifset($page['keywords'])),
			'description' => $this->view->fetch('string:' . ifset($page['description']))
		));

		$this->view->assign('frontend_product', wa()->event('frontend_product', $product, array('menu', 'cart', 'block_aux', 'block')));

		$this->setThemeTemplate('product.page.html');
	}
}
