<?php

class shopRegionsPluginBackendSuggestionToLocationController extends waJsonController
{
    public function execute()
    {
        $suggestion = json_decode(waRequest::post('suggestion'), true);
        $builder = shopRegionsDadataLocationBuilder::getInstance();
        $location = $builder->build($suggestion['data']);

        if (!$location) {
            $this->errors[] = 'Fail';
            return;
        }

        $this->response = $location->toArray();
    }
}
