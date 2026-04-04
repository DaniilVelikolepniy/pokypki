<?php

interface shopSeofilterStock
{
    /**
     * @return bool
     */
    public function isDefined();

    /**
     * @return bool
     * @throws shopSeofilterUndefinedStockCheck
     */
    public function haveInStock();

    /**
     * @return bool
     * @throws shopSeofilterUndefinedStockCheck
     */
    public function haveAny();
}
