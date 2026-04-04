<?php

/**
 * Created by PhpStorm.
 * User: kirillmaramygin
 * Date: 25/02/15
 * Time: 15:26
 */
class shopKmsuppliersPluginImportNewAction extends waViewAction
{
    public function execute()
    {
        if (!shopKmsuppliersPlugin::getInstance()->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $sm = new shopKmsuppliersPluginSupplierModel();
        $icm = new shopKmsuppliersPluginImportCurrentModel();

        $suppliers = $sm->getEnabled();
        $remote_suppliers = $sm->getRemoteSuppliers();

        $this->view->assign('settings', new shopKmsuppliersPluginSettings());
        $this->view->assign('temp_table_not_empty', $icm->countAll());
        $this->view->assign('count_suppliers', count($suppliers));
        $this->view->assign('remote_suppliers', $remote_suppliers);

        $this->view->assign(
            'current_table',
            [
                'last_update' => shopKmsuppliersPlugin::getInstance()->getSettings('last_update_current_import_table'),
                'suppliers' => $sm->getSuppliersInCurrentImport(),
                'stats'     => $icm->getCountBySupplier(),
            ]
        );

        $settingsProfiles = (new shopKmsuppliersPluginSettingsProfileModel())->getAll() ?: [];

        wa()->event('kmsuppliers.new_import_prepare');

        $this->view->assign(compact('settingsProfiles'));
    }
}
