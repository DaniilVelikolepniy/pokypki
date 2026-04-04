<?php

class shopRegionsWaHelper
{
    private static $instance;

    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            self::$instance = new self('wa');
        }

        return self::$instance;
    }

    private $system_getter;
    private $plugins = [];

    public function __construct($system_getter)
    {
        $this->system_getter = $system_getter;
    }

    public function getAllRoutes($app_id)
    {
        $result = [];

        foreach ($this->getSystem()->getRouting()->getDomains() as $domain) {
            foreach ($this->getSystem()->getRouting()->getByApp($app_id, $domain) as $route) {
                $result[] = $domain . '/' . $route['url'];
            }
        }

        return $result;
    }

    public function getPlugin($app_id, $plugin_id)
    {
        $key = "{$app_id}.{$plugin_id}";

        if (!isset($this->plugins[$key])) {
            $this->plugins[$key] = $this->getSystem($app_id)->getPlugin($plugin_id);
        }

        return $this->plugins[$key];
    }

    public function getPluginPath($app_id, $plugin_id)
    {
        return $this->getSystem()->getAppPath('plugins/' . $plugin_id, $app_id);
    }

    /**
     * @param $name
     * @return waSystem
     */
    public function getSystem($name = null)
    {
        return call_user_func($this->system_getter, $name);
    }

    public function isInstalledAndEnabledPlugin($app_id, $plugin_id)
    {
        return array_key_exists($plugin_id, $this->getSystem($app_id)->getConfig()->getPlugins());
    }

    public function getCurrentRoute($app_id)
    {
        $route = $this->getSystem()->getRouting()->getRoute();

        if ($route['app'] !== $app_id) {
            return null;
        }

        $domain = $this->getSystem()->getRouting()->getDomain();

        return $domain . '/' . $route['url'];
    }
}
