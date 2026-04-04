<?php

class shopKmsuppliersPluginSetDeleteListener
{
    public function handle($item)
    {
        (new shopKmsuppliersPluginMarkupRelModel())->deleteAllMarkupInfo('set', $item['id']);
    }
}
