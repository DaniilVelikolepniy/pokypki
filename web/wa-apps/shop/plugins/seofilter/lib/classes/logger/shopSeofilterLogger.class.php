<?php

abstract class shopSeofilterLogger
{
    const LEVEL_INFO = 'info';
    const LEVEL_WARNING = 'warning';
    const LEVEL_ERROR = 'error';

    abstract protected function log($level, $message);

    public function info($message)
    {
        $this->log(self::LEVEL_INFO, $message);
    }

    public function warning($message)
    {
        $this->log(self::LEVEL_WARNING, $message);
    }

    public function error($message)
    {
        $this->log(self::LEVEL_ERROR, $message);
    }
}
