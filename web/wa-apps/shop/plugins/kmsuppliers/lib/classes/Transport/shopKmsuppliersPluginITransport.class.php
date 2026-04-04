<?php

/**
 * Interface shopKmsuppliersPluginITransport
 */
interface shopKmsuppliersPluginITransport
{
    /**
     * @return bool
     */
    public function isValid();

    /**
     * @param $path
     *
     * @return string
     */
    public function getFile($path);

    /**
     * @return string
     */
    public function getError();
}
