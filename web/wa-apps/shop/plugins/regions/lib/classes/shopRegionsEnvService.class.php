<?php

class shopRegionsEnvService
{
    private static $instance;

    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            self::$instance = new shopRegionsEnvService();
        }

        return self::$instance;
    }

    public function saveCurrentEnv()
    {
        $storage = wa()->getStorage();
        $storage_options = $storage->getOptions();

        $session_name = isset($storage_options['session_name'])
            ? $storage_options['session_name']
            : session_name();

        $cookies = waRequest::cookie();
        $cookies[$session_name] = session_id();

        $user_environment_model = new shopRegionsUserEnvironmentModel();

        return $user_environment_model->saveUser($cookies, $user_environment_model->generateKey());
    }

    public function restoreEnvByKey($key)
    {
        $user_environment_model = new shopRegionsUserEnvironmentModel();

        $cookies = $user_environment_model->loadUserEnvironment($key);
        $user_environment_model->deleteByField('key', $key);

        $storage = wa()->getStorage();
        $storage_options = $storage->getOptions();

        $session_name = ifset($storage_options['session_name'], session_name());

        if (array_key_exists($session_name, $cookies)) {
            $stored_session_id = $cookies[$session_name];

            if (session_id() != $stored_session_id) {
                $storage->destroy();
                session_id($stored_session_id);
                $storage->init(array(
                    'session_id' => $stored_session_id,
                ));
                $storage->open();
            }
        }

        foreach ($cookies as $name => $value) {
            wa()->getResponse()->setCookie($name, $value);
        }
    }
}
