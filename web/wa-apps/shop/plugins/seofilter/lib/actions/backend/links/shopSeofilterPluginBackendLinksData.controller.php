<?php

class shopSeofilterPluginBackendLinksDataController extends waJsonController
{
    public function execute()
    {
        $s = waRequest::post('storefront');
        $c = waRequest::post('category');

        $links = (new shopSeofilterLinks($s, $c))->getLinks();

        $this->response = [
            "links" => $links,
            "storefront" => $s,
            "category" => $c,
        ];
    }
}
