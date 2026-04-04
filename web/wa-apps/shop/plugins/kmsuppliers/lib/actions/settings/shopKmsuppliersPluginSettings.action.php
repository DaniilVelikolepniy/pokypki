<?php

/**
 * Class shopKmsuppliersPluginSettingsAction
 */
class shopKmsuppliersPluginSettingsAction extends shopKmsuppliersPluginBaseViewAction
{
    /**
     * @throws waException
     */
    public function execute()
    {
        $this->view->assign(
            [
                'kmversion'   => $this->getPlugin()->getVersion(),
                'update_time' => $this->getPlugin()->getSettings('update_time'),
                'stat'        => new shopKmsuppliersPluginStatistic(),
                'external'    => !empty($this->params['external']),
                'kmsettings'  => new shopKmsuppliersPluginSettings(),
            ]
        );
    }
}
