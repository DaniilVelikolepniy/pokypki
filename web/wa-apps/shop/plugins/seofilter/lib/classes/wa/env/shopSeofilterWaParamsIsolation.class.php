<?php

class shopSeofilterWaParamsIsolation
{
    public function run(callable $run)
    {
        $current_params = $this->getCurrentParams();

        try {
            $run_result = $run();
        } finally {
            $this->restore($current_params);
        }

        return $run_result;
    }

    private function getCurrentParams()
    {
        return waRequest::param();
    }

    private function restore($params)
    {
        foreach ($params as $key => $value) {
            waRequest::setParam($key, $value);
        }
    }
}
