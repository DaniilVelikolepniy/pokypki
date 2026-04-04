<?php

class shopExportcustomersPluginBackendGetAction extends waViewAction
{
    public function execute()
    {
        waFiles::readFile(wa()->getDataPath('plugins/exportcustomers/customers.csv', false, 'shop'), 'customers.csv');
    }
}
