<?php

class shopSeofilterInvalidStorefront extends Exception
{
    private $storefront;

    public function __construct($storefront = "", $code = 0, Throwable $previous = null)
    {
        parent::__construct('', $code, $previous);

        $this->storefront = $storefront;
    }
}
