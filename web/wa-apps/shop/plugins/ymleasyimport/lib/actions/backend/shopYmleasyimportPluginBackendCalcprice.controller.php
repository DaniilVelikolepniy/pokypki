<?php

class shopYmleasyimportPluginBackendCalcpriceController extends waJsonController
{
    public function execute()
    {
		$id = waRequest::get('id', 0);
		$getdefault = waRequest::get('getdefault', 0);
		
		// установка значения по умолчанию
		if (($getdefault) && ($getdefault == 1)) {
		    $result = true;
		    $value = shopYmleasyimportCalcPrice::get_default_calcprice();
		    
		// расчет скрипта    
		} else {
    		$model = new shopYmleasyimportYmlModel();
    		$yml = $model->getById($id);
    		$data['calcprice'] = $yml['calcprice'];
    		$result = shopYmleasyimportCalcPrice::execute($data, $value);
		}
		
		$this->getResponse()->addHeader('Content-type', 'application/json');
		$this->response = array(
			'result' => $result,
			'value' => $value
		);		
	}
}
