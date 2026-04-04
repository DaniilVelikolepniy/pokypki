<?php

/**
 * Class shopKmsuppliersPluginMarkupStatusController
 */
class shopKmsuppliersPluginMarkupStatusController extends waJsonController
{
    /**
     * @throws waException
     * @throws waRightsException
     */
    public function execute()
    {
        if (!wa('shop')->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $id = waRequest::post('markup_id', 0);
        $enabled = waRequest::post('status', null);

        if ($enabled === null) {
            $this->setError('wrong data');

            return;
        }

        $m = new shopKmsuppliersPluginMarkupModel();
        $enabled = empty($enabled) ? 0 : 1;
        $m->updateById(
            $id,
            [
                'enabled' => $enabled,
            ]
        );

        $this->response = ['status' => $enabled];
    }
}
