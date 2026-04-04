<?php
class shopYmleasyimportPluginBackendAddtabController extends waJsonController
{
    public function execute()
    {
		$model = new shopYmleasyimportYmlModel();
		$res = $model->query('select count(*) + 1 from shop_ymleasyimport')->fetchArray();

		$data = array(
		    'name' => 'Прайс'.$res[0],
			'url' => '',
			'calcprice' => shopYmleasyimportCalcPrice::get_default_calcprice(),
			'features_selectable' => 'Цвет,Размер',
		);	
		
		$id = $model->insert($data, 0);
		$this->getResponse()->addHeader('Content-type', 'application/json');
		$this->response = array(
			'result' => ($id > 0),
		);
	}
}
