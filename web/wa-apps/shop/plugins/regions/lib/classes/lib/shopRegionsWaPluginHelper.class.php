<?php

class shopRegionsWaPluginHelper
{
    private $wa_helper;
    private $app_id;
    private $plugin_id;

    public function __construct(
        shopRegionsWaHelper $wa_helper,
        $app_id,
        $plugin_id
    ) {
        $this->wa_helper = $wa_helper;
        $this->app_id = $app_id;
        $this->plugin_id = $plugin_id;
    }

    public function getPlugin()
    {
        return $this->wa_helper->getPlugin($this->app_id, $this->plugin_id);
    }

    public function getVersion()
    {
        return $this->getPlugin()->getVersion();
    }

    public function getStaticUrl($absolute = false)
    {
        return $this->getPlugin()->getPluginStaticUrl($absolute);
    }

    public function getPath()
    {
        return $this->wa_helper->getSystem()->getAppPath('plugins/' . $this->plugin_id, $this->app_id);
    }

    public function isInstalledAndEnabled()
    {
        return $this->wa_helper->isInstalledAndEnabledPlugin($this->app_id, $this->plugin_id);
    }

    public function getSettings($name = null)
    {
        return $this->getPlugin()->getSettings($name);
    }

    public function saveSettings($settings)
    {
        return $this->getPlugin()->saveSettings($settings);
    }

    public function getCache($key)
    {
        $cache = $this->wa_helper->getSystem()->getCache('default', $this->app_id);

        if (!$cache) {
            return null;
        }

        return $cache->get($key, $this->plugin_id);
    }

    public function setCache($key, $value, $expiration = null)
    {
        $cache = $this->wa_helper->getSystem()->getCache('default', $this->app_id);

        if (!$cache) {
            return null;
        }

        return $cache->set($key, $value, $expiration, $this->plugin_id);
    }

    public function renderThemeTemplate($app_id, $template, $vars = [])
    {
        $view = new waSmarty3View($this->wa_helper->getSystem());

        if ($view->setThemeTemplate(new waTheme(waRequest::getTheme(), $app_id), $template)) {
            $view->assign($vars);

            return $view->fetch($template);
        }

        $path = "{$this->getPath()}/templates/default_theme/{$app_id}/{$template}";

        if (!file_exists($path)) {
            return '';
        }

        $view->assign($vars);

        return trim($view->fetch($path));
    }

    public function renderTemplate($template, $vars = [])
    {
        $view = new waSmarty3View($this->wa_helper->getSystem());

        $path = "{$this->getPath()}/templates/{$template}";

        if (!file_exists($path)) {
            return '';
        }

        $view->assign($vars);

        return trim($view->fetch($path));
    }

    public function renderString($template, $vars = [])
    {
        $view = new waSmarty3View($this->wa_helper->getSystem());
        $view->assign($vars);

        return trim($view->fetch("string:{$template}"));
    }

    public function getUrl($path, $params = null, $absolute = false)
    {
        if (!is_array($params)) {
            $params = [];
        }

        return $this->wa_helper->getSystem()->getRouteUrl($this->app_id . '/' . $path, array_merge([
            'plugin' => $this->plugin_id
        ], $params), $absolute);
    }

    public function getLicensing()
    {
        if (!class_exists('waLicensing')) {
            return null;
        }

        return waLicensing::check("{$this->app_id}/plugins/{$this->plugin_id}");
    }

    public function isPremium()
    {
        $licensing = $this->getLicensing();

        if (!$licensing) {
            return false;
        }

        return $licensing->isPremium();
    }

    public function cleanFiles()
    {
        $cleaner = new shopRegionsFileCleaner($this->getPath());
        $cleaner->clean();
    }
}
