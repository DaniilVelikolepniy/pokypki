<?php

class shopSeofilterProfilerManager
{
    private static $profilers = [];

    /**
     * @param string $type
     * @return shopSeofilterProfiler
     */
    public static function getProfiler($type)
    {
        if (!array_key_exists($type, self::$profilers)) {
            self::$profilers[$type] = new shopSeofilterProfiler($type);
        }

        return self::$profilers[$type];
    }

    public static function isProfilingEnabled()
    {
        $env = wa()->getEnv();
        if ($env === 'cli') {
            return waRequest::param('profile') !== null;
        } elseif ($env === 'frontend') {
            $user = wa()->getUser();

            return $user && $user->isAdmin() && waRequest::cookie('SEOFILTER_PROFILE') === 'kor';
        }

        return false;
    }
}
