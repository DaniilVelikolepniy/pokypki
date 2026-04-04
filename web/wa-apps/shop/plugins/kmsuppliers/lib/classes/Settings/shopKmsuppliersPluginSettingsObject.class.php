<?php

class shopKmsuppliersPluginSettingsObject extends shopKmsuppliersPluginStorage
{
    public function &__get($name)
    {
        try {
            return parent::__get($name);
        } catch (shopKmsuppliersPluginStorageException $ex) {
            $null = null;

            return $null;
        }
    }
}
