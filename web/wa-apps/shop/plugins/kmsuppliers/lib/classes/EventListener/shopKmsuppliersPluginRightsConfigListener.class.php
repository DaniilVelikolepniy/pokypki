<?php

class shopKmsuppliersPluginRightsConfigListener
{
    /**
     * @param $rights waRightConfig
     */
    public function handle($rights)
    {
        $rights->addItem('plugin.kmsuppliers.suppliers', 'Работа с прайсами поставщиков');
        $rights->addItem('plugin.kmsuppliers.suppliers_show_info',
            'Показывать информацию о поставщиках в заказах/товарах');
    }
}
