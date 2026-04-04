<?php

class shopRegionsUrlUtil
{
    public static function getParams($url)
    {
        $query_string = parse_url($url, PHP_URL_QUERY);
        parse_str($query_string, $params);

        return $params;
    }

    public static function setParams($url, $params)
    {
        $parsed_url = parse_url($url);
        $parsed_url['query'] = http_build_query($params);

        return self::unparseUrl($parsed_url);
    }

    private static function unparseUrl($parsed_url)
    {
        $scheme = isset($parsed_url['scheme']) ? $parsed_url['scheme'] . '://' : '';
        $host = isset($parsed_url['host']) ? $parsed_url['host'] : '';
        $port = isset($parsed_url['port']) ? ':' . $parsed_url['port'] : '';
        $user = isset($parsed_url['user']) ? $parsed_url['user'] : '';
        $pass = isset($parsed_url['pass']) ? ':' . $parsed_url['pass'] : '';
        $pass = ($user || $pass) ? "$pass@" : '';
        $path = isset($parsed_url['path']) ? $parsed_url['path'] : '';
        $query = !empty($parsed_url['query']) ? '?' . $parsed_url['query'] : '';
        $fragment = !empty($parsed_url['fragment']) ? '#' . $parsed_url['fragment'] : '';

        return "$scheme$user$pass$host$port$path$query$fragment";
    }
}
