<?php

class shopSeofilterUndefinedStock implements shopSeofilterStock
{
    private static $stock;

    private function __construct()
    {
    }

    /**
     * @return shopSeofilterUndefinedStock
     */
    public static function make()
    {
        if (!isset(self::$stock)) {
            self::$stock = new shopSeofilterUndefinedStock();
        }

        return self::$stock;
    }

    public function isDefined()
    {
        return false;
    }

    public function haveInStock()
    {
        throw new shopSeofilterUndefinedStockCheck();
    }

    public function haveAny()
    {
        throw new shopSeofilterUndefinedStockCheck();
    }
}
