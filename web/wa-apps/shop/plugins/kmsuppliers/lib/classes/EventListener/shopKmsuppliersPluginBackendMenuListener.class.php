<?php

class shopKmsuppliersPluginBackendMenuListener
{
    public function handle()
    {
        if (!shopKmsuppliersPlugin::getInstance()->getRights('suppliers')) {
            return false;
        }

        return [
            'core_li' => <<<HTML
<li class="no-tab kmsuppliers">
    <a href="?plugin=kmsuppliers">Прайс-листы поставщиков</a>
</li>
HTML
    ,
        ];
    }
}
