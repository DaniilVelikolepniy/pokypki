<?php

class shopKmsuppliersPluginProductDeleteListener
{
    public function handle($item)
    {
        (new shopKmsuppliersPluginMarkupRelModel())->deleteAllMarkupInfo('category', $item['id']);
    }
}
