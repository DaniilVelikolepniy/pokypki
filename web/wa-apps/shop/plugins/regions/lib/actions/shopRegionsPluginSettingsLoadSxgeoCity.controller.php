<?php

class shopRegionsPluginSettingsLoadSxgeoCityController extends waJsonController
{
    public function execute()
    {
        wa()->getStorage()->close();

        $loader = new shopRegionsSxGeoCityLoader();

        try {
            $loader->load();
        } catch (Exception $e) {
            $this->getResponse()->setStatus(500);
            $this->errors[] = get_class($e) . ": {$e->getMessage()}";
            return;
        }

        $sxgeo_local_last_update_time = time();

        $this->response = [
            'sxgeo_local_last_update_time' => $sxgeo_local_last_update_time,
            'sxgeo_local_last_update_time_human' => wa_date('datetime', $sxgeo_local_last_update_time)
        ];
    }
}
