<?php

/**
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */

class shopAlaaliPluginBackendUpdatepageController extends waViewController
{
    public function execute()
    {
        $this->executeAction(new shopAlaaliPluginBackendProductAction());
    }
}
