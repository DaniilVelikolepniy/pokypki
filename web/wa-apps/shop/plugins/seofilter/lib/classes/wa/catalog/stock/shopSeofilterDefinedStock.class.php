<?php

class shopSeofilterDefinedStock implements shopSeofilterStock
{
    /** @var shopSeofilterDefinedStock[] */
    private static $stocks = [];

    private $have_in_stock_products;
    private $have_any_products;

    private function __construct($have_in_stock_products, $have_any_products)
    {
        $this->have_in_stock_products = $have_in_stock_products;
        $this->have_any_products = $have_any_products;
    }

    /**
     * @param bool $have_in_stock_products
     * @param bool $have_any_products
     * @return shopSeofilterDefinedStock
     */
    public static function make($have_in_stock_products, $have_any_products)
    {
        $key = ($have_in_stock_products ? '1' : '0') . ($have_any_products ? '1' : '0');

        if (!isset(self::$stocks[$key])) {
            self::$stocks[$key] = new shopSeofilterDefinedStock($have_in_stock_products, $have_any_products);
        }

        return self::$stocks[$key];
    }

    public function isDefined()
    {
        return true;
    }

    public function haveInStock()
    {
        return $this->have_in_stock_products;
    }

    public function haveAny()
    {
        return $this->have_any_products;
    }
}
