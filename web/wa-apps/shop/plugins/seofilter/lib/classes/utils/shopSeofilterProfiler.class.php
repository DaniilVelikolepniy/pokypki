<?php

class shopSeofilterProfiler
{
    private static $is_profiler_installed = null;

    private $type;

    /**
     * @param string $type
     */
    public function __construct($type)
    {
        $this->type = $type;
    }

    public function start()
    {
        if (!$this->isProfilerInstalled()) {
            return;
        }

        xhprof_enable();
    }

    public function end()
    {
        if (!$this->isProfilerInstalled()) {
            return;
        }

        $data = xhprof_disable();
        $xhprof_runs = new XHProfRuns_Default();
        $xhprof_runs->save_run($data, $this->type);
    }

    private function isProfilerInstalled()
    {
        if (!is_bool(self::$is_profiler_installed)) {
            self::$is_profiler_installed = $this->initProfiler();
        }

        return self::$is_profiler_installed;
    }

    private function initProfiler()
    {
        if (!extension_loaded('xhprof')) {
            return false;
        }

        return $this->includeXhprofLibs();
    }

    private function includeXhprofLibs()
    {
        $XHPROF_ROOT = wa()->getConfig()->getRootPath();

        if (
            !file_exists("{$XHPROF_ROOT}/xhprof_lib/utils/xhprof_lib.php")
            || !file_exists("{$XHPROF_ROOT}/xhprof_lib/utils/xhprof_runs.php")
        ) {
            return false;
        }

        include_once "{$XHPROF_ROOT}/xhprof_lib/utils/xhprof_lib.php";
        include_once "{$XHPROF_ROOT}/xhprof_lib/utils/xhprof_runs.php";

        return class_exists('XHProfRuns_Default');
    }
}
