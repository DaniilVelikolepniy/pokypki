<?php

class shopFeatureValueAddMethod extends waAPIMethod
{
    protected $method = 'POST';

    public function execute()
    {
        if (!$this->getRights('settings')) {
            throw new waAPIException('access_denied', 403);
        }

        $code = $this->post('code', true);

        $feature_model = new shopFeatureModel();
        $feature = $feature_model->getByCode($code);
        if (empty($feature)) {
            throw new waAPIException('invalid_param', 'Code '.$code.' not found');
        }
        $feature_id = $feature['id'];

        $data = waRequest::post();

        $feature_values_model = new shopFeatureValuesVarcharModel();

        $data['feature_id'] = $feature_id;

        $feature_values_model->insert($data, 2);

        if ($feature_id) {
            $_GET['id'] = $feature_id;
            $method = new shopFeatureGetInfoMethod();
            $this->response = $method->getResponse(true);
        } else {
            throw new waAPIException('server_error', 500);
        }
    }
}
