<?php

class shopSeofilterPluginSettingsAction extends waViewAction
{
    public function execute()
    {
        $plugin = wa('shop')->getPlugin('seofilter');

        $this->view->assign('ui_version', wa('shop')->whichUI());

        $this->view->assign(
            array(
                'plugin_url' => $plugin->getPluginStaticUrl(),
                'plugin_version' => $plugin->getVersion(),
                'cli_path' => wa()->getConfig()->getRootPath() . DIRECTORY_SEPARATOR . 'cli.php',
                'sitemap_cron_is_installed' => $this->cronIsInstalled(),
                'wa_plugin_version' => $plugin->getVersion(),
            )
        );
    }

    private function cronIsInstalled()
    {
        $settings_model = new waAppSettingsModel();

        $last_run_timestamp = $settings_model->get('shop.seofilter', 'new_catalog_cache_generated', '0');

        return $last_run_timestamp === '1' || intval($last_run_timestamp) + 86400 > time();
    }
}
