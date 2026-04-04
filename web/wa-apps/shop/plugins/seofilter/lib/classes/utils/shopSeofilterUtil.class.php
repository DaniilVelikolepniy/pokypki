<?php

class shopSeofilterUtil
{
    public static function getShellUser()
    {
        if (function_exists('shell_exec') && is_string(PHP_OS) && trim(strtolower(PHP_OS)) === 'linux') {
            $server_user = @shell_exec('whoami');

            if (is_string($server_user) && trim($server_user) !== '') {
                return trim($server_user);
            }
        }

        if (function_exists('posix_getuid')) {
            $id = posix_getuid();
            $user = posix_getpwuid($id);

            if ($user) {
                return $user['name'];
            }
        }

        if (function_exists('getenv')) {
            $user = getenv('username');

            if ($user) {
                return $user;
            }
        }

        return null;
    }
}
