<?php

/**
 * Class shopKmsuppliersPluginTransport
 */
abstract class shopKmsuppliersPluginTransport implements shopKmsuppliersPluginITransport
{
    /**
     * @var array
     */
    protected $supplier;

    /**
     * @var string
     */
    protected $error;

    /**
     * shopKmsuppliersPluginTransport constructor.
     *
     * @param array $supplier
     */
    public function __construct(array $supplier)
    {
        $this->supplier = $supplier;
    }

    protected function logError()
    {
        shopKmsuppliersPluginHelper::log($this->getError());
    }

    /**
     * @return string
     */
    public function getError()
    {
        return $this->error;
    }
}
