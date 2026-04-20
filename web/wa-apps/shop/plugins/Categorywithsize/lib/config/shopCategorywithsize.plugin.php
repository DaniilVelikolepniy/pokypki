<?php
class shopCategorywithsizePlugin extends shopPlugin
{
    public function backendcategorydialog()
    {
        $html = '<label><input type="checkbox"><span style="user-select:none; margin-left:6px;">Размерная категория</span></label>';
        return $html;
    }

    public function frontendCategory(&$category)
    {
        // return $category['name'] = 'Тест';
        // return '<h1>Hello, mr.Freeman!</h1>';
        return '<pre>' . print_r($category['name']) . '</pre>';
    }

    public function frontendNav()
    {
        // return '<a href="' . wa()->getRouteUrl('shop/frontend') . $this->id . '/' . '">' . _wp('My frontend nav link') . '</a>';
    }
}
