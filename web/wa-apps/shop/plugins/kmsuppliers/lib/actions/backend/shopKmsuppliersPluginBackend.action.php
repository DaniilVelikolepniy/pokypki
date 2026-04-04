<?php

class shopKmsuppliersPluginBackendAction extends waViewAction
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $this->setLayout(new shopBackendLayout());
        $this->layout->assign('no_level2', true);

        $this->view->assign('sidebar', wao(new shopKmsuppliersPluginBackendSidebarAction())->display());
    }
}
