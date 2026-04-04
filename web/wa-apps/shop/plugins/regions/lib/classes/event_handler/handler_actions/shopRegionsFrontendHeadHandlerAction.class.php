<?php

class shopRegionsFrontendHeadHandlerAction implements shopRegionsIHandlerAction
{
    public function execute($handler_params)
    {
        return shopRegionsViewHelper::frontendHead();
    }
}
