<?php

class shopSeofilterCachedCategoryFilter
{
    private $id;
    private $url;
    private $category_id;

    public function __construct(
        $id,
        $url,
        $category_id
    ) {
        $this->id = $id;
        $this->url = $url;
        $this->category_id = $category_id;
    }

    public static function createByRow($row)
    {
        return new self(
            $row['id'],
            $row['url'],
            $row['category_id']
        );
    }

    public function getId()
    {
        return $this->id;
    }

    public function getUrl()
    {
        return $this->url;
    }

    public function getCategoryId()
    {
        return $this->category_id;
    }
}
