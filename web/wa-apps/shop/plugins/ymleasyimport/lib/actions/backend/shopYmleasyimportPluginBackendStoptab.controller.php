<?php


class shopYmleasyimportPluginBackendStoptabController extends waJsonController
{
    public function execute()
    {
		$this->getResponse()->addHeader('Content-type', 'application/json');
		$id = waRequest::get('id', 0);
		$model = new shopYmleasyimportYmlModel();
		$yml = $model->getById($id);
		shopYmleasyimportLog::log_info($id, 'Отправлен сигнал принудительной остановки импорта');
		
		$fields = array('offset' => -1, 'ready' => 1);
		$this->response = array(
			'result' => $model->updateById($id, $fields),
			'name' => $yml['name'],
		);	
		
	}
}
