<?php


class shopYmleasyimportPlugin extends shopPlugin
{
    private static $developer = false;

    public function getWelcomeUrl($data = array())
    {
        $data['platform'] = 'yml';
        $platform = ifset($data['platform']);
        return $platform ? sprintf('?action=importexport#/ymleasyimport/%s/', $platform) : null;
    }

    public function backendWelcomeHandler()
    {

        return array(
            'name'        => _wp('YML Easy Import'),
            'description' => _wp('Импорт каталога товаров из YML c характеристиками'),
        );
    }
}
