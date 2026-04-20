<?php

class shopCategorywithsizePluginContextStorage
{
    const SESSION_KEY = 'categorywithsize_category_id';

    public function getCategoryId()
    {
        $category_id = waRequest::get('size_category', null, waRequest::TYPE_INT);

        if ($category_id) {
            wa()->getStorage()->set(self::SESSION_KEY, $category_id);
            return $category_id;
        }

        return wa()->getStorage()->get(self::SESSION_KEY);
    }
}