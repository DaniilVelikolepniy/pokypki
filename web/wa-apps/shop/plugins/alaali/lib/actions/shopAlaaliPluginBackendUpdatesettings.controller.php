<?php

/**
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */

class shopAlaaliPluginBackendUpdatesettingsController extends waViewController
{
    public function execute()
    {
        $view = waRequest::request('view');
        wa()->getStorage()->set('alaali_view', ifset($view,0));
        $this->executeAction(new shopAlaaliPluginSettingsMaincontentAction());
    }
}