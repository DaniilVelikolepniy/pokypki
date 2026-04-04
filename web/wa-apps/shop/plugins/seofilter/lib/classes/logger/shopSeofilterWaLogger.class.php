<?php

class shopSeofilterWaLogger extends shopSeofilterLogger
{
    private $log_file_prefix;

    public function __construct($log_file_prefix)
    {
        $this->log_file_prefix = $log_file_prefix;
    }

    protected function log($level, $message)
    {
        waLog::log($message, "{$this->log_file_prefix}.{$level}.log");
    }
}
