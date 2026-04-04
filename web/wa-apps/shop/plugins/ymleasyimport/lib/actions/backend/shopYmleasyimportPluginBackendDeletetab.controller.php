<?php
class shopYmleasyimportPluginBackendDeletetabController extends waJsonController
{
    public function execute()
    {
		$this->getResponse()->addHeader('Content-type', 'application/json');
		$id = waRequest::get('id', 0);
		$model = new shopYmleasyimportYmlModel();
		$this->response = array(
			'result' => $model->deleteById($id),
		);
	}
}
